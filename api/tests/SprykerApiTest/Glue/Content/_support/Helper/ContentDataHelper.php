<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\CmsPageAttributesTransfer;
use Generated\Shared\Transfer\CmsPageTransfer;
use Generated\Shared\Transfer\ContentTransfer;
use Generated\Shared\Transfer\LocalizedContentTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Category\Persistence\SpyCategoryTemplate;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Cms\Persistence\SpyCmsTemplate;
use Orm\Zed\Cms\Persistence\SpyCmsTemplateQuery;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Spryker\Zed\Category\CategoryConfig;
use Spryker\Zed\CmsStorage\Communication\Plugin\Event\Subscriber\CmsStorageEventSubscriber;
use Spryker\Zed\ProductStorage\Communication\Plugin\Event\Subscriber\ProductStorageEventSubscriber;
use SprykerTest\Shared\CmsPagesRestApi\Helper\CmsPagesRestApiDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Shared\Testify\Helper\StorageCacheHelper;
use SprykerTest\Zed\Category\Helper\CategoryDataHelper;
use SprykerTest\Zed\Cms\Helper\CmsPageDataHelper;
use SprykerTest\Zed\Content\Helper\ContentHelper;
use SprykerTest\Zed\Locale\Helper\LocaleDataHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;

/**
 * The content, CMS pages and categories the content suites read back out of the `spy_*_storage`
 * tables.
 *
 * The database template ships no CMS pages, no CMS templates, no categories and no category
 * templates at all, so what the demo catalogue normally provides is created here.
 */
class ContentDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    protected const string CONTENT_TYPE_WITHOUT_BANNER_TERM = 'test-type';

    protected const string CONTENT_TERM_WITHOUT_BANNER_EXECUTOR = 'test-term';

    protected const string STORE_NAME = 'DE';

    protected const string CMS_TEMPLATE_NAME = 'Placeholders title content';

    /**
     * The Cms facade refuses a template whose twig file it cannot find on disk, so this has to be a
     * path the project really ships.
     */
    protected const string CMS_TEMPLATE_PATH = '@Cms/templates/placeholders-title-content/placeholders-title-content.twig';

    /**
     * The published page carries an expiry so the response can round-trip `validTo`; far enough out
     * that the page is always still valid when the test reads it.
     */
    protected const string CMS_PAGE_VALID_TO = '2099-12-31 23:59:59.000000';

    protected const string CATEGORY_TEMPLATE_PATH = '@Catalog/template/catalog.twig';

    /**
     * The published node carries its meta fields, so a response can round-trip them rather than
     * answering null for the whole SEO block.
     */
    protected const string META_TITLE_SUFFIX = ' | meta title';

    protected const string META_DESCRIPTION_SUFFIX = ' | meta description';

    protected const string META_KEYWORDS_SUFFIX = ' | meta keywords';

    /**
     * A content item published into `spy_content_storage`, where the content clients read their
     * term parameters from.
     *
     * Two things are deliberate here:
     *
     * - The publish is driven through the ContentStorage facade rather than the event queue.
     *   `ContentStorageListener::handleBulk()` refuses to run while a transaction is open, and every
     *   test in this lane runs inside the fixture rollback transaction. The writer below the listener
     *   is the same one the queue would reach, so what the request reads is still really published.
     * - The localized content carries no locale. The publisher treats a locale-less one as the
     *   default and writes it for every locale the stores offer, so the fixture needs no knowledge
     *   of which locale the request will resolve.
     *
     * @param array<string, mixed> $parameters
     */
    public function arrangePublishedContent(string $contentTypeKey, string $contentTermKey, array $parameters): ContentTransfer
    {
        $contentTransfer = $this->getContentHelper()->haveContent([
            ContentTransfer::KEY => uniqid('content-', false),
            ContentTransfer::CONTENT_TYPE_KEY => $contentTypeKey,
            ContentTransfer::CONTENT_TERM_KEY => $contentTermKey,
            ContentTransfer::LOCALIZED_CONTENTS => [
                [LocalizedContentTransfer::PARAMETERS => (string)json_encode($parameters)],
            ],
        ]);

        $this->getLocator()->contentStorage()->facade()->publish([$contentTransfer->getIdContentOrFail()]);
        $this->getStorageCacheHelper()->resetStorageCaches();

        return $contentTransfer;
    }

    /**
     * A published content item of a term the banner client has no executor for - the only way to
     * reach the "this is not a banner" branch of the resource.
     */
    public function arrangePublishedContentWithoutBannerTerm(): ContentTransfer
    {
        return $this->arrangePublishedContent(
            static::CONTENT_TYPE_WITHOUT_BANNER_TERM,
            static::CONTENT_TERM_WITHOUT_BANNER_EXECUTOR,
            [],
        );
    }

    /**
     * @return array{page: \Generated\Shared\Transfer\CmsPageTransfer, uuid: string, name: string, url: string, validTo: string}
     */
    public function arrangePublishedCmsPage(?string $placeholderContent = null): array
    {
        // CmsStorage still publishes through a legacy event subscriber, which EventHelper drops.
        $this->getPublishHelper()->registerEventSubscribers([new CmsStorageEventSubscriber()]);

        $pageName = uniqid('cms-page-', false);
        $pageUrl = '/' . $pageName;

        $cmsPageTransfer = $this->getCmsPageDataHelper()->haveCmsPage([
            CmsPageTransfer::FK_TEMPLATE => $this->findOrCreateCmsTemplateId(),
            CmsPageTransfer::IS_ACTIVE => true,
            CmsPageTransfer::IS_SEARCHABLE => true,
            CmsPageTransfer::VALID_TO => static::CMS_PAGE_VALID_TO,
            CmsPageTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->findStoreId()],
            ],
            CmsPageAttributesTransfer::LOCALE_NAME => $this->getCurrentLocaleName(),
            CmsPageAttributesTransfer::FK_LOCALE => $this->getCurrentLocaleId(),
            CmsPageAttributesTransfer::NAME => $pageName,
            CmsPageAttributesTransfer::URL => $pageUrl,
        ]);
        $this->publishCmsPageVersion($cmsPageTransfer->getFkPageOrFail(), $placeholderContent);

        $this->getPublishHelper()->publishPendingEvents();
        $this->getStorageCacheHelper()->resetStorageCaches();

        return [
            'page' => $cmsPageTransfer,
            'uuid' => $this->getCmsPagesRestApiDataHelper()
                ->getCmsPageUuidByIdCmsPage($cmsPageTransfer->getFkPageOrFail())
                ->getUuidOrFail(),
            'name' => $pageName,
            // The writer prefixes the url with the locale's language code, so the persisted value
            // is read back rather than assumed.
            'url' => $this->findCmsPageUrl($cmsPageTransfer->getFkPageOrFail()),
            'validTo' => static::CMS_PAGE_VALID_TO,
        ];
    }

    protected function publishCmsPageVersion(int $idCmsPage, ?string $placeholderContent): void
    {
        $cmsFacade = $this->getLocator()->cms()->facade();
        $cmsGlossaryTransfer = $cmsFacade->findPageGlossaryAttributes($idCmsPage);

        if ($placeholderContent !== null) {
            foreach ($cmsGlossaryTransfer->getGlossaryAttributes() as $cmsGlossaryAttributesTransfer) {
                foreach ($cmsGlossaryAttributesTransfer->getTranslations() as $cmsPlaceholderTranslationTransfer) {
                    $cmsPlaceholderTranslationTransfer->setTranslation($placeholderContent);
                }
            }
        }

        $cmsFacade->saveCmsGlossary($cmsGlossaryTransfer);
        $cmsFacade->publishWithVersion($idCmsPage);
    }

    public function arrangePublishedProduct(): ProductConcreteTransfer
    {
        // ProductStorage still publishes through a legacy event subscriber, which EventHelper drops.
        $this->getPublishHelper()->registerEventSubscribers([new ProductStorageEventSubscriber()]);

        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $this->getPublishHelper()->publishPendingEvents();
        $this->getStorageCacheHelper()->resetStorageCaches();

        return $productConcreteTransfer;
    }

    /**
     * A store-assigned, localized category whose node is published into `spy_category_node_storage`
     * and `spy_category_tree_storage`.
     *
     * A category write raises its entity-change events once, and the first drain marks them
     * processed - so a subscriber a caller needs (the URL one, for instance) has to be registered
     * before the write, not after it.
     *
     * @param array<\Spryker\Zed\Event\Dependency\Plugin\EventSubscriberInterface> $additionalEventSubscribers
     *
     * @return array{node: \Generated\Shared\Transfer\NodeTransfer, name: string, rootNode: \Generated\Shared\Transfer\NodeTransfer, rootName: string}
     */
    public function arrangePublishedCategoryNode(array $additionalEventSubscribers = []): array
    {
        $this->getPublishHelper()->registerEventSubscribers($additionalEventSubscribers);
        $this->getCategoryDataHelper()->havePluginForSavingCategoryStoreRelations();

        $rootCategoryName = uniqid('root-category-', false);
        $categoryName = uniqid('category-', false);

        $rootCategoryTransfer = $this->arrangeCategory(null, $rootCategoryName);
        $categoryTransfer = $this->arrangeCategory($rootCategoryTransfer->getCategoryNodeOrFail(), $categoryName);

        $this->getPublishHelper()->publishPendingEvents();
        $this->getStorageCacheHelper()->resetStorageCaches();

        return [
            'node' => $categoryTransfer->getCategoryNodeOrFail(),
            'name' => $categoryName,
            'rootNode' => $rootCategoryTransfer->getCategoryNodeOrFail(),
            'rootName' => $rootCategoryName,
        ];
    }

    /**
     * @return array{node: \Generated\Shared\Transfer\NodeTransfer, name: string, rootNode: \Generated\Shared\Transfer\NodeTransfer, rootName: string, childNode: \Generated\Shared\Transfer\NodeTransfer, childName: string}
     */
    public function arrangePublishedCategoryNodeWithChild(): array
    {
        $this->getCategoryDataHelper()->havePluginForSavingCategoryStoreRelations();

        $rootCategoryName = uniqid('root-category-', false);
        $categoryName = uniqid('category-', false);
        $childCategoryName = uniqid('child-category-', false);

        $rootCategoryTransfer = $this->arrangeCategory(null, $rootCategoryName);
        $categoryTransfer = $this->arrangeCategory($rootCategoryTransfer->getCategoryNodeOrFail(), $categoryName);
        $childCategoryTransfer = $this->arrangeCategory($categoryTransfer->getCategoryNodeOrFail(), $childCategoryName);

        $this->getPublishHelper()->publishPendingEvents();
        $this->getStorageCacheHelper()->resetStorageCaches();

        return [
            'node' => $categoryTransfer->getCategoryNodeOrFail(),
            'name' => $categoryName,
            'rootNode' => $rootCategoryTransfer->getCategoryNodeOrFail(),
            'rootName' => $rootCategoryName,
            'childNode' => $childCategoryTransfer->getCategoryNodeOrFail(),
            'childName' => $childCategoryName,
        ];
    }

    /**
     * The meta fields a published category node carries, for the test that round-trips them.
     *
     * @return array{metaTitle: string, metaDescription: string, metaKeywords: string}
     */
    public function expectedCategoryMetaAttributes(string $categoryName): array
    {
        return [
            'metaTitle' => $categoryName . static::META_TITLE_SUFFIX,
            'metaDescription' => $categoryName . static::META_DESCRIPTION_SUFFIX,
            'metaKeywords' => $categoryName . static::META_KEYWORDS_SUFFIX,
        ];
    }

    protected function arrangeCategory(?NodeTransfer $parentNodeTransfer, string $categoryName): CategoryTransfer
    {
        $categoryTransfer = $this->getCategoryDataHelper()->haveCategory([
            CategoryTransfer::IS_ACTIVE => true,
            CategoryTransfer::IS_IN_MENU => true,
            CategoryTransfer::IS_SEARCHABLE => true,
            CategoryTransfer::FK_CATEGORY_TEMPLATE => $this->findOrCreateCategoryTemplateId(),
            CategoryTransfer::CATEGORY_NODE => (new NodeTransfer())
                ->setIsRoot($parentNodeTransfer === null)
                ->setIsMain(true),
            CategoryTransfer::PARENT_CATEGORY_NODE => $parentNodeTransfer,
            CategoryTransfer::LOCALIZED_ATTRIBUTES => $this->buildLocalizedAttributes($categoryName),
        ]);

        $this->getCategoryDataHelper()->haveCategoryStoreRelation(
            $categoryTransfer->getIdCategoryOrFail(),
            $this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail(),
        );

        return $categoryTransfer;
    }

    /**
     * @return array<\Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer>
     */
    protected function buildLocalizedAttributes(string $categoryName): array
    {
        return [
            (new CategoryLocalizedAttributesTransfer())
                ->setLocale($this->getLocaleDataHelper()->getCurrentLocale())
                ->setName($categoryName)
                ->setMetaTitle($categoryName . static::META_TITLE_SUFFIX)
                ->setMetaDescription($categoryName . static::META_DESCRIPTION_SUFFIX)
                ->setMetaKeywords($categoryName . static::META_KEYWORDS_SUFFIX),
        ];
    }

    protected function getCurrentLocaleName(): string
    {
        return $this->getLocaleDataHelper()->getCurrentLocale()->getLocaleNameOrFail();
    }

    protected function getCurrentLocaleId(): int
    {
        return $this->getLocaleDataHelper()->getCurrentLocale()->getIdLocaleOrFail();
    }

    protected function findCmsPageUrl(int $idCmsPage): string
    {
        return SpyUrlQuery::create()->filterByFkResourcePage($idCmsPage)->findOne()->getUrl();
    }

    protected function findOrCreateCmsTemplateId(): int
    {
        $cmsTemplateEntity = SpyCmsTemplateQuery::create()
            ->filterByTemplatePath(static::CMS_TEMPLATE_PATH)
            ->findOne();

        if ($cmsTemplateEntity !== null) {
            return $cmsTemplateEntity->getIdCmsTemplate();
        }

        $cmsTemplateEntity = (new SpyCmsTemplate())
            ->setTemplateName(static::CMS_TEMPLATE_NAME)
            ->setTemplatePath(static::CMS_TEMPLATE_PATH);
        $cmsTemplateEntity->save();

        return $cmsTemplateEntity->getIdCmsTemplate();
    }

    protected function findStoreId(): int
    {
        return SpyStoreQuery::create()->filterByName(static::STORE_NAME)->findOne()->getIdStore();
    }

    protected function findOrCreateCategoryTemplateId(): int
    {
        $categoryTemplateEntity = SpyCategoryTemplateQuery::create()
            ->filterByName(CategoryConfig::CATEGORY_TEMPLATE_DEFAULT)
            ->findOne();

        if ($categoryTemplateEntity !== null) {
            return $categoryTemplateEntity->getIdCategoryTemplate();
        }

        $categoryTemplateEntity = (new SpyCategoryTemplate())
            ->setName(CategoryConfig::CATEGORY_TEMPLATE_DEFAULT)
            ->setTemplatePath(static::CATEGORY_TEMPLATE_PATH);
        $categoryTemplateEntity->save();

        return $categoryTemplateEntity->getIdCategoryTemplate();
    }

    protected function getContentHelper(): ContentHelper
    {
        /** @var \SprykerTest\Zed\Content\Helper\ContentHelper $contentHelper */
        $contentHelper = $this->getModule('\\' . ContentHelper::class);

        return $contentHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getCategoryDataHelper(): CategoryDataHelper
    {
        /** @var \SprykerTest\Zed\Category\Helper\CategoryDataHelper $categoryDataHelper */
        $categoryDataHelper = $this->getModule('\\' . CategoryDataHelper::class);

        return $categoryDataHelper;
    }

    protected function getCmsPageDataHelper(): CmsPageDataHelper
    {
        /** @var \SprykerTest\Zed\Cms\Helper\CmsPageDataHelper $cmsPageDataHelper */
        $cmsPageDataHelper = $this->getModule('\\' . CmsPageDataHelper::class);

        return $cmsPageDataHelper;
    }

    protected function getCmsPagesRestApiDataHelper(): CmsPagesRestApiDataHelper
    {
        /** @var \SprykerTest\Shared\CmsPagesRestApi\Helper\CmsPagesRestApiDataHelper $cmsPagesRestApiDataHelper */
        $cmsPagesRestApiDataHelper = $this->getModule('\\' . CmsPagesRestApiDataHelper::class);

        return $cmsPagesRestApiDataHelper;
    }

    protected function getLocaleDataHelper(): LocaleDataHelper
    {
        /** @var \SprykerTest\Zed\Locale\Helper\LocaleDataHelper $localeDataHelper */
        $localeDataHelper = $this->getModule('\\' . LocaleDataHelper::class);

        return $localeDataHelper;
    }

    protected function getStorageCacheHelper(): StorageCacheHelper
    {
        /** @var \SprykerTest\Shared\Testify\Helper\StorageCacheHelper $storageCacheHelper */
        $storageCacheHelper = $this->getModule('\\' . StorageCacheHelper::class);

        return $storageCacheHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }
}
