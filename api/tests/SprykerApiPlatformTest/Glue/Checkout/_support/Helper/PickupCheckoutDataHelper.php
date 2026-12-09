<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\Helper;

use ArrayObject;
use Codeception\Module;
use Generated\Shared\Transfer\CountryTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\ProductOfferServiceTransfer;
use Generated\Shared\Transfer\ProductOfferStockTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ServicePointAddressTransfer;
use Generated\Shared\Transfer\ServicePointTransfer;
use Generated\Shared\Transfer\ServiceTransfer;
use Generated\Shared\Transfer\ShipmentMethodTransfer;
use Generated\Shared\Transfer\ShipmentTypeTransfer;
use Generated\Shared\Transfer\StockTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Shipment\Persistence\SpyShipmentMethodQuery;
use Orm\Zed\ShipmentTypeStorage\Persistence\SpyShipmentTypeStorageQuery;
use PHPUnit\Framework\Assert;
use ReflectionProperty;
use Spryker\Glue\Kernel\ClassResolver\Config\BundleConfigResolver;
use Spryker\Glue\ShipmentTypeServicePointsRestApi\Processor\Reader\ShipmentTypeStorageReader;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use SprykerTest\Shared\ProductOfferServicePoint\Helper\ProductOfferServiceHelper;
use SprykerTest\Shared\ProductOfferShipmentType\Helper\ProductOfferShipmentTypeHelper;
use SprykerTest\Shared\ProductOfferStock\Helper\ProductOfferStockDataHelper;
use SprykerTest\Shared\ServicePoint\Helper\ServicePointHelper;
use SprykerTest\Shared\ShipmentType\Helper\ShipmentTypeHelper;
use SprykerTest\Shared\ShipmentTypeServicePoint\Helper\ShipmentTypeServicePointHelper;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\DataCleanupHelperTrait;
use SprykerTest\Zed\Country\Helper\CountryDataHelper;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;

/**
 * The click-and-collect data a checkout with a service point needs: a published service point with
 * an address, the service point shipment type and a shipment method of it, and a merchant product offer
 * the service point provides for that shipment type.
 *
 * The Glue checkout validators read the service point and the shipment type from storage, and the
 * Zed quote mapper only keeps a pickup item whose offer the chosen service point serves.
 */
class PickupCheckoutDataHelper extends Module
{
    use DataCleanupHelperTrait;
    use StoreDataHelperTrait;

    public const string KEY_SHIPMENT_TYPE = 'shipmentType';

    public const string KEY_SHIPMENT_METHOD = 'shipmentMethod';

    public const string KEY_SERVICE_POINT = 'servicePoint';

    public const string KEY_PRODUCT_OFFER = 'productOffer';

    public const string KEY_SERVICE_TYPE = 'serviceType';

    /**
     * The country of the current store, so the service point address is a deliverable one.
     */
    protected const string SERVICE_POINT_COUNTRY_ISO2_CODE = 'DE';

    protected const string MESSAGE_NO_SERVICE_POINT_SHIPMENT_TYPE = 'ShipmentTypeServicePointsRestApiConfig::getApplicableShipmentTypeKeysForShippingAddress() returns no shipment type, so no checkout can choose a service point.';

    /**
     * @uses \Spryker\Glue\ShipmentTypeServicePointsRestApi\Processor\Reader\ShipmentTypeStorageReader::$shipmentTypeStorageCollectionTransfer
     */
    protected const string PROPERTY_SHIPMENT_TYPE_STORAGE_COLLECTION = 'shipmentTypeStorageCollectionTransfer';

    /**
     * The shipment type a service point may be chosen for differs per application (`pickup` in suite,
     * `in-center-service` in the B2B marketplace), so it is read from the configuration the Glue
     * checkout validators use.
     */
    protected function getServicePointShipmentTypeKey(): string
    {
        /** @var \Spryker\Glue\ShipmentTypeServicePointsRestApi\ShipmentTypeServicePointsRestApiConfig $shipmentTypeServicePointsRestApiConfig */
        $shipmentTypeServicePointsRestApiConfig = (new BundleConfigResolver())->resolve(ShipmentTypeStorageReader::class);
        $shipmentTypeKeys = $shipmentTypeServicePointsRestApiConfig->getApplicableShipmentTypeKeysForShippingAddress();

        if ($shipmentTypeKeys === []) {
            Assert::fail(static::MESSAGE_NO_SERVICE_POINT_SHIPMENT_TYPE);
        }

        return reset($shipmentTypeKeys);
    }

