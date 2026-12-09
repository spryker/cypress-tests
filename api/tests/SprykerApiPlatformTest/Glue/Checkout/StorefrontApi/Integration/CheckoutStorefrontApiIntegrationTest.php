<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\RestAddressTransfer;
use Orm\Zed\Sales\Persistence\SpySalesOrder;
use Orm\Zed\Sales\Persistence\SpySalesOrderAddress;
use Orm\Zed\Sales\Persistence\SpySalesOrderItem;
use Orm\Zed\Sales\Persistence\SpySalesOrderItemQuery;
use Orm\Zed\Sales\Persistence\SpySalesOrderQuery;
use Orm\Zed\SalesServicePoint\Persistence\SpySalesOrderItemServicePointQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\PlaceOrderPermissionPlugin;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper;
use SprykerApiPlatformTest\Glue\Checkout\Helper\PickupCheckoutDataHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the checkout resource: one POST that turns a persisted cart into a
 * sales order.
 *
 * The order is placed through the in-process Zed leg, so everything the placement itself is made of
 * — the pre-condition, pre-save, save and post-save plugin stacks, and the state machine the items
 * land in — runs for real and is asserted against the database. So do the Glue-side plugin stacks
 * of the processor: the request validators, the request expanders and the response mappers.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected const string ATTRIBUTE_BILLING_ADDRESS = 'billingAddress';

    protected const string ATTRIBUTE_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string REQUESTED_DELIVERY_DATE = '2030-01-31';

    /**
     * @uses \Spryker\Zed\Oms\OmsConfig::getInitialStatus()
     */
    protected const string OMS_INITIAL_STATE_NAME = 'new';

    protected const string OMS_PROCESS_NAME = 'DummyPayment01';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('payments[].paymentMethodName', 'payments[].paymentProviderName')]
    #[CoversApiRequestAttributes('idCart', 'customer.salutation', 'customer.firstName', 'customer.lastName', 'customer.email')]
    #[CoversApiRequestAttributes('billingAddress.salutation', 'billingAddress.firstName', 'billingAddress.lastName', 'billingAddress.address1', 'billingAddress.address2', 'billingAddress.address3', 'billingAddress.zipCode', 'billingAddress.city', 'billingAddress.iso2Code', 'billingAddress.company', 'billingAddress.phone', 'billingAddress.email')]
    #[CoversApiRequestAttributes('shippingAddress.salutation', 'shippingAddress.firstName', 'shippingAddress.lastName', 'shippingAddress.address1', 'shippingAddress.address2', 'shippingAddress.address3', 'shippingAddress.zipCode', 'shippingAddress.city', 'shippingAddress.iso2Code', 'shippingAddress.company', 'shippingAddress.phone', 'shippingAddress.email')]
    public function testGivenACheckoutReadyCartWhenPostCheckoutThenTheOrderIsPlaced(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();
        $checkoutAttributes = $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer);

        // Act
        $response = $this->tester->postCheckout($checkoutAttributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $orderReference = (string)$attributes[static::ATTRIBUTE_ORDER_REFERENCE];
        $this->assertNotSame('', $orderReference);

        $salesOrderItemEntity = $this->findFirstOrderItem($orderReference);
        $this->assertNotNull($salesOrderItemEntity, sprintf('No order was persisted under reference "%s".', $orderReference));
        $this->assertSame(
            static::OMS_PROCESS_NAME,
            $salesOrderItemEntity->getProcess()->getName(),
            'The order item was not attached to the state machine its payment method maps to.',
        );
        // The first transition out of `new` carries no event and is taken by the OMS condition
        // check, which runs on its own schedule rather than as part of placing the order.
        $this->assertSame(
            static::OMS_INITIAL_STATE_NAME,
            $salesOrderItemEntity->getState()->getName(),
        );
        $this->assertResponseAttributes($response, [
            'orderReference' => $orderReference,
        ]);
        $this->assertOrderAddressMatches($checkoutAttributes[static::ATTRIBUTE_BILLING_ADDRESS], $this->findOrder($orderReference)->getBillingAddress());
        $this->assertOrderAddressMatches($checkoutAttributes[static::ATTRIBUTE_SHIPPING_ADDRESS], $salesOrderItemEntity->getSpySalesShipment()->getSpySalesOrderAddress());
    }

    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequestAttributes('billingAddress.id', 'shippingAddress.id')]
    public function testGivenAStoredCustomerAddressWhenPostCheckoutReferencingItByIdThenTheOrderIsBilledAndShippedToIt(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $customerAddressTransfer = $this->tester->haveCustomerAddress([AddressTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail()]);
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckout($this->tester->buildCheckoutAttributesReferencingAnAddress(
            $cartUuid,
            $customerTransfer,
            $shipmentMethodTransfer,
            RestAddressTransfer::ID,
            $customerAddressTransfer->getUuidOrFail(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $orderReference = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];
        $this->assertSame($customerAddressTransfer->getAddress1OrFail(), $this->findOrder($orderReference)->getBillingAddress()->getAddress1());
        $this->assertSame(
            $customerAddressTransfer->getAddress1OrFail(),
            $this->findFirstOrderItem($orderReference)->getSpySalesShipment()->getSpySalesOrderAddress()->getAddress1(),
        );
    }

    /**
     * The company user may place the order: an application with quote approval asks a company user
     * without `PlaceOrderPermissionPlugin` to request approval instead.
     */
    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequestAttributes('billingAddress.idCompanyBusinessUnitAddress', 'shippingAddress.idCompanyBusinessUnitAddress')]
    public function testGivenAnAddressOfTheCompanyBusinessUnitWhenPostCheckoutReferencingItThenTheOrderIsBilledAndShippedToIt(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUserWithPermissions([PlaceOrderPermissionPlugin::class]);
        $companyUnitAddressTransfer = $this->tester->arrangeAddressOfCompanyBusinessUnit($companyUserTransfer);
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckout($this->tester->buildCheckoutAttributesReferencingAnAddress(
            $cartUuid,
            $companyUserTransfer->getCustomerOrFail(),
            $shipmentMethodTransfer,
            RestAddressTransfer::ID_COMPANY_BUSINESS_UNIT_ADDRESS,
            $companyUnitAddressTransfer->getUuidOrFail(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $orderReference = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];
        $this->assertSame($companyUnitAddressTransfer->getAddress1OrFail(), $this->findOrder($orderReference)->getBillingAddress()->getAddress1());
        $this->assertSame(
            $companyUnitAddressTransfer->getAddress1OrFail(),
            $this->findFirstOrderItem($orderReference)->getSpySalesShipment()->getSpySalesOrderAddress()->getAddress1(),
        );
    }

    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequestAttributes('shipments[].requestedDeliveryDate')]
    public function testGivenARequestedDeliveryDateWhenPostCheckoutWithItemLevelShipmentsThenTheOrderShipmentCarriesIt(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();

        // Act
        $response = $this->tester->postCheckout($this->tester->buildSplitShipmentCheckoutAttributes(
            $cartUuid,
            $customerTransfer,
            $shipmentMethodTransfer,
            $itemGroupKey,
            static::REQUESTED_DELIVERY_DATE,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $orderReference = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];
        $this->assertSame(
            static::REQUESTED_DELIVERY_DATE,
            $this->findFirstOrderItem($orderReference)->getSpySalesShipment()->getRequestedDeliveryDate(),
        );
    }

    /**
     * `shipment` is optional: a cart can be placed with one shipment per item group alone.
     */
    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequestAttributes('shipments[].idShipmentMethod', 'shipments[].items', 'shipments[].shippingAddress')]
    public function testGivenACheckoutReadyCartWhenPostCheckoutWithItemLevelShipmentsOnlyThenTheOrderIsPlaced(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();

        // Act
        $response = $this->tester->postCheckout(
            $this->tester->buildSplitShipmentCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer, $itemGroupKey),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $orderReference = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];
        $salesOrderItemEntity = $this->findFirstOrderItem($orderReference);
        $this->assertNotNull($salesOrderItemEntity, sprintf('No order was persisted under reference "%s".', $orderReference));
        $this->assertNotNull($salesOrderItemEntity->getSpySalesShipment(), 'The order item carries no shipment.');
        $this->assertSame($shipmentMethodTransfer->getNameOrFail(), $salesOrderItemEntity->getSpySalesShipment()->getName());
    }

    /**
     * A pickup shipment method needs a service point, and the Glue pickup expander then ships the
     * item to that service point's address.
     */
    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiRequestAttributes('servicePoints[].idServicePoint', 'servicePoints[].items', 'shipment.idShipmentMethod')]
    public function testGivenAPickupShipmentMethodAndAPublishedServicePointWhenPostCheckoutThenTheOrderItemIsAssignedToTheServicePoint(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        [
            PickupCheckoutDataHelper::KEY_SHIPMENT_METHOD => $shipmentMethodTransfer,
            PickupCheckoutDataHelper::KEY_SERVICE_POINT => $servicePointTransfer,
            PickupCheckoutDataHelper::KEY_PRODUCT_OFFER => $productOfferTransfer,
        ] = $this->tester->arrangePickupAtServicePoint();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCartWithProductOffer($productOfferTransfer);

        // Act
        $response = $this->tester->postCheckout(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer)
            + $this->tester->buildServicePointAttributes([[$servicePointTransfer->getUuidOrFail(), [$itemGroupKey]]]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $orderReference = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];
        $salesOrderItemEntity = $this->findFirstOrderItem($orderReference);
        $this->assertNotNull($salesOrderItemEntity, sprintf('No order was persisted under reference "%s".', $orderReference));

        $salesOrderItemServicePointEntity = SpySalesOrderItemServicePointQuery::create()
            ->findOneByFkSalesOrderItem($salesOrderItemEntity->getIdSalesOrderItem());
        $this->assertNotNull($salesOrderItemServicePointEntity, 'The order item carries no service point.');
        $this->assertSame($servicePointTransfer->getKeyOrFail(), $salesOrderItemServicePointEntity->getKey());
        $this->assertSame(
            $servicePointTransfer->getAddressOrFail()->getAddress1OrFail(),
            $salesOrderItemEntity->getSpySalesShipment()->getSpySalesOrderAddress()->getAddress1(),
        );
    }

    /**
     * @param array<string, mixed> $sentAddress
     */
    protected function assertOrderAddressMatches(array $sentAddress, SpySalesOrderAddress $salesOrderAddressEntity): void
    {
        $this->assertSame($sentAddress[RestAddressTransfer::ADDRESS1], $salesOrderAddressEntity->getAddress1());
        $this->assertSame($sentAddress[RestAddressTransfer::ADDRESS3], $salesOrderAddressEntity->getAddress3());
        $this->assertSame($sentAddress[RestAddressTransfer::ZIP_CODE], $salesOrderAddressEntity->getZipCode());
        $this->assertSame($sentAddress[RestAddressTransfer::COMPANY], $salesOrderAddressEntity->getCompany());
        $this->assertSame($sentAddress[RestAddressTransfer::PHONE], $salesOrderAddressEntity->getPhone());
    }

    protected function findOrder(string $orderReference): SpySalesOrder
    {
        $salesOrderEntity = SpySalesOrderQuery::create()->findOneByOrderReference($orderReference);
        $this->assertNotNull($salesOrderEntity, sprintf('No order was persisted under reference "%s".', $orderReference));

        return $salesOrderEntity;
    }

    protected function findFirstOrderItem(string $orderReference): ?SpySalesOrderItem
    {
        return SpySalesOrderItemQuery::create()
            ->useOrderQuery()
                ->filterByOrderReference($orderReference)
            ->endUse()
            ->findOne();
    }
}
