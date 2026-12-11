<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\Helper;

use Codeception\Module;
use Generated\Shared\DataBuilder\AddressBuilder;
use Generated\Shared\DataBuilder\QuoteBuilder;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\ProductImageTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\ReturnCreateRequestTransfer;
use Generated\Shared\Transfer\ReturnItemTransfer;
use Generated\Shared\Transfer\ReturnTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Payment\Persistence\SpySalesPayment;
use Orm\Zed\Payment\Persistence\SpySalesPaymentMethodTypeQuery;
use Orm\Zed\Product\Persistence\SpyProductAttributeKeyQuery;
use Orm\Zed\ProductBundle\Persistence\SpySalesOrderItemBundle;
use Orm\Zed\Sales\Persistence\SpySalesDiscount;
use Orm\Zed\Sales\Persistence\SpySalesExpense;
use Orm\Zed\Sales\Persistence\SpySalesOrderItemQuery;
use Orm\Zed\Sales\Persistence\SpySalesShipment;
use Spryker\Zed\Merchant\Dependency\MerchantEvents;
use SprykerTest\Shared\Sales\Helper\SalesDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\Oms\Helper\OmsHelper;
use SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;

/**
 * Persists an order for a given customer through the real Sales facade, with the OMS test state
 * machine configured — the shared Arrange step of every order suite.
 */
class OrderDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    /**
     * @uses \Spryker\Zed\SalesReturn\SalesReturnConfig::RETURNABLE_STATE_NAMES
     */
    protected const string RETURNABLE_ITEM_STATE_NAME = 'shipped';

    protected const string RETURN_STORE_NAME = 'DE';

    protected const string RETURN_REASON = 'Damaged on arrival';

    public const string SHIPMENT_CARRIER_NAME = 'Storefront API carrier';

    public const int SPLIT_SHIPMENT_COUNT = 2;

    protected const string STATE_MACHINE_PROCESS_NAME = 'Test01';

    protected const string SHIPMENT_METHOD_NAME_PREFIX = 'Storefront API split shipment ';

    /**
     * @uses \Spryker\Shared\Price\PriceConfig::PRICE_MODE_GROSS
     */
    protected const string PRICE_MODE_GROSS = 'GROSS_MODE';

    public const float ITEM_TAX_RATE = 19.5;

    public const int ITEM_REFUNDABLE_AMOUNT = 79900;

    public const int ITEM_CANCELED_AMOUNT = 0;

    public const int ITEM_TAX_AMOUNT_AFTER_CANCELLATION = 12757;

    public const int ITEM_EXPENSE_PRICE_AGGREGATION = 0;

    public const int ITEM_PRODUCT_OPTION_PRICE_AGGREGATION = 0;

    public const string ITEM_SUPER_ATTRIBUTE_KEY = 'storefront_api_color';

    public const string ITEM_SUPER_ATTRIBUTE_VALUE = 'Graphite';

    public const string ITEM_IMAGE_URL_SMALL = 'https://images.spryker.local/storefront-api-item-small.jpg';

    public const string ITEM_IMAGE_URL_LARGE = 'https://images.spryker.local/storefront-api-item-large.jpg';

    public const string COLLECTION_MERCHANT_REFERENCE = 'MER-STOREFRONT-API';

    public const string COLLECTION_EXPENSE_NAME = 'Storefront API shipping';

    public const string COLLECTION_EXPENSE_TYPE = 'SHIPMENT_EXPENSE_TYPE';

    public const int COLLECTION_EXPENSE_PRICE = 490;

    public const string COLLECTION_PAYMENT_PROVIDER = 'StorefrontApiProvider';

    public const string COLLECTION_PAYMENT_METHOD = 'storefrontApiInvoice';

    public const int COLLECTION_PAYMENT_AMOUNT = 1000;

    public const string COLLECTION_DISCOUNT_NAME = 'Storefront API discount';

    public const int COLLECTION_DISCOUNT_AMOUNT = 100;

    public const string COLLECTION_BUNDLE_SKU = 'storefront-api-bundle';

    public const string COLLECTION_BUNDLE_NAME = 'Storefront API bundle';

    public const int COLLECTION_BUNDLE_PRICE = 2000;

    /**
     * The order resource answers every address column, and the address builder fills only some of
     * them - so the arranged order carries a complete one rather than reporting half the address
     * as absent.
     *
     * @return array<string, mixed>
     */
    protected function buildCompleteAddress(): array
    {
        return [
            AddressTransfer::SALUTATION => 'Mr',
            AddressTransfer::FIRST_NAME => 'Thomas',
            AddressTransfer::MIDDLE_NAME => 'Ewald',
            AddressTransfer::LAST_NAME => 'Bell',
            AddressTransfer::ADDRESS1 => 'Julie-Wolfthorn-Strasse',
            AddressTransfer::ADDRESS2 => '1',
            AddressTransfer::ADDRESS3 => 'c/o Reception',
            AddressTransfer::COMPANY => 'Spryker Systems GmbH',
            AddressTransfer::CITY => 'Berlin',
            AddressTransfer::ZIP_CODE => '10115',
            AddressTransfer::PO_BOX => 'PO-4711',
            AddressTransfer::ISO2_CODE => 'DE',
            AddressTransfer::PHONE => '+49 30 1234567',
            AddressTransfer::CELL_PHONE => '+49 170 1234567',
            AddressTransfer::EMAIL => 'thomas.bell@spryker.local',
            AddressTransfer::DESCRIPTION => 'Head office',
            AddressTransfer::COMMENT => 'Leave at the front desk.',
        ];
    }

    /**
     * @param array<string, mixed> $itemOverride
     */
    public function arrangePersistedOrder(CustomerTransfer $customerTransfer, array $itemOverride = []): SaveOrderTransfer
    {
        $this->getOmsHelper()->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);
        $this->arrangeSuperAttributeKey();

        $override = [
            QuoteTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReference(),
            // The builder leaves it empty, and the orders resource answers it on every read.
            QuoteTransfer::PRICE_MODE => static::PRICE_MODE_GROSS,
            QuoteTransfer::BILLING_ADDRESS => $this->buildCompleteAddress(),
            QuoteTransfer::SHIPPING_ADDRESS => $this->buildCompleteAddress(),
        ] + $itemOverride + $this->buildCompleteOrderItem();

        $quoteTransfer = (new QuoteBuilder($override))
            ->withStore($override)
            ->withItem($override)
            ->withCustomer($override)
            ->withTotals()
            ->withShippingAddress()
            ->withBillingAddress()
            ->withCurrency()
            ->build();

        $saveOrderTransfer = $this->getSalesDataHelper()->haveOrderFromQuote($quoteTransfer, static::STATE_MACHINE_PROCESS_NAME);
        $this->arrangeOrderItemMetadata($quoteTransfer, $saveOrderTransfer);

        return $saveOrderTransfer;
    }

    public function arrangePersistedOrderWithEveryCollection(CustomerTransfer $customerTransfer): SaveOrderTransfer
    {
        $saveOrderTransfer = $this->arrangePersistedOrder($customerTransfer);
        $idSalesOrder = $saveOrderTransfer->getIdSalesOrderOrFail();
        $itemTransfer = $this->arrangeFirstOrderItem($saveOrderTransfer);

        $this->arrangeSalesShipmentForOrderItem($saveOrderTransfer, $itemTransfer);

        $salesOrderItemBundleEntity = (new SpySalesOrderItemBundle())
            ->setSku(static::COLLECTION_BUNDLE_SKU)
            ->setName(static::COLLECTION_BUNDLE_NAME)
            ->setGrossPrice(static::COLLECTION_BUNDLE_PRICE)
            ->setPrice(static::COLLECTION_BUNDLE_PRICE);
        $salesOrderItemBundleEntity->save();

        SpySalesOrderItemQuery::create()
            ->filterByIdSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
            ->findOne()
            ->setMerchantReference(static::COLLECTION_MERCHANT_REFERENCE)
            ->setFkSalesOrderItemBundle($salesOrderItemBundleEntity->getIdSalesOrderItemBundle())
            ->save();

        (new SpySalesExpense())
            ->setFkSalesOrder($idSalesOrder)
            ->setName(static::COLLECTION_EXPENSE_NAME)
            ->setType(static::COLLECTION_EXPENSE_TYPE)
            ->setGrossPrice(static::COLLECTION_EXPENSE_PRICE)
            ->setPrice(static::COLLECTION_EXPENSE_PRICE)
            ->save();

        $salesPaymentMethodTypeEntity = SpySalesPaymentMethodTypeQuery::create()
            ->filterByPaymentProvider(static::COLLECTION_PAYMENT_PROVIDER)
            ->filterByPaymentMethod(static::COLLECTION_PAYMENT_METHOD)
            ->findOneOrCreate();
        $salesPaymentMethodTypeEntity->save();

        (new SpySalesPayment())
            ->setFkSalesOrder($idSalesOrder)
            ->setFkSalesPaymentMethodType($salesPaymentMethodTypeEntity->getIdSalesPaymentMethodType())
            ->setAmount(static::COLLECTION_PAYMENT_AMOUNT)
            ->save();

        $this->arrangeSalesDiscountForOrderItem($saveOrderTransfer, $itemTransfer);

        return $saveOrderTransfer;
    }

    public function arrangeSalesDiscountForOrderItem(SaveOrderTransfer $saveOrderTransfer, ItemTransfer $itemTransfer): void
    {
        (new SpySalesDiscount())
            ->setFkSalesOrder($saveOrderTransfer->getIdSalesOrderOrFail())
            ->setFkSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
            ->setName(static::COLLECTION_DISCOUNT_NAME)
            ->setDisplayName(static::COLLECTION_DISCOUNT_NAME)
            ->setAmount(static::COLLECTION_DISCOUNT_AMOUNT)
            ->save();
    }

    /**
     * `SalesFacade::saveSalesOrder()` - the seam the sales data helper persists through - does not run
     * the order-items post-save plugins, so the metadata row the project writes in checkout through
     * {@see \Spryker\Zed\SalesProductConnector\Communication\Plugin\Sales\ItemMetadataOrderItemsPostSavePlugin}
     * is written here by the same facade call instead.
     */
    protected function arrangeOrderItemMetadata(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void
    {
        $this->getLocator()->salesProductConnector()->facade()->saveOrderItemMetadata($quoteTransfer, $saveOrderTransfer);
    }

    /**
     * `SalesDataHelper::createQuoteTransfer()` hands the same override array to the item builder, and
     * the builder fills only the columns the calculator needs - so the arranged item carries the tax,
     * refund and aggregation columns the order-items resource answers as well.
     *
     * @return array<string, mixed>
     */
    protected function buildCompleteOrderItem(): array
    {
        return [
            ItemTransfer::TAX_RATE => static::ITEM_TAX_RATE,
            ItemTransfer::TAX_RATE_AVERAGE_AGGREGATION => static::ITEM_TAX_RATE,
            ItemTransfer::REFUNDABLE_AMOUNT => static::ITEM_REFUNDABLE_AMOUNT,
            ItemTransfer::CANCELED_AMOUNT => static::ITEM_CANCELED_AMOUNT,
            ItemTransfer::TAX_AMOUNT_AFTER_CANCELLATION => static::ITEM_TAX_AMOUNT_AFTER_CANCELLATION,
            ItemTransfer::SUM_EXPENSE_PRICE_AGGREGATION => static::ITEM_EXPENSE_PRICE_AGGREGATION,
            ItemTransfer::SUM_PRODUCT_OPTION_PRICE_AGGREGATION => static::ITEM_PRODUCT_OPTION_PRICE_AGGREGATION,
            ItemTransfer::CONCRETE_ATTRIBUTES => [static::ITEM_SUPER_ATTRIBUTE_KEY => static::ITEM_SUPER_ATTRIBUTE_VALUE],
            ItemTransfer::IMAGES => [
                [
                    ProductImageTransfer::EXTERNAL_URL_SMALL => static::ITEM_IMAGE_URL_SMALL,
                    ProductImageTransfer::EXTERNAL_URL_LARGE => static::ITEM_IMAGE_URL_LARGE,
                ],
            ],
        ];
    }

    /**
     * The item metadata saver keeps a concrete attribute only when a product attribute key of that
     * name is marked super, so the arranged order carries the super attributes the order-items
     * resource answers.
     */
    protected function arrangeSuperAttributeKey(): void
    {
        $productAttributeKeyEntity = SpyProductAttributeKeyQuery::create()
            ->filterByKey(static::ITEM_SUPER_ATTRIBUTE_KEY)
            ->findOneOrCreate();
        $productAttributeKeyEntity->setIsSuper(true);
        $productAttributeKeyEntity->save();
    }

    /**
     * An order whose items sit in two distinct sales shipments. The orders resource exposes the
     * order-shipments relationship only for such an order — a single-shipment order carries its
     * address at the top level instead and resolves the relationship to an empty set.
     *
     * @return array{0: \Generated\Shared\Transfer\SaveOrderTransfer, 1: array<string>, 2: array<string>} The order, its shipment method names and its shipment ids.
     */
    public function arrangePersistedSplitShipmentOrder(CustomerTransfer $customerTransfer): array
    {
        $this->getOmsHelper()->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);

        $quoteTransfer = (new QuoteBuilder())
            ->withStore()
            ->withItem()
            ->withItem()
            ->withCustomer([CustomerTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReferenceOrFail()])
            ->withTotals()
            ->withShippingAddress()
            ->withBillingAddress()
            ->withCurrency()
            ->build()
            ->setCustomerReference($customerTransfer->getCustomerReferenceOrFail());

        $saveOrderTransfer = $this->getSalesDataHelper()->haveOrderFromQuote($quoteTransfer, static::STATE_MACHINE_PROCESS_NAME);

        $shipmentMethodNames = [];
        $shipmentIds = [];
        foreach ($saveOrderTransfer->getOrderItems() as $index => $itemTransfer) {
            $shipmentMethodName = static::SHIPMENT_METHOD_NAME_PREFIX . $index;
            $salesShipmentEntity = $this->arrangePersistedSalesShipment(
                $saveOrderTransfer->getIdSalesOrderOrFail(),
                $shipmentMethodName,
            );

            SpySalesOrderItemQuery::create()
                ->filterByIdSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
                ->findOne()
                ->setFkSalesShipment($salesShipmentEntity->getIdSalesShipment())
                ->save();

            $shipmentMethodNames[] = $shipmentMethodName;
            $shipmentIds[] = (string)$salesShipmentEntity->getIdSalesShipment();
        }

        return [$saveOrderTransfer, $shipmentMethodNames, $shipmentIds];
    }

    /**
     * `SalesFacade::saveSalesOrder()` persists no shipment, so an order item that has to answer the
     * shipment it travels on gets one linked here.
     */
    public function arrangeSalesShipmentForOrderItem(SaveOrderTransfer $saveOrderTransfer, ItemTransfer $itemTransfer): SpySalesShipment
    {
        $salesShipmentEntity = $this->arrangePersistedSalesShipment(
            $saveOrderTransfer->getIdSalesOrderOrFail(),
            static::SHIPMENT_METHOD_NAME_PREFIX . '0',
        );

        SpySalesOrderItemQuery::create()
            ->filterByIdSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
            ->findOne()
            ->setFkSalesShipment($salesShipmentEntity->getIdSalesShipment())
            ->save();

        return $salesShipmentEntity;
    }

    public function detachOrderItemFromItsShipment(ItemTransfer $itemTransfer): void
    {
        SpySalesOrderItemQuery::create()
            ->filterByIdSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
            ->findOne()
            ->setFkSalesShipment(null)
            ->save();
    }

    /**
     * The sales shipment denormalizes the method and carrier names into its own columns, and the
     * Shipment mapper reads the relationship's `methodName`/`carrierName` straight back out of them.
     */
    public function arrangePersistedSalesShipment(int $idSalesOrder, string $shipmentMethodName): SpySalesShipment
    {
        $addressTransfer = $this->getLocator()->sales()->facade()->createOrderAddress(
            (new AddressBuilder())->build(),
        );

        $salesShipmentEntity = (new SpySalesShipment())
            ->setFkSalesOrder($idSalesOrder)
            ->setFkSalesOrderAddress($addressTransfer->getIdSalesOrderAddressOrFail())
            ->setName($shipmentMethodName)
            ->setCarrierName(static::SHIPMENT_CARRIER_NAME);
        $salesShipmentEntity->save();

        return $salesShipmentEntity;
    }

    protected function getOmsHelper(): OmsHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsHelper $omsHelper */
        $omsHelper = $this->getModule('\\' . OmsHelper::class);

        return $omsHelper;
    }

    protected function getSalesDataHelper(): SalesDataHelper
    {
        /** @var \SprykerTest\Shared\Sales\Helper\SalesDataHelper $salesDataHelper */
        $salesDataHelper = $this->getModule('\\' . SalesDataHelper::class);

        return $salesDataHelper;
    }

    /**
     * The uuid is written back onto the item transfer by the Propel uuid behavior during
     * `SalesOrderSaver::saveOrderItems()`, so the persisted order carries it without a re-read.
     */
    public function arrangeFirstOrderItem(SaveOrderTransfer $saveOrderTransfer): ItemTransfer
    {
        return $saveOrderTransfer->getOrderItems()->offsetGet(0);
    }

    /**
     * An order item in a state the returns resource accepts: the item-state expander marks an item
     * returnable only from a state {@see \Spryker\Zed\SalesReturn\SalesReturnConfig::RETURNABLE_STATE_NAMES}
     * lists.
     */
    public function arrangeReturnableOrderItem(CustomerTransfer $customerTransfer): ItemTransfer
    {
        $this->getOmsTriggerLockHelper()->useDatabaseBackedOmsTriggerLock();

        $saveOrderTransfer = $this->arrangePersistedOrder($customerTransfer);
        $itemTransfer = $this->arrangeFirstOrderItem($saveOrderTransfer);

        $this->getOmsHelper()->setItemState($itemTransfer->getIdSalesOrderItemOrFail(), static::RETURNABLE_ITEM_STATE_NAME);

        return $itemTransfer;
    }

    /**
     * A return persisted through the SalesReturn client - the same client and in-process Zed leg the
     * resource processor drives, so nothing on the arrange path is skipped or doubled.
     */
    public function arrangePersistedReturn(CustomerTransfer $customerTransfer): ReturnTransfer
    {
        return $this->createReturn($customerTransfer, $this->arrangeReturnableOrderItem($customerTransfer));
    }

    protected function createReturn(CustomerTransfer $customerTransfer, ItemTransfer $itemTransfer): ReturnTransfer
    {
        $returnResponseTransfer = $this->getLocator()->salesReturn()->client()->createReturn(
            (new ReturnCreateRequestTransfer())
                ->setStore(static::RETURN_STORE_NAME)
                ->setCustomer((new CustomerTransfer())->setCustomerReference($customerTransfer->getCustomerReferenceOrFail()))
                ->addReturnItem(
                    (new ReturnItemTransfer())
                        ->setReason(static::RETURN_REASON)
                        ->setOrderItem($itemTransfer),
                ),
        );

        return $returnResponseTransfer->getReturnOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReturnRequestAttributes(ItemTransfer $itemTransfer): array
    {
        return [
            'store' => static::RETURN_STORE_NAME,
            'returnItems' => [
                [
                    'salesOrderItemUuid' => $itemTransfer->getUuidOrFail(),
                    'reason' => static::RETURN_REASON,
                ],
            ],
        ];
    }

    public function arrangePublishedMerchant(): MerchantTransfer
    {
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
        ]);

        $this->getPublishHelper()->publishEntities(MerchantEvents::MERCHANT_PUBLISH, [$merchantTransfer->getIdMerchantOrFail()]);

        return $merchantTransfer;
    }

    public function arrangePersistedMerchantReturn(CustomerTransfer $customerTransfer, MerchantTransfer $merchantTransfer): ReturnTransfer
    {
        $itemTransfer = $this->arrangeReturnableOrderItem($customerTransfer);

        SpySalesOrderItemQuery::create()
            ->filterByIdSalesOrderItem($itemTransfer->getIdSalesOrderItemOrFail())
            ->findOne()
            ->setMerchantReference($merchantTransfer->getMerchantReferenceOrFail())
            ->save();
        $itemTransfer->setMerchantReference($merchantTransfer->getMerchantReferenceOrFail());

        return $this->createReturn($customerTransfer, $itemTransfer);
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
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
}
