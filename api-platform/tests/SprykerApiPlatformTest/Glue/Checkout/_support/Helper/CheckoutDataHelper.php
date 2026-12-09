<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\Helper;

use Codeception\Module;
use Codeception\Stub;
use Generated\Shared\DataBuilder\AddressBuilder;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressCollectionTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PaymentMethodTransfer;
use Generated\Shared\Transfer\PaymentProviderTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestAddressTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Generated\Shared\Transfer\RestCustomerTransfer;
use Generated\Shared\Transfer\RestPaymentTransfer;
use Generated\Shared\Transfer\RestServicePointTransfer;
use Generated\Shared\Transfer\RestShipmentsTransfer;
use Generated\Shared\Transfer\RestShipmentTransfer;
use Generated\Shared\Transfer\ShipmentMethodTransfer;
use Generated\Shared\Transfer\ShipmentTypeTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Quote\Persistence\SpyQuoteQuery;
use PHPUnit\Framework\Assert;
use Spryker\Client\SharedCart\Plugin\ReadSharedCartPermissionPlugin;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Shared\Price\PriceConfig;
use Spryker\Zed\OauthPermission\Business\OauthPermissionBusinessFactory;
use Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface;
use Spryker\Zed\OauthPermission\OauthPermissionDependencyProvider;
use SprykerTest\ApiPlatform\Helper\ApiLoginHelper;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper;
use SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper;
use SprykerTest\Shared\Payment\Helper\PaymentDataHelperTrait;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\SharedCart\Helper\SharedCartHelper;
use SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelper;
use SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelperTrait;
use SprykerTest\Shared\ShipmentType\Helper\ShipmentTypeHelper;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper;
use SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;
use SprykerTest\Zed\QuoteCheckoutConnector\Helper\QuoteCheckoutLockHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The data the checkout suites arrange before they issue a request: the locks the order placement
 * takes, a sellable product, the payment methods the checkout data lists and the request names, and
 * a shipment method.
 *
 * It also owns the requests the checkout suites send, so a test names the operation rather than
 * the URI and the resource type.
 */
class CheckoutDataHelper extends Module
{
    use ApiRequestHelperTrait;
    use DependencyHelperTrait;
    use PaymentDataHelperTrait;
    use ShipmentMethodDataHelperTrait;
    use StoreDataHelperTrait;

    protected const string URI_CARTS = '/carts';

    protected const string URI_CHECKOUT_DATA = '/checkout-data';

    protected const string URI_CHECKOUT = '/checkout';

    protected const string URI_COMPANY_USER_ACCESS_TOKENS = '/company-user-access-tokens';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::RESOURCE_CARTS
     */
    protected const string RESOURCE_CARTS = 'carts';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::RESOURCE_CART_ITEMS
     */
    protected const string RESOURCE_CART_ITEMS = 'items';

    /**
     * @uses \Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig::RESOURCE_CHECKOUT_DATA
     */
    protected const string RESOURCE_CHECKOUT_DATA = 'checkout-data';

    /**
     * @uses \Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig::RESOURCE_CHECKOUT
     */
    protected const string RESOURCE_CHECKOUT = 'checkout';

    protected const string ATTRIBUTE_ID_CART = 'idCart';

    protected const string ATTRIBUTE_PAYMENTS = 'payments';

    protected const string ATTRIBUTE_SHIPMENT = 'shipment';

    protected const string ATTRIBUTE_BILLING_ADDRESS = 'billingAddress';

    protected const string ATTRIBUTE_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string ATTRIBUTE_CUSTOMER = 'customer';

    protected const string ATTRIBUTE_SHIPMENTS = 'shipments';

    protected const string ATTRIBUTE_SERVICE_POINTS = 'servicePoints';

    public const string KEY_CART_UUID = 'cartUuid';

    public const string KEY_ITEM_GROUP_KEY = 'itemGroupKey';

