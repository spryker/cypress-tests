<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Generated\Shared\Transfer\ContentTransfer;
use Generated\Shared\Transfer\PaginationSearchResultTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CmsPagesRestApi\CmsPagesRestApiConfig;
use Spryker\Shared\ContentBanner\ContentBannerConfig;
use Spryker\Shared\ContentProduct\ContentProductConfig;
use SprykerApiTest\Glue\Content\ContentApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the cms-pages resource over the docker-free host lane. The item read is
 * fully real — it resolves the uuid alias key against `spy_cms_page_storage`. The collection read
 * takes its page ids from the search backend, which has no host-lane equivalent, so the adapter
 * answers with a canned formatted result; everything above it, including the storage read that turns
 * those ids into pages, runs for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Content
 * @group StorefrontApi
 * @group Integration
 * @group CmsPagesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CmsPagesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \Spryker\Client\CmsPageSearch\Plugin\Elasticsearch\ResultFormatter\RawCmsPageSearchResultFormatterPlugin::NAME
     */
    protected const string SEARCH_RESULT_CMS_PAGES = 'cms_pages';

    /**
     * @uses \Spryker\Client\CmsPageSearch\Plugin\Elasticsearch\ResultFormatter\PaginatedCmsPageResultFormatterPlugin::NAME
     */
    protected const string SEARCH_RESULT_PAGINATION = 'pagination';

    protected const string SEARCH_DOCUMENT_KEY_ID_CMS_PAGE = 'id_cms_page';

    protected const string URI_CMS_PAGES = '/cms-pages';

    protected const string UNKNOWN_CMS_PAGE_UUID = '00000000-0000-0000-0000-000000000000';

    protected const int CMS_PAGE_COUNT = 1;

    protected const string RELATIONSHIP_CONTENT_BANNERS = 'content-banners';

    protected const string RELATIONSHIP_CONTENT_PRODUCT_ABSTRACT_LISTS = 'content-product-abstract-lists';

    protected const string URI_QUERY_INCLUDE = '?include=';

    protected const string PLACEHOLDER_CONTENT_TEMPLATE = "{{ content_banner('%s', 'default') }} {{ content_product_abstract_list('%s', 'top-title') }}";

    protected const string BANNER_TITLE = 'Placed banner';

    protected const string PARAMETER_ID_PRODUCT_ABSTRACTS = 'idProductAbstracts';

    /**
     * @var array<int>
     */
    protected const array ID_PRODUCT_ABSTRACTS = [1];

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/cms-pages')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedCmsPageWhenTheCmsPageCollectionIsRequestedThenThePageIsReturned(): void
    {
        // Arrange
        $cmsPageFixture = $this->tester->arrangePublishedCmsPage();
        $this->stubCmsPageSearchResult($cmsPageFixture['page']->getFkPageOrFail());

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CMS_PAGES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::CMS_PAGE_COUNT, $data);
        $this->assertSame($cmsPageFixture['uuid'], $data[0][static::JSON_API_KEY_ID]);
        $this->assertSame($cmsPageFixture['name'], $data[0][static::JSON_API_KEY_ATTRIBUTES]['name']);
        $this->assertResponseAttributes($response, [
            'name' => $cmsPageFixture['name'],
            'url' => $cmsPageFixture['url'],
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::CMS_PAGE_COUNT,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'isSearchable',
            'validTo',
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    #[CoversApiOperation('GET', '/cms-pages/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedCmsPageWhenItIsRequestedByUuidThenThePageIsReturned(): void
    {
        // Arrange
        $cmsPageFixture = $this->tester->arrangePublishedCmsPage();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CMS_PAGES . '/' . $cmsPageFixture['uuid']);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($cmsPageFixture['uuid'], $data[static::JSON_API_KEY_ID]);
        $this->assertSame($cmsPageFixture['name'], $data[static::JSON_API_KEY_ATTRIBUTES]['name']);
        $this->assertSame($cmsPageFixture['url'], $data[static::JSON_API_KEY_ATTRIBUTES]['url']);
        $this->assertResponseAttributes($response, [
            'name' => $cmsPageFixture['name'],
            'url' => $cmsPageFixture['url'],
        ]);
        $this->assertResponseAttributesPresent($response, ['isSearchable', 'validTo']);
    }

    #[CoversApiOperation('GET', '/cms-pages')]
    #[CoversApiIncludes('content-banners', 'content-product-abstract-lists')]
    public function testGivenACmsPagePlacingContentItemsWhenTheCollectionIsRequestedWithIncludesThenTheContentItemsAreIncluded(): void
    {
        // Arrange
        [$bannerTransfer, $productAbstractListTransfer] = $this->arrangePlacedContentItems();
        $cmsPageFixture = $this->tester->arrangePublishedCmsPage($this->buildPlaceholderContent($bannerTransfer, $productAbstractListTransfer));
        $this->stubCmsPageSearchResult($cmsPageFixture['page']->getFkPageOrFail());

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CMS_PAGES . $this->buildIncludeQuery());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONTENT_BANNERS, [$bannerTransfer->getKeyOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONTENT_PRODUCT_ABSTRACT_LISTS, [$productAbstractListTransfer->getKeyOrFail()]);
    }

    #[CoversApiOperation('GET', '/cms-pages/{uuid}')]
    #[CoversApiIncludes('content-banners', 'content-product-abstract-lists')]
    public function testGivenACmsPagePlacingContentItemsWhenItIsRequestedByUuidWithIncludesThenTheContentItemsAreIncluded(): void
    {
        // Arrange
        [$bannerTransfer, $productAbstractListTransfer] = $this->arrangePlacedContentItems();
        $cmsPageFixture = $this->tester->arrangePublishedCmsPage($this->buildPlaceholderContent($bannerTransfer, $productAbstractListTransfer));

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CMS_PAGES . '/' . $cmsPageFixture['uuid'] . $this->buildIncludeQuery());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONTENT_BANNERS, [$bannerTransfer->getKeyOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONTENT_PRODUCT_ABSTRACT_LISTS, [$productAbstractListTransfer->getKeyOrFail()]);
    }

    #[CoversApiOperation('GET', '/cms-pages/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenACmsPageIsRequestedThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CMS_PAGES . '/' . static::UNKNOWN_CMS_PAGE_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CmsPagesRestApiConfig::RESPONSE_CODE_CMS_PAGE_NOT_FOUND,
            CmsPagesRestApiConfig::RESPONSE_DETAIL_CMS_PAGE_NOT_FOUND,
        );
    }

    protected function stubCmsPageSearchResult(int $idCmsPage): void
    {
        $this->tester->stubSearchResult([
            static::SEARCH_RESULT_CMS_PAGES => [
                [static::SEARCH_DOCUMENT_KEY_ID_CMS_PAGE => $idCmsPage],
            ],
            static::SEARCH_RESULT_PAGINATION => (new PaginationSearchResultTransfer())
                ->setNumFound(static::CMS_PAGE_COUNT),
        ]);
    }

    /**
     * @return array{\Generated\Shared\Transfer\ContentTransfer, \Generated\Shared\Transfer\ContentTransfer}
     */
    protected function arrangePlacedContentItems(): array
    {
        return [
            $this->tester->arrangePublishedContent(
                ContentBannerConfig::CONTENT_TYPE_BANNER,
                ContentBannerConfig::CONTENT_TERM_BANNER,
                ['title' => static::BANNER_TITLE],
            ),
            $this->tester->arrangePublishedContent(
                ContentProductConfig::CONTENT_TYPE_PRODUCT_ABSTRACT_LIST,
                ContentProductConfig::CONTENT_TERM_PRODUCT_ABSTRACT_LIST,
                [static::PARAMETER_ID_PRODUCT_ABSTRACTS => static::ID_PRODUCT_ABSTRACTS],
            ),
        ];
    }

    protected function buildPlaceholderContent(ContentTransfer $bannerTransfer, ContentTransfer $productAbstractListTransfer): string
    {
        return sprintf(static::PLACEHOLDER_CONTENT_TEMPLATE, $bannerTransfer->getKeyOrFail(), $productAbstractListTransfer->getKeyOrFail());
    }

    protected function buildIncludeQuery(): string
    {
        return static::URI_QUERY_INCLUDE . static::RELATIONSHIP_CONTENT_BANNERS . ',' . static::RELATIONSHIP_CONTENT_PRODUCT_ABSTRACT_LISTS;
    }
}
