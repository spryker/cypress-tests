<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\MerchantProductTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductBundleTransfer;
use Generated\Shared\Transfer\ProductCategoryTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductForBundleTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductLabelTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ProductOptionGroupTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\TaxRateTransfer;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Orm\Zed\Tax\Persistence\SpyTaxSetQuery;
use Spryker\Shared\CustomerAccess\CustomerAccessConfig;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use Spryker\Zed\Category\CategoryConfig;
use Spryker\Zed\Merchant\Dependency\MerchantEvents;
use SprykerTest\Shared\Availability\Helper\AvailabilityDataHelper;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\ProductBundle\Helper\ProductBundleHelper;
use SprykerTest\Shared\ProductImage\Helper\ProductImageDataHelper;
use SprykerTest\Shared\ProductOption\Helper\ProductOptionDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Tax\Helper\TaxSetDataHelper;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Shared\Testify\Helper\StorageCacheHelper;
use SprykerTest\Zed\Category\Helper\CategoryDataHelper;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\MerchantProduct\Helper\MerchantProductHelper;
use SprykerTest\Zed\ProductCategory\Helper\ProductCategoryDataHelper;
use SprykerTest\Zed\ProductLabel\Helper\ProductLabelDataHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;

/**
 * One abstract product with one concrete product that every declared `?include=` of the two
 * product resources resolves for, published into storage.
 *
 * The concrete product is a bundle, so `bundled-products` resolves; its one bundled product is a
 * second, plain product. The abstract product is sold by a merchant, which has to be assigned before
 * the first publish: the abstract storage row is written once per test and carries the reference.
 * Product reviews resolve out of search, which the lane stubs, so the review is arranged there.
 */
class FullyRelatedProductDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    public const string KEY_PRODUCT_CONCRETE = 'productConcrete';

    public const string KEY_ABSTRACT_PRODUCT_INCLUDED_IDS = 'abstractProductIncludedIds';

    public const string KEY_CONCRETE_PRODUCT_INCLUDED_IDS = 'concreteProductIncludedIds';

    protected const int PRODUCT_REVIEW_ID = 7;

    protected const int PRODUCT_REVIEW_RATING = 5;

    protected const string PRODUCT_REVIEW_SUMMARY = 'Fully related product review';

    protected const int BUNDLED_PRODUCT_QUANTITY = 1;

    protected const string TAX_RATE_COUNTRY_ISO2_CODE = 'DE';

    protected const string CATEGORY_TEMPLATE_PATH = '@Catalog/template/catalog.twig';

    /**
     * @return array{productConcrete: \Generated\Shared\Transfer\ProductConcreteTransfer, abstractProductIncludedIds: array<string, array<string>>, concreteProductIncludedIds: array<string, array<string>>}
     */
    public function arrangeFullyRelatedProduct(): array
    {
        $this->getProductStorageDataHelper()->arrangeUnrestrictedContentTypeForAnonymousCustomer(CustomerAccessConfig::CONTENT_TYPE_PRICE);
        $this->getCategoryDataHelper()->havePluginForSavingCategoryStoreRelations();

        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();
        $taxSetTransfer = $this->getTaxSetDataHelper()->haveTaxSetWithTaxRates([], [
            [TaxRateTransfer::FK_COUNTRY => $this->getLocator()->country()->facade()->getCountryByIso2Code(static::TAX_RATE_COUNTRY_ISO2_CODE)->getIdCountryOrFail()],
        ]);

        $bundledProductConcreteTransfer = $this->getProductStorageDataHelper()->arrangeUnpublishedProduct();
        $productConcreteTransfer = $this->getProductStorageDataHelper()->arrangeUnpublishedProduct([], [
            ProductAbstractTransfer::ID_TAX_SET => $taxSetTransfer->getIdTaxSetOrFail(),
        ]);
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();
        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();

        $merchantTransfer = $this->arrangeMerchantProduct($idProductAbstract);

        $this->getProductBundleHelper()->haveProductBundle($productConcreteTransfer, [
            ProductBundleTransfer::BUNDLED_PRODUCTS => [
                [
                    ProductForBundleTransfer::ID_PRODUCT_CONCRETE => $bundledProductConcreteTransfer->getIdProductConcreteOrFail(),
                    ProductForBundleTransfer::QUANTITY => static::BUNDLED_PRODUCT_QUANTITY,
                ],
            ],
        ]);

        $this->getProductImageDataHelper()->haveProductImageSet([ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $idProductAbstract]);
        $this->getProductImageDataHelper()->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $idProductAbstract,
        ]);
        $this->getPriceProductDataHelper()->havePriceProductAbstract($idProductAbstract);
        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $abstractProductSku,
            PriceProductTransfer::SKU_PRODUCT => $concreteProductSku,
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);
        $this->getAvailabilityDataHelper()->haveAvailabilityAbstract($productConcreteTransfer);

        $productLabelTransfer = $this->getProductLabelDataHelper()->haveProductLabel([
            ProductLabelTransfer::IS_ACTIVE => true,
            ProductLabelTransfer::STORE_RELATION => $this->getProductStorageDataHelper()->buildAllStoresRelation()->toArray(),
        ]);
        $this->getProductLabelDataHelper()->haveProductLabelToAbstractProductRelation($productLabelTransfer->getIdProductLabelOrFail(), $idProductAbstract);

        $productOptionValueTransfer = $this->getProductOptionDataHelper()->haveProductOptionValueForAbstractProduct(
            $abstractProductSku,
            $storeTransfer,
            [ProductOptionGroupTransfer::FK_TAX_SET => $taxSetTransfer->getIdTaxSetOrFail()],
        );

        $categoryNodeTransfer = $this->arrangeProductCategory($idProductAbstract);
        $productOfferTransfer = $this->arrangeProductOffer($productConcreteTransfer, $merchantTransfer);

        $this->getProductStorageDataHelper()->publishProductStorage();

        $productMeasurementUnitEntityTransfer = $this->getProductStorageDataHelper()->arrangePublishedProductMeasurementUnit();
        $salesUnitEntityTransfer = $this->getProductStorageDataHelper()->arrangePublishedSalesUnit($productConcreteTransfer, $productMeasurementUnitEntityTransfer);

        $this->getProductStorageDataHelper()->arrangeSearchWithSingleReview(static::PRODUCT_REVIEW_ID, static::PRODUCT_REVIEW_RATING, static::PRODUCT_REVIEW_SUMMARY);
        $this->getStorageCacheHelper()->resetStorageCaches();

        $productLabelId = (string)$productLabelTransfer->getIdProductLabelOrFail();
        $productReviewId = (string)static::PRODUCT_REVIEW_ID;
        $productOptionSku = $productOptionValueTransfer->getSkuOrFail();

        return [
            static::KEY_PRODUCT_CONCRETE => $productConcreteTransfer,
            static::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS => [
                'abstract-product-availabilities' => [$abstractProductSku],
                'abstract-product-image-sets' => [$abstractProductSku],
                'abstract-product-prices' => [$abstractProductSku],
                'category-nodes' => [(string)$categoryNodeTransfer->getIdCategoryNodeOrFail()],
                'concrete-products' => [$concreteProductSku],
                'merchants' => [$merchantTransfer->getMerchantReferenceOrFail()],
                'product-labels' => [$productLabelId],
                'product-options' => [$productOptionSku],
                'product-reviews' => [$productReviewId],
                'product-tax-sets' => [$this->findTaxSetUuid($taxSetTransfer->getIdTaxSetOrFail())],
            ],
            static::KEY_CONCRETE_PRODUCT_INCLUDED_IDS => [
                'abstract-products' => [$abstractProductSku],
                'bundled-products' => [$bundledProductConcreteTransfer->getSkuOrFail()],
                'concrete-product-availabilities' => [$concreteProductSku],
                'concrete-product-image-sets' => [$concreteProductSku],
                'concrete-product-prices' => [$concreteProductSku],
                'product-labels' => [$productLabelId],
                'product-measurement-units' => [$productMeasurementUnitEntityTransfer->getCodeOrFail()],
                'product-offers' => [$productOfferTransfer->getProductOfferReferenceOrFail()],
                'product-options' => [$productOptionSku],
                'product-reviews' => [$productReviewId],
                'sales-units' => [(string)$salesUnitEntityTransfer->getIdProductMeasurementSalesUnitOrFail()],
            ],
        ];
    }

    protected function arrangeMerchantProduct(int $idProductAbstract): MerchantTransfer
    {
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
        ]);

        $this->getMerchantProductHelper()->haveMerchantProduct([
            MerchantProductTransfer::ID_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
            MerchantProductTransfer::ID_PRODUCT_ABSTRACT => $idProductAbstract,
        ]);

        // The merchant storage leg listens for a publish event rather than an entity write.
        $this->getPublishHelper()->publishEntities(MerchantEvents::MERCHANT_PUBLISH, [$merchantTransfer->getIdMerchantOrFail()]);

        return $merchantTransfer;
    }

    protected function arrangeProductCategory(int $idProductAbstract): NodeTransfer
    {
        $rootCategoryTransfer = $this->arrangeCategory(null);
        $categoryTransfer = $this->arrangeCategory($rootCategoryTransfer->getCategoryNodeOrFail());

        $this->getProductCategoryDataHelper()->haveProductCategoryForCategory($categoryTransfer->getIdCategoryOrFail(), [
            ProductCategoryTransfer::FK_PRODUCT_ABSTRACT => $idProductAbstract,
        ]);

        return $categoryTransfer->getCategoryNodeOrFail();
    }

    protected function arrangeCategory(?NodeTransfer $parentNodeTransfer): CategoryTransfer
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
            CategoryTransfer::LOCALIZED_ATTRIBUTES => [
                (new CategoryLocalizedAttributesTransfer())
                    ->setLocale($this->getLocator()->locale()->facade()->getCurrentLocale())
                    ->setName(uniqid('category-', false)),
            ],
        ]);

        $this->getCategoryDataHelper()->haveCategoryStoreRelation(
            $categoryTransfer->getIdCategoryOrFail(),
            $this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail(),
        );

        return $categoryTransfer;
    }

    protected function findOrCreateCategoryTemplateId(): int
    {
        $categoryTemplateEntity = SpyCategoryTemplateQuery::create()
            ->filterByName(CategoryConfig::CATEGORY_TEMPLATE_DEFAULT)
            ->findOneOrCreate();

        if ($categoryTemplateEntity->isNew()) {
            $categoryTemplateEntity->setTemplatePath(static::CATEGORY_TEMPLATE_PATH);
            $categoryTemplateEntity->save();
        }

        return $categoryTemplateEntity->getIdCategoryTemplate();
    }

    protected function arrangeProductOffer(ProductConcreteTransfer $productConcreteTransfer, MerchantTransfer $merchantTransfer): ProductOfferTransfer
    {
        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
        ]);
        $this->getProductOfferHelper()->haveProductOfferStore($productOfferTransfer, $this->getStoreDataHelper()->getCurrentStore());

        return $productOfferTransfer;
    }

    protected function findTaxSetUuid(int $idTaxSet): string
    {
        return (string)SpyTaxSetQuery::create()->findOneByIdTaxSet($idTaxSet)?->getUuid();
    }

    protected function getProductStorageDataHelper(): ProductStorageDataHelper
    {
        /** @var \SprykerApiTest\Glue\Products\Helper\ProductStorageDataHelper $productStorageDataHelper */
        $productStorageDataHelper = $this->getModule('\\' . ProductStorageDataHelper::class);

        return $productStorageDataHelper;
    }

    protected function getTaxSetDataHelper(): TaxSetDataHelper
    {
        /** @var \SprykerTest\Shared\Tax\Helper\TaxSetDataHelper $taxSetDataHelper */
        $taxSetDataHelper = $this->getModule('\\' . TaxSetDataHelper::class);

        return $taxSetDataHelper;
    }

    protected function getProductBundleHelper(): ProductBundleHelper
    {
        /** @var \SprykerTest\Shared\ProductBundle\Helper\ProductBundleHelper $productBundleHelper */
        $productBundleHelper = $this->getModule('\\' . ProductBundleHelper::class);

        return $productBundleHelper;
    }

    protected function getProductImageDataHelper(): ProductImageDataHelper
    {
        /** @var \SprykerTest\Shared\ProductImage\Helper\ProductImageDataHelper $productImageDataHelper */
        $productImageDataHelper = $this->getModule('\\' . ProductImageDataHelper::class);

        return $productImageDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }

    protected function getAvailabilityDataHelper(): AvailabilityDataHelper
    {
        /** @var \SprykerTest\Shared\Availability\Helper\AvailabilityDataHelper $availabilityDataHelper */
        $availabilityDataHelper = $this->getModule('\\' . AvailabilityDataHelper::class);

        return $availabilityDataHelper;
    }

    protected function getProductLabelDataHelper(): ProductLabelDataHelper
    {
        /** @var \SprykerTest\Zed\ProductLabel\Helper\ProductLabelDataHelper $productLabelDataHelper */
        $productLabelDataHelper = $this->getModule('\\' . ProductLabelDataHelper::class);

        return $productLabelDataHelper;
    }

    protected function getProductOptionDataHelper(): ProductOptionDataHelper
    {
        /** @var \SprykerTest\Shared\ProductOption\Helper\ProductOptionDataHelper $productOptionDataHelper */
        $productOptionDataHelper = $this->getModule('\\' . ProductOptionDataHelper::class);

        return $productOptionDataHelper;
    }

    protected function getCategoryDataHelper(): CategoryDataHelper
    {
        /** @var \SprykerTest\Zed\Category\Helper\CategoryDataHelper $categoryDataHelper */
        $categoryDataHelper = $this->getModule('\\' . CategoryDataHelper::class);

        return $categoryDataHelper;
    }

    protected function getProductCategoryDataHelper(): ProductCategoryDataHelper
    {
        /** @var \SprykerTest\Zed\ProductCategory\Helper\ProductCategoryDataHelper $productCategoryDataHelper */
        $productCategoryDataHelper = $this->getModule('\\' . ProductCategoryDataHelper::class);

        return $productCategoryDataHelper;
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
    }

    protected function getMerchantProductHelper(): MerchantProductHelper
    {
        /** @var \SprykerTest\Zed\MerchantProduct\Helper\MerchantProductHelper $merchantProductHelper */
        $merchantProductHelper = $this->getModule('\\' . MerchantProductHelper::class);

        return $merchantProductHelper;
    }

    protected function getProductOfferHelper(): ProductOfferHelper
    {
        /** @var \SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper $productOfferHelper */
        $productOfferHelper = $this->getModule('\\' . ProductOfferHelper::class);

        return $productOfferHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }

    protected function getStorageCacheHelper(): StorageCacheHelper
    {
        /** @var \SprykerTest\Shared\Testify\Helper\StorageCacheHelper $storageCacheHelper */
        $storageCacheHelper = $this->getModule('\\' . StorageCacheHelper::class);

        return $storageCacheHelper;
    }
}
