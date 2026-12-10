<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\Helper;

use Codeception\Module;
use Generated\Shared\DataBuilder\MerchantProfileAddressBuilder;
use Generated\Shared\DataBuilder\MerchantProfileBuilder;
use Generated\Shared\Transfer\CategoryLocalizedAttributesTransfer;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\CountryTransfer;
use Generated\Shared\Transfer\DateScheduleTransfer;
use Generated\Shared\Transfer\MerchantCategoryTransfer;
use Generated\Shared\Transfer\MerchantProfileAddressTransfer;
use Generated\Shared\Transfer\MerchantProfileTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\NodeTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductOfferStockTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ServicePointAddressTransfer;
use Generated\Shared\Transfer\ServicePointTransfer;
use Generated\Shared\Transfer\ServiceTypeTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Generated\Shared\Transfer\WeekdayScheduleTransfer;
use Orm\Zed\Category\Persistence\SpyCategoryTemplateQuery;
use Spryker\Shared\MerchantOpeningHoursStorage\MerchantOpeningHoursStorageConfig;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use Spryker\Zed\Category\CategoryConfig;
use Spryker\Zed\Merchant\Dependency\MerchantEvents;
use Spryker\Zed\PriceProductStorage\Communication\Plugin\Event\Subscriber\PriceProductStorageEventSubscriber;
use Spryker\Zed\ProductOfferAvailabilityStorage\Communication\Plugin\Event\Subscriber\ProductOfferAvailabilityStorageEventSubscriber;
use Spryker\Zed\ProductStorage\Communication\Plugin\Event\Subscriber\ProductStorageEventSubscriber;
use SprykerTest\Shared\MerchantCategory\Helper\MerchantCategoryHelper;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\ProductOfferStock\Helper\ProductOfferStockDataHelper;
use SprykerTest\Shared\ServicePoint\Helper\ServicePointHelper;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Category\Helper\CategoryDataHelper;
use SprykerTest\Zed\Country\Helper\CountryDataHelper;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\MerchantOpeningHoursStorage\Helper\MerchantOpeningHoursDataHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;

/**
 * The merchant every fixture in this domain hangs off, plus the event-subscriber registration the
 * whole domain shares. The request shapes and the assertions stay on the test case.
 */
class MerchantDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    protected const string OFFER_STOCK_QUANTITY = '7';

    protected ?ProductConcreteTransfer $arrangedProductConcreteTransfer = null;

    protected ?MerchantTransfer $arrangedMerchantTransfer = null;

    protected const string STORE_NAME_DEFAULT = 'DE';

    protected const string COUNTRY_ISO2_CODE = 'DE';

    protected const string CATEGORY_TEMPLATE_PATH = 'CatalogPage/views/catalog-with-cms-slot/catalog-with-cms-slot.twig';

    public const string WEEKDAY_MONDAY = 'MONDAY';

    public const string WEEKDAY_TIME_FROM = '08:00:00';

    public const string WEEKDAY_TIME_TO = '18:00:00';

    public const string SPECIAL_DATE = '2046-12-24';

    public const string SPECIAL_DATE_TIME_FROM = '09:00:00';

    public const string SPECIAL_DATE_TIME_TO = '13:00:00';

    public const string SPECIAL_DATE_NOTE = 'Christmas Eve';

    /**
     * Some storage legs of this domain still publish off event subscribers registered in
     * `Pyz\Zed\Event\EventDependencyProvider`, which the lane's `EventHelper` drops. They have to be
     * back in place before the first write, or nothing is ever enqueued.
     */
    public function registerStorageEventSubscribers(): void
    {
        $this->getPublishHelper()->registerEventSubscribers([
            new ProductStorageEventSubscriber(),
            new PriceProductStorageEventSubscriber(),
            new ProductOfferAvailabilityStorageEventSubscriber(),
        ]);
    }

    public function arrangeActiveMerchant(): MerchantTransfer
    {
        return $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->arrangeStore()->getIdStoreOrFail()],
            ],
        ]);
    }

    public function arrangePublishedMerchantWithAddress(): MerchantTransfer
    {
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->arrangeStore()->getIdStoreOrFail()],
            ],
            MerchantTransfer::MERCHANT_PROFILE => $this->buildMerchantProfileWithAddress()->toArray(),
        ]);

        $this->publishMerchantStorage($merchantTransfer);

        return $merchantTransfer;
    }

    public function arrangeStore(): StoreTransfer
    {
        return $this->getStoreDataHelper()->haveStore([StoreTransfer::NAME => static::STORE_NAME_DEFAULT]);
    }

    /**
     * The merchant storage leg listens for a publish event rather than an entity write, so the
     * merchant has to be handed to it by name.
     */
    public function publishMerchantStorage(MerchantTransfer $merchantTransfer): void
    {
        $this->getPublishHelper()->publishEntities(MerchantEvents::MERCHANT_PUBLISH, [$merchantTransfer->getIdMerchantOrFail()]);
    }

    public function arrangeMerchantCategory(MerchantTransfer $merchantTransfer): CategoryTransfer
    {
        $categoryName = uniqid('merchant-category-', false);

        $categoryTransfer = $this->getCategoryDataHelper()->haveCategory([
            CategoryTransfer::CATEGORY_KEY => $categoryName,
            CategoryTransfer::IS_ACTIVE => true,
            CategoryTransfer::FK_CATEGORY_TEMPLATE => $this->findOrCreateCategoryTemplateId(),
            CategoryTransfer::CATEGORY_NODE => (new NodeTransfer())->setIsRoot(true)->setIsMain(true),
            CategoryTransfer::PARENT_CATEGORY_NODE => null,
            CategoryTransfer::LOCALIZED_ATTRIBUTES => [
                (new CategoryLocalizedAttributesTransfer())
                    ->setLocale($this->getLocator()->locale()->facade()->getCurrentLocale())
                    ->setName($categoryName),
            ],
        ]);

        $this->getMerchantCategoryHelper()->haveMerchantCategory([
            MerchantCategoryTransfer::FK_CATEGORY => $categoryTransfer->getIdCategoryOrFail(),
            MerchantCategoryTransfer::FK_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
        ]);

        $this->publishMerchantStorage($merchantTransfer);

        return $categoryTransfer;
    }

    public function arrangePublishedMerchantOpeningHours(MerchantTransfer $merchantTransfer): void
    {
        $idMerchant = $merchantTransfer->getIdMerchantOrFail();

        $this->getMerchantOpeningHoursDataHelper()->haveMerchantWeekdaySchedule($idMerchant, [
            WeekdayScheduleTransfer::DAY => static::WEEKDAY_MONDAY,
            WeekdayScheduleTransfer::TIME_FROM => static::WEEKDAY_TIME_FROM,
            WeekdayScheduleTransfer::TIME_TO => static::WEEKDAY_TIME_TO,
        ]);
        $this->getMerchantOpeningHoursDataHelper()->haveMerchantDateSchedule($idMerchant, [
            DateScheduleTransfer::DATE => static::SPECIAL_DATE,
            DateScheduleTransfer::TIME_FROM => static::SPECIAL_DATE_TIME_FROM,
            DateScheduleTransfer::TIME_TO => static::SPECIAL_DATE_TIME_TO,
            DateScheduleTransfer::NOTE_GLOSSARY_KEY => static::SPECIAL_DATE_NOTE,
        ]);

        $this->publishMerchantStorage($merchantTransfer);
        $this->getPublishHelper()->publishEntities(MerchantOpeningHoursStorageConfig::MERCHANT_OPENING_HOURS_PUBLISH, [$idMerchant]);
    }

    protected function findOrCreateCategoryTemplateId(): int
    {
        $categoryTemplateEntity = SpyCategoryTemplateQuery::create()
            ->filterByName(CategoryConfig::CATEGORY_TEMPLATE_DEFAULT)
            ->findOneOrCreate();

        if ($categoryTemplateEntity->isNew()) {
            $categoryTemplateEntity->setTemplatePath(static::CATEGORY_TEMPLATE_PATH)->save();
        }

        return $categoryTemplateEntity->getIdCategoryTemplate();
    }

    protected const string MERCHANT_FAX_NUMBER = '+49 30 123456-99';

    public function buildMerchantProfileWithAddress(): MerchantProfileTransfer
    {
        $countryTransfer = $this->getCountryDataHelper()->haveCountry([CountryTransfer::ISO2_CODE => static::COUNTRY_ISO2_CODE]);

        return (new MerchantProfileBuilder([
            // The builder leaves these empty, and the merchants resource answers them on every read.
            MerchantProfileTransfer::FAX_NUMBER => static::MERCHANT_FAX_NUMBER,
        ]))->build()->addAddress(
            (new MerchantProfileAddressBuilder([
                MerchantProfileAddressTransfer::FK_COUNTRY => $countryTransfer->getIdCountryOrFail(),
            ]))->build(),
        );
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
    }

    protected function getCountryDataHelper(): CountryDataHelper
    {
        /** @var \SprykerTest\Zed\Country\Helper\CountryDataHelper $countryDataHelper */
        $countryDataHelper = $this->getModule('\\' . CountryDataHelper::class);

        return $countryDataHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }

    public function getArrangedMerchantProfileAddress(MerchantTransfer $merchantTransfer): MerchantProfileAddressTransfer
    {
        return $merchantTransfer->getMerchantProfileOrFail()->getAddressCollection()->offsetGet(0);
    }

    /**
     * A published, sellable product offer. It only reaches storage when it is active, approved,
     * assigned to a store and pointing at an active concrete product, so the arrange sets all four
     * rather than relying on the data builder's defaults.
     *
     * The concrete product and the merchant it belongs to are kept on the helper so a test
     * addressing `/concrete-products/{sku}/...` does not have to re-derive them.
     *
     * @param array<string, mixed> $productOfferOverride
     */
    public function arrangePublishedProductOffer(array $productOfferOverride = []): ProductOfferTransfer
    {
        $this->registerStorageEventSubscribers();

        $storeTransfer = $this->arrangeStore();
        $merchantTransfer = $this->arrangedMerchantTransfer = $this->arrangeActiveMerchant();

        $this->arrangedProductConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer($productOfferOverride + [
            ProductOfferTransfer::CONCRETE_SKU => $this->arrangedProductConcreteTransfer->getSkuOrFail(),
            // The price post-create plugin dereferences it, so the offer cannot be created without it.
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $this->arrangedProductConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
        ]);
        $this->getProductOfferHelper()->haveProductOfferStore($productOfferTransfer, $storeTransfer);

        $this->getPublishHelper()->publishPendingEvents();

        return $productOfferTransfer;
    }

    /**
     * Stocks a published offer so that `spy_product_offer_availability_storage` carries a row for
     * it. The availability leg reads the offer's stock through a stock bound to the request store,
     * so the relation has to exist before the drain.
     */
    public function arrangeProductOfferWithPublishedAvailability(): ProductOfferTransfer
    {
        $productOfferTransfer = $this->arrangePublishedProductOffer();

        $stockTransfer = $this->getStockDataHelper()->haveStock();
        $this->getStockDataHelper()->haveStockStoreRelation($stockTransfer, $this->arrangeStore());
        $this->getProductOfferStockDataHelper()->haveProductOfferStock(
            [
                ProductOfferStockTransfer::ID_PRODUCT_OFFER => $productOfferTransfer->getIdProductOfferOrFail(),
                ProductOfferStockTransfer::QUANTITY => static::OFFER_STOCK_QUANTITY,
            ],
            [$stockTransfer->toArray()],
        );

        $this->getPublishHelper()->publishPendingEvents();

        return $productOfferTransfer;
    }

    public function arrangeFullyRelatedProductOffer(): ProductOfferTransfer
    {
        $productOfferTransfer = $this->arrangeProductOfferWithPublishedAvailability();
        $productConcreteTransfer = $this->getArrangedProductConcrete();

        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);
        $this->publishMerchantStorage($this->getArrangedMerchant());
        $this->getPublishHelper()->publishPendingEvents();

        return $productOfferTransfer;
    }

    public function getArrangedProductConcrete(): ProductConcreteTransfer
    {
        return $this->arrangedProductConcreteTransfer ?? new ProductConcreteTransfer();
    }

    public function getArrangedMerchant(): MerchantTransfer
    {
        return $this->arrangedMerchantTransfer ?? new MerchantTransfer();
    }

    /**
     * A service point only reaches storage when it is active and assigned to the current store, so
     * the arrange sets both rather than relying on the data builder's defaults.
     */
    public function arrangeServicePoint(): ServicePointTransfer
    {
        return $this->getServicePointHelper()->haveServicePoint([
            ServicePointTransfer::IS_ACTIVE => true,
            ServicePointTransfer::STORE_RELATION => (new StoreRelationTransfer())
                ->addStores($this->arrangeStore())
                ->toArray(),
        ]);
    }

    public function arrangePublishedServicePoint(): ServicePointTransfer
    {
        $servicePointTransfer = $this->arrangeServicePoint();

        $this->getPublishHelper()->publishPendingEvents();

        return $servicePointTransfer;
    }

    /**
     * The address is part of the service point's own storage payload, so both are written before
     * the single publish that pushes them out together.
     */
    public function arrangePublishedServicePointAddress(ServicePointTransfer $servicePointTransfer): ServicePointAddressTransfer
    {
        $servicePointAddressTransfer = $this->getServicePointHelper()->haveServicePointAddress([
            ServicePointAddressTransfer::SERVICE_POINT => $servicePointTransfer,
            ServicePointAddressTransfer::COUNTRY => $this->getCountryDataHelper()->haveCountry([
                CountryTransfer::ISO2_CODE => static::COUNTRY_ISO2_CODE,
            ]),
        ]);

        $this->getPublishHelper()->publishPendingEvents();

        return $servicePointAddressTransfer;
    }

    /**
     * @param array<string, mixed> $seed
     */
    public function arrangePublishedServiceType(array $seed = []): ServiceTypeTransfer
    {
        $serviceTypeTransfer = $this->getServicePointHelper()->haveServiceType($seed);

        $this->getPublishHelper()->publishPendingEvents();

        return $serviceTypeTransfer;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getProductOfferHelper(): ProductOfferHelper
    {
        /** @var \SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper $productOfferHelper */
        $productOfferHelper = $this->getModule('\\' . ProductOfferHelper::class);

        return $productOfferHelper;
    }

    protected function getProductOfferStockDataHelper(): ProductOfferStockDataHelper
    {
        /** @var \SprykerTest\Shared\ProductOfferStock\Helper\ProductOfferStockDataHelper $productOfferStockDataHelper */
        $productOfferStockDataHelper = $this->getModule('\\' . ProductOfferStockDataHelper::class);

        return $productOfferStockDataHelper;
    }

    protected function getStockDataHelper(): StockDataHelper
    {
        /** @var \SprykerTest\Shared\Stock\Helper\StockDataHelper $stockDataHelper */
        $stockDataHelper = $this->getModule('\\' . StockDataHelper::class);

        return $stockDataHelper;
    }

    protected function getServicePointHelper(): ServicePointHelper
    {
        /** @var \SprykerTest\Shared\ServicePoint\Helper\ServicePointHelper $servicePointHelper */
        $servicePointHelper = $this->getModule('\\' . ServicePointHelper::class);

        return $servicePointHelper;
    }

    protected function getCategoryDataHelper(): CategoryDataHelper
    {
        /** @var \SprykerTest\Zed\Category\Helper\CategoryDataHelper $categoryDataHelper */
        $categoryDataHelper = $this->getModule('\\' . CategoryDataHelper::class);

        return $categoryDataHelper;
    }

    protected function getMerchantCategoryHelper(): MerchantCategoryHelper
    {
        /** @var \SprykerTest\Shared\MerchantCategory\Helper\MerchantCategoryHelper $merchantCategoryHelper */
        $merchantCategoryHelper = $this->getModule('\\' . MerchantCategoryHelper::class);

        return $merchantCategoryHelper;
    }

    protected function getMerchantOpeningHoursDataHelper(): MerchantOpeningHoursDataHelper
    {
        /** @var \SprykerTest\Zed\MerchantOpeningHoursStorage\Helper\MerchantOpeningHoursDataHelper $merchantOpeningHoursDataHelper */
        $merchantOpeningHoursDataHelper = $this->getModule('\\' . MerchantOpeningHoursDataHelper::class);

        return $merchantOpeningHoursDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }
}