    public const string KEY_COMPANY_USER = 'companyUser';

    protected const string READ_ONLY_PERMISSION_GROUP_NAME_PATTERN = 'read-only-%s';

    protected const int QUOTE_ITEM_QUANTITY = 1;

    protected const string CART_NAME = 'Storefront API checkout cart';

    protected const string CART_NAME_CONFIGURABLE = 'Configurable checkout cart';

    protected const string ANONYMOUS_CUSTOMER_UNIQUE_ID = 'checkout-storefront-api-guest';

    protected const string CONFIGURATION_SUBMITTED = '{"time_of_day":"2"}';

    protected const string DISPLAY_DATA_SUBMITTED = '{"Preferred time of the day":"Afternoon"}';

    /**
     * @uses \Spryker\Glue\CompanyUserAuthRestApi\CompanyUserAuthRestApiConfig::RESOURCE_COMPANY_USER_ACCESS_TOKENS
     */
    protected const string RESOURCE_COMPANY_USER_ACCESS_TOKENS = 'company-user-access-tokens';

    /**
     * @uses \Spryker\Zed\Payment\Business\Payment\PaymentMethodFilter::PAYMENT_PROVIDER_NAME_DUMMY_PAYMENT
     */
    public const string PAYMENT_PROVIDER_NAME = 'DummyPayment';

    public const string PAYMENT_METHOD_NAME = 'Invoice';

    /**
     * The payment selection the request's provider/method pair maps to, and the key the order's
     * state machine is looked up under.
     *
     * @uses \Spryker\Shared\DummyPayment\DummyPaymentConfig::PAYMENT_METHOD_INVOICE
     */
    public const string PAYMENT_METHOD_KEY_DUMMY_PAYMENT_INVOICE = 'dummyPaymentInvoice';

    public const string AVAILABLE_PAYMENT_METHOD_NAME = 'Storefront API invoice';

    public const string AVAILABLE_PAYMENT_METHOD_KEY = 'storefront-api-invoice';

    public const string AVAILABLE_PAYMENT_PROVIDER_KEY = 'storefront-api-payment-provider';

    public const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const int PRODUCT_NET_AMOUNT = 770;

    protected const int PRODUCT_GROSS_AMOUNT = 880;

    /**
     * Both locks the order placement takes — the OMS trigger lock and the duplicate-order guard —
     * are backed by Redis on this project, which the host lane does not have. Each keeps running;
     * only where it stores its flag changes.
     */
    public function arrangeRedisFreeCheckoutLocks(): void
    {
        $this->getOmsTriggerLockHelper()->useDatabaseBackedOmsTriggerLock();
        $this->getQuoteCheckoutLockHelper()->useInMemoryQuoteCheckoutLock();
    }

    /**
     * A concrete product with stock and a price in the current store — the minimum a cart item needs
     * to pass the Zed-side cart pre-checks the order placement runs again.
     */
    public function arrangeSellableProduct(): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $this->getStockDataHelper()->haveProductInStockForStore($this->getStoreDataHelper()->getCurrentStore(), [
            StockProductTransfer::SKU => $productConcreteTransfer->getSku(),
            StockProductTransfer::IS_NEVER_OUT_OF_STOCK => 1,
        ]);

        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSku(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSku(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcrete(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => static::PRODUCT_NET_AMOUNT,
                MoneyValueTransfer::GROSS_AMOUNT => static::PRODUCT_GROSS_AMOUNT,
            ],
        ]);