    /**
     * An active service point with an address in the current store, published to storage.
     */
    public function arrangePublishedServicePointWithAddress(): ServicePointTransfer
    {
        $servicePointTransfer = $this->getServicePointHelper()->haveServicePoint([
            ServicePointTransfer::IS_ACTIVE => true,
            ServicePointTransfer::STORE_RELATION => $this->buildCurrentStoreRelation(),
        ]);
        $servicePointAddressTransfer = $this->getServicePointHelper()->haveServicePointAddress([
            ServicePointAddressTransfer::SERVICE_POINT => $servicePointTransfer,
            ServicePointAddressTransfer::COUNTRY => $this->getCountryDataHelper()->haveCountry([
                CountryTransfer::ISO2_CODE => static::SERVICE_POINT_COUNTRY_ISO2_CODE,
            ]),
        ]);

        $this->getPublishHelper()->publishPendingEvents();

        return $servicePointTransfer->setAddress($servicePointAddressTransfer->setServicePoint(null));
    }

    /**
     * @return array{shipmentType: \Generated\Shared\Transfer\ShipmentTypeTransfer, serviceType: \Generated\Shared\Transfer\ServiceTypeTransfer}
     */
    public function arrangePublishedShipmentTypeServedByAServiceType(): array
    {
        $shipmentTypeTransfer = $this->getShipmentTypeHelper()->haveShipmentType([
            ShipmentTypeTransfer::IS_ACTIVE => true,
            ShipmentTypeTransfer::STORE_RELATION => $this->buildCurrentStoreRelation(),
        ]);
        $serviceTypeTransfer = $this->getServicePointHelper()->haveServiceType();
        $this->getShipmentTypeServicePointHelper()->haveShipmentTypeServiceTypeRelation($shipmentTypeTransfer, $serviceTypeTransfer);

        $this->getPublishHelper()->publishPendingEvents();

        return [
            static::KEY_SHIPMENT_TYPE => $shipmentTypeTransfer,
            static::KEY_SERVICE_TYPE => $serviceTypeTransfer,
        ];
    }

    /**
     * The whole click-and-collect chain for one product offer.
     *
     * @return array{shipmentType: \Generated\Shared\Transfer\ShipmentTypeTransfer, shipmentMethod: \Generated\Shared\Transfer\ShipmentMethodTransfer, servicePoint: \Generated\Shared\Transfer\ServicePointTransfer, productOffer: \Generated\Shared\Transfer\ProductOfferTransfer}
     */
    public function arrangePickupAtServicePoint(): array
    {
        $shipmentTypeTransfer = $this->getShipmentTypeHelper()->haveShipmentType([
            ShipmentTypeTransfer::IS_ACTIVE => true,
            ShipmentTypeTransfer::KEY => $this->getServicePointShipmentTypeKey(),
            ShipmentTypeTransfer::STORE_RELATION => $this->buildCurrentStoreRelation(),
        ]);
        $shipmentMethodTransfer = $this->arrangeShipmentMethodOfShipmentType($shipmentTypeTransfer);
        $servicePointTransfer = $this->arrangePublishedServicePointWithAddress();
        $productOfferTransfer = $this->arrangeProductOfferServedAt($servicePointTransfer, $shipmentTypeTransfer);

        $this->getPublishHelper()->publishPendingEvents();
        $this->resetShipmentTypeStorageMemo();

        // The fixture cleanup deletes the rows but leaves their storage behind, and a later test's
        // shipment method can reuse the id stored in it — which would turn that method into pickup.
        $this->getDataCleanupHelper()->_addCleanup(function () use ($shipmentTypeTransfer): void {
            SpyShipmentTypeStorageQuery::create()
                ->filterByFkShipmentType($shipmentTypeTransfer->getIdShipmentTypeOrFail())
                ->delete();
            $this->resetShipmentTypeStorageMemo();
        });

        return [
            static::KEY_SHIPMENT_TYPE => $shipmentTypeTransfer,
            static::KEY_SHIPMENT_METHOD => $shipmentMethodTransfer,
            static::KEY_SERVICE_POINT => $servicePointTransfer,
            static::KEY_PRODUCT_OFFER => $productOfferTransfer,
        ];
    }

    /**
     * The method is linked through an entity save rather than a query update, so the shipment-type
     * storage the Glue validators read is republished with the method in it.
     */
    protected function arrangeShipmentMethodOfShipmentType(ShipmentTypeTransfer $shipmentTypeTransfer): ShipmentMethodTransfer
    {
        $shipmentMethodTransfer = $this->getCheckoutDataHelper()->arrangeShipmentMethod();

        SpyShipmentMethodQuery::create()
            ->findOneByIdShipmentMethod($shipmentMethodTransfer->getIdShipmentMethodOrFail())
            ->setFkShipmentType($shipmentTypeTransfer->getIdShipmentTypeOrFail())
            ->save();

        $this->getPublishHelper()->publishPendingEvents();

        return $shipmentMethodTransfer;
    }

