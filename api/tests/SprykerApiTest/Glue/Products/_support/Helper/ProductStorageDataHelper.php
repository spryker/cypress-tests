<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\Helper;

use ArrayObject;
use Codeception\Module;
use Generated\Shared\DataBuilder\LocalizedAttributesBuilder;
use Generated\Shared\Transfer\ContentTypeAccessTransfer;
use Generated\Shared\Transfer\CustomerAccessTransfer;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\PaginationSearchResultTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductConfigurationTransfer;
use Generated\Shared\Transfer\ProductDiscontinuedNoteTransfer;
use Generated\Shared\Transfer\ProductDiscontinueRequestTransfer;
use Generated\Shared\Transfer\ProductReviewTransfer;
use Generated\Shared\Transfer\SpyProductMeasurementSalesUnitEntityTransfer;
use Generated\Shared\Transfer\SpyProductMeasurementUnitEntityTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\Product\Persistence\SpyProductAttributeKeyQuery;
use Spryker\DecimalObject\Decimal;
use Spryker\Zed\AvailabilityStorage\Communication\Plugin\Event\Subscriber\AvailabilityStorageEventSubscriber;
use Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface;
use Spryker\Zed\PriceProductStorage\Communication\Plugin\Event\Subscriber\PriceProductStorageEventSubscriber;
use Spryker\Zed\ProductAlternativeStorage\Communication\Plugin\Event\Subscriber\ProductAlternativeStorageEventSubscriber;
use Spryker\Zed\ProductDiscontinuedStorage\Communication\Plugin\Event\Subscriber\ProductDiscontinuedStorageEventSubscriber;
use Spryker\Zed\ProductImageStorage\Communication\Plugin\Event\Subscriber\ProductImageStorageEventSubscriber;
use Spryker\Zed\ProductMeasurementUnit\Dependency\ProductMeasurementUnitEvents;
use Spryker\Zed\ProductMeasurementUnitStorage\Communication\Plugin\Event\Subscriber\ProductMeasurementUnitStorageEventSubscriber;
use Spryker\Zed\ProductOptionStorage\Communication\Plugin\Event\Subscriber\ProductOptionStorageEventSubscriber;
use Spryker\Zed\ProductStorage\Communication\Plugin\Event\Subscriber\ProductStorageEventSubscriber;
use Spryker\Zed\TaxProductStorage\Communication\Plugin\Event\Subscriber\TaxProductStorageSubscriber;
use Spryker\Zed\TaxStorage\Communication\Plugin\Event\Subscriber\TaxStorageSubscriber;
use SprykerTest\Client\Search\Helper\SearchResponseStubHelper;
use SprykerTest\Shared\Availability\Helper\AvailabilityDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper;
use SprykerTest\Shared\ProductMeasurementUnit\Helper\ProductMeasurementUnitDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Shared\Testify\Helper\StorageCacheHelper;
use SprykerTest\Zed\CustomerAccess\Helper\CustomerAccessHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes the product data every storefront product resource reads, then pushes it into the
 * `spy_*_storage` tables.
 *
 * Every storage module this domain depends on still publishes the old way — an event subscriber
 * registered in `Pyz\Zed\Event\EventDependencyProvider` rather than a publisher plugin — which the
 * lane's `EventHelper` drops, so each one has to be put back **before the first write**.
 */
class ProductStorageDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    /**
     * The data builder's default code is a glossary key, and its dots make the last segment look
     * like a response format to the router — `/product-measurement-units/<code>` then fails with
     * `Format "…name" is not supported`. Real codes are UN/CEFACT symbols, which carry no dots.
     */
    public const string MEASUREMENT_UNIT_CODE = 'KGM';

    public const string META_TITLE = 'Storefront API product';

    public const string META_KEYWORDS = 'storefront, api, product';

    public const string META_DESCRIPTION = 'The abstract product every storefront product resource reads.';

    public const string SUPER_ATTRIBUTE_KEY = 'storefront_api_size';

    public const string SUPER_ATTRIBUTE_VALUE = 'M';

    public const string DISCONTINUED_NOTE = 'Replaced by its successor model.';

    public const string CONFIGURATOR_KEY = 'DATE_TIME_CONFIGURATOR';

    public const string DEFAULT_CONFIGURATION = '{"time_of_day":"1"}';

    public const string DEFAULT_DISPLAY_DATA = '{"Preferred time of the day":"Morning"}';

    /**
     * A localized, store-assigned abstract product with one concrete variant, published into
     * storage. Both SKUs on the returned transfer address a resource in this domain.
     *
     * @param array<string, mixed> $productConcreteOverride
     * @param array<string, mixed> $productAbstractOverride
     */
    public function arrangePublishedProduct(
        array $productConcreteOverride = [],
        array $productAbstractOverride = [],
    ): ProductConcreteTransfer {
        $productConcreteTransfer = $this->arrangeUnpublishedProduct($productConcreteOverride, $productAbstractOverride);

        $this->publishProductStorage();

        return $productConcreteTransfer;
    }

    /**
     * @param array<string, mixed> $productConcreteOverride
     * @param array<string, mixed> $productAbstractOverride
     */
    public function arrangeUnpublishedProduct(
        array $productConcreteOverride = [],
        array $productAbstractOverride = [],
    ): ProductConcreteTransfer {
        $this->registerStorageEventSubscribers();
        $this->arrangeSuperAttributeKey();

        $productConcreteOverride += [ProductConcreteTransfer::ATTRIBUTES => $this->buildProductAttributes()];
        $productAbstractOverride += [
            ProductAbstractTransfer::ATTRIBUTES => $this->buildProductAttributes(),
            ProductAbstractTransfer::LOCALIZED_ATTRIBUTES => [$this->buildCompleteLocalizedAttributes()],
        ];

        return $this->getProductDataHelper()->haveFullProduct($productConcreteOverride, $productAbstractOverride);
    }

    /**
     * The product resources answer the meta fields and the attribute map on every read, and
     * `haveFullProduct()` seeds only a name - so the arranged product carries the rest rather than
     * reporting them as absent.
     *
     * @return array<string, mixed>
     */
    protected function buildCompleteLocalizedAttributes(): array
    {
        // Built rather than handed over as an override, so the randomised description is drawn once
        // and the abstract product and its concrete carry the same one.
        return (new LocalizedAttributesBuilder([
            LocalizedAttributesTransfer::NAME => uniqid('Product #', true),
            LocalizedAttributesTransfer::LOCALE => $this->getLocator()->locale()->facade()->getCurrentLocale(),
            LocalizedAttributesTransfer::META_TITLE => static::META_TITLE,
            LocalizedAttributesTransfer::META_KEYWORDS => static::META_KEYWORDS,
            LocalizedAttributesTransfer::META_DESCRIPTION => static::META_DESCRIPTION,
            LocalizedAttributesTransfer::ATTRIBUTES => $this->buildProductAttributes(),
        ]))->build()->toArray();
    }

    /**
     * @return array<string, string>
     */
    protected function buildProductAttributes(): array
    {
        return [static::SUPER_ATTRIBUTE_KEY => static::SUPER_ATTRIBUTE_VALUE];
    }

    /**
     * The abstract product's `superAttributes` and `superAttributesDefinition` carry an attribute
     * only when its key is marked super, so the key the arranged product uses is created as one.
     */
    protected function arrangeSuperAttributeKey(): void
    {
        $productAttributeKeyEntity = SpyProductAttributeKeyQuery::create()
            ->filterByKey(static::SUPER_ATTRIBUTE_KEY)
            ->findOneOrCreate();
        $productAttributeKeyEntity->setIsSuper(true);
        $productAttributeKeyEntity->save();
    }

    public function registerStorageEventSubscribers(): void
    {
        $this->getPublishHelper()->registerEventSubscribers([
            new ProductStorageEventSubscriber(),
            new PriceProductStorageEventSubscriber(),
            new AvailabilityStorageEventSubscriber(),
            new ProductImageStorageEventSubscriber(),
            new ProductAlternativeStorageEventSubscriber(),
            new ProductOptionStorageEventSubscriber(),
            new ProductMeasurementUnitStorageEventSubscriber(),
            new TaxProductStorageSubscriber(),
            new TaxStorageSubscriber(),
            new ProductDiscontinuedStorageEventSubscriber(),
        ]);
    }

    public function arrangePublishedDiscontinuedConfigurableProduct(): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->arrangePublishedProduct();
        $productDiscontinuedFacade = $this->getLocator()->productDiscontinued()->facade();

        $productDiscontinuedTransfer = $productDiscontinuedFacade->markProductAsDiscontinued(
            (new ProductDiscontinueRequestTransfer())->setIdProduct($productConcreteTransfer->getIdProductConcreteOrFail()),
        )->getProductDiscontinuedOrFail();
        $productDiscontinuedFacade->saveDiscontinuedNote(
            (new ProductDiscontinuedNoteTransfer())
                ->setFkProductDiscontinued($productDiscontinuedTransfer->getIdProductDiscontinuedOrFail())
                ->setFkLocale($this->getLocator()->locale()->facade()->getCurrentLocale()->getIdLocaleOrFail())
                ->setNote(static::DISCONTINUED_NOTE),
        );
        // The storage row is written when the product is marked, before the note exists, and the
        // note write alone does not rewrite it.
        $this->getLocator()->productDiscontinuedStorage()->facade()->publish([$productDiscontinuedTransfer->getIdProductDiscontinuedOrFail()]);

        $productConfigurationTransfer = $this->getProductConfigurationHelper()->haveProductConfigurationTransferPersisted([
            ProductConfigurationTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductConfigurationTransfer::CONFIGURATOR_KEY => static::CONFIGURATOR_KEY,
            ProductConfigurationTransfer::DEFAULT_CONFIGURATION => static::DEFAULT_CONFIGURATION,
            ProductConfigurationTransfer::DEFAULT_DISPLAY_DATA => static::DEFAULT_DISPLAY_DATA,
            ProductConfigurationTransfer::IS_COMPLETE => true,
        ]);
        // The configuration storage publishes off a queue the lane never consumes, so the publisher is
        // driven directly.
        $this->getLocator()->productConfigurationStorage()->facade()->writeCollectionByProductConfigurationEvents([
            (new EventEntityTransfer())->setId($productConfigurationTransfer->getIdProductConfigurationOrFail()),
        ]);

        $this->publishProductStorage();

        return $productConcreteTransfer;
    }

    /**
     * Drains everything the arrange step has written so far. Call it again after writing data on
     * top of an already published product; each call publishes only what is still pending.
     */
    public function publishProductStorage(): void
    {
        $this->getPublishHelper()->publishPendingEvents();
    }

    public function arrangePublishedDiscontinuedProduct(string $note): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->arrangePublishedProduct();

        $productDiscontinuedFacade = $this->getLocator()->productDiscontinued()->facade();
        $productDiscontinuedTransfer = $productDiscontinuedFacade->markProductAsDiscontinued(
            (new ProductDiscontinueRequestTransfer())->setIdProduct($productConcreteTransfer->getIdProductConcreteOrFail()),
        )->getProductDiscontinuedOrFail();

        $productDiscontinuedFacade->saveDiscontinuedNote(
            (new ProductDiscontinuedNoteTransfer())
                ->setFkProductDiscontinued($productDiscontinuedTransfer->getIdProductDiscontinuedOrFail())
                ->setFkLocale($this->getLocator()->locale()->facade()->getCurrentLocale()->getIdLocaleOrFail())
                ->setNote($note),
        );

        $this->publishProductStorage();

        return $productConcreteTransfer;
    }

    /**
     * @param array<string, mixed> $override
     */
    public function arrangePublishedProductMeasurementUnit(
        array $override = [],
    ): SpyProductMeasurementUnitEntityTransfer {
        $this->getPublishHelper()->registerEventSubscribers([new ProductMeasurementUnitStorageEventSubscriber()]);

        $productMeasurementUnitEntityTransfer = $this->getProductMeasurementUnitDataHelper()->haveProductMeasurementUnit($override + [
            SpyProductMeasurementUnitEntityTransfer::CODE => static::MEASUREMENT_UNIT_CODE,
        ]);

        $this->getPublishHelper()->publishEntities(
            ProductMeasurementUnitEvents::PRODUCT_MEASUREMENT_UNIT_PUBLISH,
            [$productMeasurementUnitEntityTransfer->getIdProductMeasurementUnitOrFail()],
        );

        return $productMeasurementUnitEntityTransfer;
    }

    /**
     * A sales unit on an already published concrete product, pushed into
     * `spy_product_concrete_measurement_unit_storage`. The base unit ties the measurement unit to
     * the abstract product; the sales unit is what the concrete product is actually sold in.
     *
     * Call it once per measurement unit the product is sold in: each call adds that unit's base
     * unit and re-publishes the concrete product, so the storage row ends up carrying every sales
     * unit written so far.
     *
     * @param array<string, mixed> $override
     */
    public function arrangePublishedSalesUnit(
        ProductConcreteTransfer $productConcreteTransfer,
        SpyProductMeasurementUnitEntityTransfer $productMeasurementUnitEntityTransfer,
        array $override = [],
    ): SpyProductMeasurementSalesUnitEntityTransfer {
        $idProductMeasurementUnit = $productMeasurementUnitEntityTransfer->getIdProductMeasurementUnitOrFail();

        $productMeasurementBaseUnitEntityTransfer = $this->getProductMeasurementUnitDataHelper()->haveProductMeasurementBaseUnit(
            $productConcreteTransfer->getFkProductAbstractOrFail(),
            $idProductMeasurementUnit,
        );

        $salesUnitEntityTransfer = $this->getProductMeasurementUnitDataHelper()->haveProductMeasurementSalesUnit(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $idProductMeasurementUnit,
            $productMeasurementBaseUnitEntityTransfer->getIdProductMeasurementBaseUnitOrFail(),
            $override,
        );

        $this->getPublishHelper()->publishEntities(
            ProductMeasurementUnitEvents::PRODUCT_CONCRETE_MEASUREMENT_UNIT_PUBLISH,
            [$productConcreteTransfer->getIdProductConcreteOrFail()],
        );

        return $salesUnitEntityTransfer;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getProductConfigurationHelper(): ProductConfigurationHelper
    {
        /** @var \SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper $productConfigurationHelper */
        $productConfigurationHelper = $this->getModule('\\' . ProductConfigurationHelper::class);

        return $productConfigurationHelper;
    }

    protected function getProductMeasurementUnitDataHelper(): ProductMeasurementUnitDataHelper
    {
        /** @var \SprykerTest\Shared\ProductMeasurementUnit\Helper\ProductMeasurementUnitDataHelper $productMeasurementUnitDataHelper */
        $productMeasurementUnitDataHelper = $this->getModule('\\' . ProductMeasurementUnitDataHelper::class);

        return $productMeasurementUnitDataHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }

    /**
     * The availability arrange both the abstract and the concrete availability suites need: both
     * read the same `spy_availability_storage` row, which carries the abstract quantity and the
     * per-concrete breakdown.
     */
    public function arrangeProductWithPublishedAvailability(?Decimal $quantity = null): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->arrangePublishedProduct();

        $this->getAvailabilityDataHelper()->haveAvailabilityAbstract($productConcreteTransfer, $quantity);

        $this->publishProductStorage();

        return $productConcreteTransfer;
    }

    /**
     * Product reviews resolve out of search rather than storage, so the review a compound document
     * carries is arranged on the search seam.
     */
    public function arrangeSearchWithSingleReview(int $idProductReview, int $rating, string $summary): void
    {
        $this->getSearchResponseStubHelper()->stubSearchResult([
            'productReviews' => [
                (new ProductReviewTransfer())
                    ->setIdProductReview($idProductReview)
                    ->setRating($rating)
                    ->setSummary($summary),
            ],
            'pagination' => (new PaginationSearchResultTransfer())
                ->setNumFound(1)
                ->setCurrentPage(1)
                ->setMaxPage(1)
                ->setCurrentItemsPerPage(1),
        ]);
    }

    /**
     * The storage reader drops every option price unless the requesting customer holds
     * `SeePricePermissionPlugin`, which an anonymous customer only gets from a published
     * unauthenticated-customer-access row - and the lane's database template ships none.
     */
    public function arrangeUnrestrictedContentTypeForAnonymousCustomer(string $contentType): void
    {
        $this->getCustomerAccessHelper()->haveCustomerAccess([
            CustomerAccessTransfer::CONTENT_TYPE_ACCESS => [
                [
                    ContentTypeAccessTransfer::CONTENT_TYPE => $contentType,
                    ContentTypeAccessTransfer::IS_RESTRICTED => false,
                ],
            ],
        ]);

        $this->getCustomerAccessStorageFacade()->publish();
        $this->getStorageCacheHelper()->resetStorageCaches();
    }

    /**
     * The product-label dictionary publisher skips a label that is not assigned to the requesting
     * store.
     */
    public function buildAllStoresRelation(): StoreRelationTransfer
    {
        $storeTransfers = $this->getStoreDataHelper()->getAllStores();

        return (new StoreRelationTransfer())
            ->setIdStores(array_map(
                static fn (StoreTransfer $storeTransfer): int => $storeTransfer->getIdStoreOrFail(),
                $storeTransfers,
            ))
            ->setStores(new ArrayObject($storeTransfers));
    }

    /**
     * The ids of the compounded resources of one type, sorted, so a test compares sets rather than
     * the order the serializer happened to produce.
     *
     * @return array<string>
     */
    public function includedIdsOfType(Response $response, string $type): array
    {
        /** @var array{included?: array<array{type: string, id: string}>} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $ids = [];
        foreach ($document['included'] ?? [] as $resourceObject) {
            if ($resourceObject['type'] !== $type) {
                continue;
            }

            $ids[] = (string)$resourceObject['id'];
        }

        sort($ids);

        return $ids;
    }

    /**
     * The linkage ids of one relationship, sorted for the same reason as {@see includedIdsOfType()}.
     *
     * @param array<string, mixed> $relationships
     *
     * @return array<string>
     */
    public function relationshipIds(array $relationships, string $relationshipName): array
    {
        $ids = array_column($relationships[$relationshipName]['data'], 'id');

        sort($ids);

        return $ids;
    }

    /**
     * @param array<string> $values
     *
     * @return array<string>
     */
    public function sortedIds(array $values): array
    {
        sort($values);

        return $values;
    }

    protected function getCustomerAccessStorageFacade(): CustomerAccessStorageFacadeInterface
    {
        /** @var \Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface $customerAccessStorageFacade */
        $customerAccessStorageFacade = $this->getLocator()->customerAccessStorage()->facade();

        return $customerAccessStorageFacade;
    }

    protected function getAvailabilityDataHelper(): AvailabilityDataHelper
    {
        /** @var \SprykerTest\Shared\Availability\Helper\AvailabilityDataHelper $availabilityDataHelper */
        $availabilityDataHelper = $this->getModule('\\' . AvailabilityDataHelper::class);

        return $availabilityDataHelper;
    }

    protected function getSearchResponseStubHelper(): SearchResponseStubHelper
    {
        /** @var \SprykerTest\Client\Search\Helper\SearchResponseStubHelper $searchResponseStubHelper */
        $searchResponseStubHelper = $this->getModule('\\' . SearchResponseStubHelper::class);

        return $searchResponseStubHelper;
    }

    protected function getCustomerAccessHelper(): CustomerAccessHelper
    {
        /** @var \SprykerTest\Zed\CustomerAccess\Helper\CustomerAccessHelper $customerAccessHelper */
        $customerAccessHelper = $this->getModule('\\' . CustomerAccessHelper::class);

        return $customerAccessHelper;
    }

    protected function getStorageCacheHelper(): StorageCacheHelper
    {
        /** @var \SprykerTest\Shared\Testify\Helper\StorageCacheHelper $storageCacheHelper */
        $storageCacheHelper = $this->getModule('\\' . StorageCacheHelper::class);

        return $storageCacheHelper;
    }
}