        return $productConcreteTransfer;
    }

    /**
     * A payment method the Payment facade reports as available for the current store. The database
     * template ships none, so without this the checkout data carries an empty payment-method set.
     */
    public function arrangeAvailablePaymentMethod(): PaymentMethodTransfer
    {
        return $this->getPaymentDataHelper()->havePaymentMethodWithPaymentProviderPersisted([
            PaymentMethodTransfer::NAME => static::AVAILABLE_PAYMENT_METHOD_NAME,
            PaymentMethodTransfer::PAYMENT_METHOD_KEY => static::AVAILABLE_PAYMENT_METHOD_KEY,
            PaymentMethodTransfer::IS_ACTIVE => true,
            PaymentMethodTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
            PaymentMethodTransfer::PAYMENT_PROVIDER => [
                PaymentProviderTransfer::PAYMENT_PROVIDER_KEY => static::AVAILABLE_PAYMENT_PROVIDER_KEY,
            ],
        ]);
    }

    /**
     * The payment method the checkout request names, under the key the order's state machine is
     * mapped to. Distinct from {@see arrangeAvailablePaymentMethod()}, which only has to be
     * *listed* by the checkout data.
     */
    public function arrangePlaceableInvoicePaymentMethod(): PaymentMethodTransfer
    {
        return $this->haveInvoicePaymentMethod(true);
    }

    /**
     * The same payment method, persisted inactive. Only a persisted method can be unavailable: one
     * the state machine maps but the database lacks is offered as an infrastructural method.
     */
    public function arrangeInactiveInvoicePaymentMethod(): PaymentMethodTransfer
    {
        return $this->haveInvoicePaymentMethod(false);
    }

    protected function haveInvoicePaymentMethod(bool $isActive): PaymentMethodTransfer
    {
        return $this->getPaymentDataHelper()->havePaymentMethodWithPaymentProviderPersisted([
            PaymentMethodTransfer::NAME => static::PAYMENT_METHOD_NAME,
            PaymentMethodTransfer::PAYMENT_METHOD_KEY => static::PAYMENT_METHOD_KEY_DUMMY_PAYMENT_INVOICE,
            PaymentMethodTransfer::IS_ACTIVE => $isActive,
            PaymentMethodTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
            PaymentMethodTransfer::PAYMENT_PROVIDER => [
                PaymentProviderTransfer::NAME => static::PAYMENT_PROVIDER_NAME,
                PaymentProviderTransfer::PAYMENT_PROVIDER_KEY => static::PAYMENT_PROVIDER_NAME,
            ],
        ]);
    }

    public function arrangeShipmentMethod(): ShipmentMethodTransfer
    {
        return $this->getShipmentMethodDataHelper()->haveShipmentMethod(
            [ShipmentMethodTransfer::IS_ACTIVE => true],
            [],
            ShipmentMethodDataHelper::DEFAULT_PRICE_LIST,
            [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
        );
    }

    /**
     * The provider reads the store's shipment-type list and then each type by uuid, so both the type
     * and its store relation have to be published before the request under test.
     */
    public function arrangePublishedShipmentType(): ShipmentTypeTransfer
    {
        $shipmentTypeTransfer = $this->getShipmentTypeHelper()->haveShipmentType([
            ShipmentTypeTransfer::IS_ACTIVE => true,
            ShipmentTypeTransfer::STORE_RELATION => (new StoreRelationTransfer())
                ->addStores($this->getStoreDataHelper()->getCurrentStore()),
        ]);

        $this->getPublishHelper()->publishPendingEvents();

        return $shipmentTypeTransfer;
    }

    /**
     * The company-user permission cache is written through the *StorageRedis* client, which the
     * host lane has no server for. Nothing reads the cache back here — the permissions are read
     * from the database on every request — so discarding the write costs no coverage.
     */
    public function stubCompanyUserPermissionStorage(): void
    {
        /** @var \Spryker\Zed\OauthPermission\Dependency\Client\OauthPermissionToStorageRedisClientInterface $storageRedisClientStub */
        $storageRedisClientStub = Stub::makeEmpty(OauthPermissionToStorageRedisClientInterface::class);

        $this->getDependencyHelper()->setDependency(
            OauthPermissionDependencyProvider::CLIENT_STORAGE_REDIS,
            $storageRedisClientStub,
            OauthPermissionBusinessFactory::class,
        );
    }

    protected function getShipmentTypeHelper(): ShipmentTypeHelper
    {
        /** @var \SprykerTest\Shared\ShipmentType\Helper\ShipmentTypeHelper $shipmentTypeHelper */
        $shipmentTypeHelper = $this->getModule('\\' . ShipmentTypeHelper::class);

        return $shipmentTypeHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }

    protected function getOmsTriggerLockHelper(): OmsTriggerLockHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper $omsTriggerLockHelper */
        $omsTriggerLockHelper = $this->getModule('\\' . OmsTriggerLockHelper::class);

        return $omsTriggerLockHelper;
    }

    protected function getQuoteCheckoutLockHelper(): QuoteCheckoutLockHelper
    {
        /** @var \SprykerTest\Zed\QuoteCheckoutConnector\Helper\QuoteCheckoutLockHelper $quoteCheckoutLockHelper */
        $quoteCheckoutLockHelper = $this->getModule('\\' . QuoteCheckoutLockHelper::class);

        return $quoteCheckoutLockHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getStockDataHelper(): StockDataHelper
    {
        /** @var \SprykerTest\Shared\Stock\Helper\StockDataHelper $stockDataHelper */
        $stockDataHelper = $this->getModule('\\' . StockDataHelper::class);

        return $stockDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }

    /**
     * An authenticated customer who owns an active company user.
     *
     * The grant resolves the company user by uuid straight out of `spy_company_user` and refuses
     * when its customer reference differs from the requesting one, so no publish step is involved -
     * unlike the company-user *identity* claim, which does read storage.
     */
    public function arrangeCompanyUserOfAuthenticatedCustomer(): CompanyUserTransfer
    {
        $this->stubCompanyUserPermissionStorage();

        $companyUserTransfer = $this->getCompanyUserDataHelper()->haveUnpublishedCompanyUserForNewCustomer();

        $this->getApiLoginHelper()->actingAsCustomer($companyUserTransfer->getCustomerOrFail());

        return $companyUserTransfer;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postCompanyUserAccessToken(array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_COMPANY_USER_ACCESS_TOKENS,
            $this->encodeJsonApiBody(static::RESOURCE_COMPANY_USER_ACCESS_TOKENS, $attributes),
        );
    }

    /**
     * @return array<string, mixed> The cart uuid under {@see static::KEY_CART_UUID}, the company user
     *   the cart is shared with read-only, and acted as, under {@see static::KEY_COMPANY_USER}.
     */
    public function arrangeCartSharedReadOnlyWithAuthenticatedCompanyUser(): array
    {
        $this->stubCompanyUserPermissionStorage();

        $ownerCompanyUserTransfer = $this->getCompanyUserDataHelper()->haveCompanyUserForNewCustomer();
        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($ownerCompanyUserTransfer);
        $cartUuid = $this->arrangeCheckoutReadyCart();

        $holderCompanyUserTransfer = $this->getCompanyUserDataHelper()->haveCompanyUserForNewCustomerInCompany(
            $ownerCompanyUserTransfer->getCompanyOrFail(),
        );
        $this->getSharedCartHelper()->haveQuoteCompanyUser(
            $holderCompanyUserTransfer,
            (new QuoteTransfer())->setIdQuote(SpyQuoteQuery::create()->findOneByUuid($cartUuid)->getIdQuote()),
            $this->getSharedCartHelper()->haveQuotePermissionGroup(
                sprintf(static::READ_ONLY_PERMISSION_GROUP_NAME_PATTERN, uniqid()),
                [ReadSharedCartPermissionPlugin::KEY],
            ),
        );
        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($holderCompanyUserTransfer);

        return [static::KEY_CART_UUID => $cartUuid, static::KEY_COMPANY_USER => $holderCompanyUserTransfer];
    }

    protected function getSharedCartHelper(): SharedCartHelper
    {
        /** @var \SprykerTest\Shared\SharedCart\Helper\SharedCartHelper $sharedCartHelper */
        $sharedCartHelper = $this->getModule('\\' . SharedCartHelper::class);

        return $sharedCartHelper;
    }

    protected function getCompanyUserDataHelper(): CompanyUserDataHelper
    {
        /** @var \SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper $companyUserDataHelper */
        $companyUserDataHelper = $this->getModule('\\' . CompanyUserDataHelper::class);

        return $companyUserDataHelper;
    }

    protected function getApiLoginHelper(): ApiLoginHelper
    {
        /** @var \SprykerTest\ApiPlatform\Helper\ApiLoginHelper $apiLoginHelper */
        $apiLoginHelper = $this->getModule('\\' . ApiLoginHelper::class);

        return $apiLoginHelper;
    }

    /**
     * A cart the checkout can place: one sellable item, priced in the current store's currency and
     * price mode.
     *
     * Built through `POST /carts` rather than the Quote facade. Saving a quote runs
     * `AddSuccessMessageAfterQuoteCreatedPlugin`, whose Zed messenger translates through the
     * application container - which exists inside a Glue request and not in the test body, where a
     * direct facade call dies on `GlobalContainer has not been initialized`.
     *
     * @return string The cart uuid.
     */
    public function arrangeCheckoutReadyCart(): string
    {
        return $this->arrangeCheckoutReadyCartWithItemGroupKey()[static::KEY_CART_UUID];
    }

    /**
     * The same cart, together with the group key of its item, which a split-shipment payload
     * addresses the item by.
     *
     * @return array<string, string> The cart uuid under {@see static::KEY_CART_UUID}, the group key
     *   under {@see static::KEY_ITEM_GROUP_KEY}.
     */
    public function arrangeCheckoutReadyCartWithItemGroupKey(): array
    {
        return $this->arrangeCartWithItem([
            RestCartItemsAttributesTransfer::SKU => $this->arrangeSellableProduct()->getSkuOrFail(),
        ]);
    }

    /**
     * A cart holding one item of the given product offer, keyed like
     * {@see arrangeCheckoutReadyCartWithItemGroupKey()}.
     *
     * @return array<string, string>
     */
    public function arrangeCartWithProductOffer(ProductOfferTransfer $productOfferTransfer): array
    {
        return $this->arrangeCartWithItem([
            RestCartItemsAttributesTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $productOfferTransfer->getMerchantReferenceOrFail(),
        ]);
    }

    /**
     * @param array<string, mixed> $itemAttributes
     *
     * @return array<string, string>
     */
    protected function arrangeCartWithItem(array $itemAttributes): array
    {
        $cartUuid = $this->arrangeEmptyCart(static::CART_NAME);

        $itemGroupKey = $this->postCartItem(
            $cartUuid,
            $itemAttributes + [RestCartItemsAttributesTransfer::QUANTITY => static::QUOTE_ITEM_QUANTITY],
        );

        return [static::KEY_CART_UUID => $cartUuid, static::KEY_ITEM_GROUP_KEY => $itemGroupKey];
    }

    /**
     * A cart holding one item of a configurable product, its configuration complete - the cart the
     * checkout accepts.
     *
     * @return string The cart uuid.
     */
    public function arrangeCartWithConfigurableItem(): string
    {
        return $this->arrangeCartWithConfiguredItem(
            $this->getProductConfigurationDataHelper()->buildProductConfigurationInstanceAttributes(
                static::CONFIGURATION_SUBMITTED,
                static::DISPLAY_DATA_SUBMITTED,
            ),
        );
    }

    /**
     * The same cart with the configuration marked incomplete, which is what the checkout refuses.
     *
     * @return string The cart uuid.
     */
    public function arrangeCartWithIncompleteConfigurableItem(): string
    {
        return $this->arrangeCartWithConfiguredItem(
            $this->getProductConfigurationDataHelper()->buildIncompleteProductConfigurationInstanceAttributes(
                static::CONFIGURATION_SUBMITTED,
                static::DISPLAY_DATA_SUBMITTED,
            ),
        );
    }

    /**
     * @return string The SKU of a sellable product carrying a published product configuration.
     */
    public function arrangeConfigurableProduct(): string
    {
        $productConcreteTransfer = $this->arrangeSellableProduct();

        $this->getProductConfigurationDataHelper()->publishProductConfigurationFor($productConcreteTransfer);

        return $productConcreteTransfer->getSkuOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildCheckoutAttributes(
        string $idCart,
        CustomerTransfer $customerTransfer,
        ShipmentMethodTransfer $shipmentMethodTransfer,
    ): array {
        $addressTransfer = (new AddressBuilder())->build();

        return [
            static::ATTRIBUTE_ID_CART => $idCart,
            static::ATTRIBUTE_BILLING_ADDRESS => $this->buildAddressAttributes($addressTransfer),
            static::ATTRIBUTE_SHIPPING_ADDRESS => $this->buildAddressAttributes($addressTransfer),
            static::ATTRIBUTE_CUSTOMER => $this->buildCustomerAttributes($customerTransfer),
            static::ATTRIBUTE_PAYMENTS => $this->buildPaymentAttributes(),
            static::ATTRIBUTE_SHIPMENT => [
                RestShipmentTransfer::ID_SHIPMENT_METHOD => $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSplitShipmentCheckoutAttributes(
        string $idCart,
        CustomerTransfer $customerTransfer,
        ShipmentMethodTransfer $shipmentMethodTransfer,
        string $itemGroupKey,
        ?string $requestedDeliveryDate = null,
    ): array {
        $addressTransfer = (new AddressBuilder())->build();
        $shipment = [
            RestShipmentsTransfer::ITEMS => [$itemGroupKey],
            RestShipmentsTransfer::SHIPPING_ADDRESS => $this->buildAddressAttributes($addressTransfer),
            RestShipmentsTransfer::ID_SHIPMENT_METHOD => $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
        ];

        if ($requestedDeliveryDate !== null) {
            $shipment[RestShipmentsTransfer::REQUESTED_DELIVERY_DATE] = $requestedDeliveryDate;
        }

        return [
            static::ATTRIBUTE_ID_CART => $idCart,
            static::ATTRIBUTE_BILLING_ADDRESS => $this->buildAddressAttributes($addressTransfer),
            static::ATTRIBUTE_CUSTOMER => $this->buildCustomerAttributes($customerTransfer),
            static::ATTRIBUTE_PAYMENTS => $this->buildPaymentAttributes(),
            static::ATTRIBUTE_SHIPMENTS => [$shipment],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildCheckoutAttributesReferencingAnAddress(
        string $idCart,
        CustomerTransfer $customerTransfer,
        ShipmentMethodTransfer $shipmentMethodTransfer,
        string $addressReferenceAttribute,
        string $addressReference,
    ): array {
        $attributes = $this->buildCheckoutAttributes($idCart, $customerTransfer, $shipmentMethodTransfer);
        $attributes[static::ATTRIBUTE_BILLING_ADDRESS][$addressReferenceAttribute] = $addressReference;
        $attributes[static::ATTRIBUTE_SHIPPING_ADDRESS][$addressReferenceAttribute] = $addressReference;

        return $attributes;
    }

    public function arrangeAddressOfCompanyBusinessUnit(CompanyUserTransfer $companyUserTransfer): CompanyUnitAddressTransfer
    {
        $companyUnitAddressTransfer = (new CompanyUnitAddressTransfer())->fromArray(
            $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddress([
                CompanyUnitAddressTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            ])->toArray(),
            true,
        );

        $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddressToCompanyBusinessUnitRelation(
            (new CompanyBusinessUnitTransfer())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnitOrFail())
                ->setAddressCollection((new CompanyUnitAddressCollectionTransfer())->addCompanyUnitAddress($companyUnitAddressTransfer)),
        );

        return $companyUnitAddressTransfer;
    }

    protected function getCompanyUnitAddressDataHelper(): CompanyUnitAddressDataHelper
    {
        /** @var \SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper $companyUnitAddressDataHelper */
        $companyUnitAddressDataHelper = $this->getModule('\\' . CompanyUnitAddressDataHelper::class);

        return $companyUnitAddressDataHelper;
    }

    /**
     * One service-point assignment per pair.
     *
     * @param array<int, array{string, list<string>}> $servicePointAssignments Pairs of service point uuid and item group keys.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function buildServicePointAttributes(array $servicePointAssignments): array
    {
        $servicePoints = [];

        foreach ($servicePointAssignments as [$servicePointUuid, $itemGroupKeys]) {
            $servicePoints[] = [
                RestServicePointTransfer::ID_SERVICE_POINT => $servicePointUuid,
                RestServicePointTransfer::ITEMS => $itemGroupKeys,
            ];
        }

        return [static::ATTRIBUTE_SERVICE_POINTS => $servicePoints];
    }

    /**
     * @return list<array<string, string>>
     */
    public function buildPaymentAttributes(): array
    {
        return [
            [
                RestPaymentTransfer::PAYMENT_METHOD_NAME => static::PAYMENT_METHOD_NAME,
                RestPaymentTransfer::PAYMENT_PROVIDER_NAME => static::PAYMENT_PROVIDER_NAME,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, string> $headers
     */
    public function postCheckoutData(array $attributes, array $headers = []): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_CHECKOUT_DATA,
            $this->encodeJsonApiBody(static::RESOURCE_CHECKOUT_DATA, $attributes),
            $headers,
        );
    }

    /**
     * The same request asking for one relationship to be compounded into the document.
     *
     * @param array<string, mixed> $attributes
     */
    public function postCheckoutDataWithInclude(array $attributes, string $relationshipName): Response
    {
        return $this->handleApiRequest(
            'POST',
            sprintf('%s?include=%s', static::URI_CHECKOUT_DATA, $relationshipName),
            $this->encodeJsonApiBody(static::RESOURCE_CHECKOUT_DATA, $attributes),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, string> $headers
     */
    public function postCheckout(array $attributes, array $headers = []): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_CHECKOUT,
            $this->encodeJsonApiBody(static::RESOURCE_CHECKOUT, $attributes),
            $headers,
        );
    }

    /**
     * The order placement asking for one relationship to be compounded into the document.
     *
     * @param array<string, mixed> $attributes
     */
    public function postCheckoutWithInclude(array $attributes, string $relationshipName): Response
    {
        return $this->handleApiRequest(
            'POST',
            sprintf('%s?include=%s', static::URI_CHECKOUT, $relationshipName),
            $this->encodeJsonApiBody(static::RESOURCE_CHECKOUT, $attributes),
        );
    }

    /**
     * @return array<string, string>
     */
    public function getAnonymousCustomerHeaders(): array
    {
        return [CartsRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID => static::ANONYMOUS_CUSTOMER_UNIQUE_ID];
    }

    /**
     * @param array<string, mixed> $productConfigurationInstanceAttributes
     */
    protected function arrangeCartWithConfiguredItem(array $productConfigurationInstanceAttributes): string
    {
        $sku = $this->arrangeConfigurableProduct();
        $cartUuid = $this->arrangeEmptyCart(static::CART_NAME_CONFIGURABLE);

        $this->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUOTE_ITEM_QUANTITY,
            RestCartItemsAttributesTransfer::PRODUCT_CONFIGURATION_INSTANCE => $productConfigurationInstanceAttributes,
        ]);

        return $cartUuid;
    }

    protected function arrangeEmptyCart(string $name): string
    {
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();

        $response = $this->handleApiRequest('POST', static::URI_CARTS, $this->encodeJsonApiBody(static::RESOURCE_CARTS, [
            RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
            RestCartsAttributesTransfer::CURRENCY => $storeTransfer->getDefaultCurrencyIsoCodeOrFail(),
            RestCartsAttributesTransfer::STORE => $storeTransfer->getNameOrFail(),
            RestCartsAttributesTransfer::NAME => $name,
        ]));

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return $this->readId($response);
    }

    /**
     * The response is the cart, with its items compounded into the document; the added item is found
     * there by its SKU.
     *
     * @param array<string, mixed> $attributes
     *
     * @return string The group key of the added item.
     */
    protected function postCartItem(string $cartUuid, array $attributes): string
    {
        $response = $this->handleApiRequest(
            'POST',
            sprintf('%s/%s/%s', static::URI_CARTS, $cartUuid, static::RESOURCE_CART_ITEMS),
            $this->encodeJsonApiBody(static::RESOURCE_CART_ITEMS, $attributes),
        );

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return $this->readItemGroupKey($response, $attributes[RestCartItemsAttributesTransfer::SKU]);
    }

    protected function readItemGroupKey(Response $response, string $sku): string
    {
        /** @var array{included?: list<array{type: string, attributes: array<string, mixed>}>} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        foreach ($document['included'] ?? [] as $includedResource) {
            if ($includedResource['type'] === static::RESOURCE_CART_ITEMS && $includedResource['attributes'][RestCartItemsAttributesTransfer::SKU] === $sku) {
                return (string)$includedResource['attributes'][RestCartItemsAttributesTransfer::GROUP_KEY];
            }
        }

        Assert::fail(sprintf('The cart does not include an item of SKU "%s": %s', $sku, (string)$response->getContent()));
    }

    protected function readId(Response $response): string
    {
        /** @var array{data: array{id: string}} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $document['data']['id'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildAddressAttributes(AddressTransfer $addressTransfer): array
    {
        return [
            RestAddressTransfer::SALUTATION => $addressTransfer->getSalutation(),
            RestAddressTransfer::FIRST_NAME => $addressTransfer->getFirstName(),
            RestAddressTransfer::LAST_NAME => $addressTransfer->getLastName(),
            RestAddressTransfer::ADDRESS1 => $addressTransfer->getAddress1(),
            RestAddressTransfer::ADDRESS2 => $addressTransfer->getAddress2(),
            RestAddressTransfer::ADDRESS3 => $addressTransfer->getAddress3(),
            RestAddressTransfer::ZIP_CODE => $addressTransfer->getZipCode(),
            RestAddressTransfer::CITY => $addressTransfer->getCity(),
            RestAddressTransfer::ISO2_CODE => $addressTransfer->getIso2Code(),
            RestAddressTransfer::COMPANY => $addressTransfer->getCompany(),
            RestAddressTransfer::PHONE => $addressTransfer->getPhone(),
            // The address email is spelled by the customer transfer; RestAddressTransfer has no
            // constant of its own for it.
            RestCustomerTransfer::EMAIL => $addressTransfer->getEmail(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildCustomerAttributes(CustomerTransfer $customerTransfer): array
    {
        return [
            RestCustomerTransfer::SALUTATION => $customerTransfer->getSalutation(),
            RestCustomerTransfer::FIRST_NAME => $customerTransfer->getFirstName(),
            RestCustomerTransfer::LAST_NAME => $customerTransfer->getLastName(),
            RestCustomerTransfer::EMAIL => $customerTransfer->getEmail(),
        ];
    }

    protected function getProductConfigurationDataHelper(): ProductConfigurationDataHelper
    {
        /** @var \SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper $productConfigurationDataHelper */
        $productConfigurationDataHelper = $this->getModule('\\' . ProductConfigurationDataHelper::class);

        return $productConfigurationDataHelper;
    }
}