    protected function arrangeProductOfferServedAt(
        ServicePointTransfer $servicePointTransfer,
        ShipmentTypeTransfer $shipmentTypeTransfer,
    ): ProductOfferTransfer {
        $productConcreteTransfer = $this->getCheckoutDataHelper()->arrangeSellableProduct();
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
        ]);

        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
            ProductOfferTransfer::STORES => new ArrayObject([$this->getStoreDataHelper()->getCurrentStore()]),
        ]);

        $this->getProductOfferStockDataHelper()->haveProductOfferStock([
            ProductOfferStockTransfer::ID_PRODUCT_OFFER => $productOfferTransfer->getIdProductOfferOrFail(),
            ProductOfferStockTransfer::IS_NEVER_OUT_OF_STOCK => true,
            ProductOfferStockTransfer::STOCK => $this->getStockDataHelper()->haveStock([
                StockTransfer::IS_ACTIVE => true,
                StockTransfer::STORE_RELATION => $this->buildCurrentStoreRelation(),
            ])->toArray(),
        ]);

        $serviceTransfer = $this->getServicePointHelper()->haveService([
            ServiceTransfer::SERVICE_POINT => $servicePointTransfer->toArray(),
            ServiceTransfer::IS_ACTIVE => true,
        ]);
        $this->getShipmentTypeServicePointHelper()->haveShipmentTypeServiceTypeRelation(
            $shipmentTypeTransfer,
            $serviceTransfer->getServiceTypeOrFail(),
        );
        $this->getProductOfferServiceHelper()->haveProductOfferService([
            ProductOfferServiceTransfer::ID_PRODUCT_OFFER => $productOfferTransfer->getIdProductOfferOrFail(),
            ProductOfferServiceTransfer::ID_SERVICE => $serviceTransfer->getIdServiceOrFail(),
        ]);
        $this->getProductOfferShipmentTypeHelper()->haveProductOfferShipmentType($productOfferTransfer, $shipmentTypeTransfer);

        return $productOfferTransfer;
    }

    /**
     * The Glue reader keeps the store's shipment types in a static for the rest of the process, and
     * the suite runs every test in one process — so a type published after an earlier test read the
     * list is otherwise never seen.
     */
    protected function resetShipmentTypeStorageMemo(): void
    {
        (new ReflectionProperty(ShipmentTypeStorageReader::class, static::PROPERTY_SHIPMENT_TYPE_STORAGE_COLLECTION))
            ->setValue(null, null);
    }

    protected function buildCurrentStoreRelation(): StoreRelationTransfer
    {
        return (new StoreRelationTransfer())
            ->addIdStores($this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail())
            ->addStores($this->getStoreDataHelper()->getCurrentStore());
    }

    protected function getCheckoutDataHelper(): CheckoutDataHelper
    {
        /** @var \SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper $checkoutDataHelper */
        $checkoutDataHelper = $this->getModule('\\' . CheckoutDataHelper::class);

        return $checkoutDataHelper;
    }

    protected function getServicePointHelper(): ServicePointHelper
    {
        /** @var \SprykerTest\Shared\ServicePoint\Helper\ServicePointHelper $servicePointHelper */
        $servicePointHelper = $this->getModule('\\' . ServicePointHelper::class);

        return $servicePointHelper;
    }

    protected function getCountryDataHelper(): CountryDataHelper
    {
        /** @var \SprykerTest\Zed\Country\Helper\CountryDataHelper $countryDataHelper */
        $countryDataHelper = $this->getModule('\\' . CountryDataHelper::class);

        return $countryDataHelper;
    }

    protected function getShipmentTypeHelper(): ShipmentTypeHelper
    {
        /** @var \SprykerTest\Shared\ShipmentType\Helper\ShipmentTypeHelper $shipmentTypeHelper */
        $shipmentTypeHelper = $this->getModule('\\' . ShipmentTypeHelper::class);

        return $shipmentTypeHelper;
    }

    protected function getShipmentTypeServicePointHelper(): ShipmentTypeServicePointHelper
    {
        /** @var \SprykerTest\Shared\ShipmentTypeServicePoint\Helper\ShipmentTypeServicePointHelper $shipmentTypeServicePointHelper */
        $shipmentTypeServicePointHelper = $this->getModule('\\' . ShipmentTypeServicePointHelper::class);

        return $shipmentTypeServicePointHelper;
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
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

    protected function getProductOfferServiceHelper(): ProductOfferServiceHelper
    {
        /** @var \SprykerTest\Shared\ProductOfferServicePoint\Helper\ProductOfferServiceHelper $productOfferServiceHelper */
        $productOfferServiceHelper = $this->getModule('\\' . ProductOfferServiceHelper::class);

        return $productOfferServiceHelper;
    }

    protected function getProductOfferShipmentTypeHelper(): ProductOfferShipmentTypeHelper
    {
        /** @var \SprykerTest\Shared\ProductOfferShipmentType\Helper\ProductOfferShipmentTypeHelper $productOfferShipmentTypeHelper */
        $productOfferShipmentTypeHelper = $this->getModule('\\' . ProductOfferShipmentTypeHelper::class);

        return $productOfferShipmentTypeHelper;
    }

    protected function getStockDataHelper(): StockDataHelper
    {
        /** @var \SprykerTest\Shared\Stock\Helper\StockDataHelper $stockDataHelper */
        $stockDataHelper = $this->getModule('\\' . StockDataHelper::class);

        return $stockDataHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }
}
