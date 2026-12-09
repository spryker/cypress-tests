<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\RestAddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper;
use SprykerApiPlatformTest\Glue\Checkout\Helper\PickupCheckoutDataHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the checkout-data resource: one POST that reads back the addresses,
 * shipment methods and payment methods available for a cart.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutDataStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutDataStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('idCart', 'customer.salutation', 'customer.firstName', 'customer.lastName', 'customer.email', 'shipment.idShipmentMethod')]
    #[CoversApiRequestAttributes('billingAddress.salutation', 'billingAddress.firstName', 'billingAddress.lastName', 'billingAddress.address1', 'billingAddress.address2', 'billingAddress.address3', 'billingAddress.zipCode', 'billingAddress.city', 'billingAddress.iso2Code', 'billingAddress.company', 'billingAddress.phone', 'billingAddress.email')]
    #[CoversApiRequestAttributes('shippingAddress.salutation', 'shippingAddress.firstName', 'shippingAddress.lastName', 'shippingAddress.address1', 'shippingAddress.address2', 'shippingAddress.address3', 'shippingAddress.zipCode', 'shippingAddress.city', 'shippingAddress.iso2Code', 'shippingAddress.company', 'shippingAddress.phone', 'shippingAddress.email')]
    public function testGivenAPersistedCartWhenPostCheckoutDataThenTheCheckoutDataIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutData(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertArrayHasKey(
            static::JSON_API_KEY_ATTRIBUTES,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA],
        );
        // The one collection the request itself decides: the shipment method the payload selected
        // has to come back as the selected one. Without this the test passes on a response whose
        // every list is empty.
        $this->assertResponseAttributes($response, [
            'selectedShipmentMethods[0].name' => $shipmentMethodTransfer->getNameOrFail(),
            'selectedShipmentMethods[0].carrierName' => $shipmentMethodTransfer->getCarrierNameOrFail(),
        ]);
        // `addresses`, `paymentProviders` and `shipmentMethods` are the resource's flat catalogues
        // and this project answers them empty - the same data travels as relationships, which
        // CheckoutDataStorefrontApiRelationshipsIntegrationTest asserts by value. Presence is
        // therefore all the declared attributes can claim here.
        $this->assertResponseAttributesPresent($response, [
            'addresses',
            'paymentProviders',
            'shipmentMethods',
            'selectedPaymentMethods',
            'selectedShipmentMethods',
            'selectedShipmentTypes',
            'selectedServicePoints',
        ]);
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPickupCartPaidByInvoiceWhenPostCheckoutDataThenAllRequiredResponseAttributesAreReturned(): void
    {
        // Arrange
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
        $response = $this->tester->postCheckoutData(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer)
            + $this->tester->buildServicePointAttributes([[$servicePointTransfer->getUuidOrFail(), [$itemGroupKey]]]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'addresses' => [],
            'paymentProviders' => [],
            'shipmentMethods' => [],
            'selectedPaymentMethods[0].paymentMethodName' => CheckoutDataHelper::PAYMENT_METHOD_NAME,
            'selectedPaymentMethods[0].paymentProviderName' => CheckoutDataHelper::PAYMENT_PROVIDER_NAME,
            'selectedShipmentMethods[0].id' => $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            'selectedShipmentMethods[0].name' => $shipmentMethodTransfer->getNameOrFail(),
            'selectedShipmentMethods[0].carrierName' => $shipmentMethodTransfer->getCarrierNameOrFail(),
            'selectedServicePoints[0].idServicePoint' => $servicePointTransfer->getUuidOrFail(),
            'selectedServicePoints[0].items' => [$itemGroupKey],
        ]);
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('billingAddress.id', 'shippingAddress.id')]
    public function testGivenAStoredCustomerAddressWhenPostCheckoutDataReferencingItByIdThenTheCheckoutDataIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $customerAddressTransfer = $this->tester->haveCustomerAddress([AddressTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail()]);
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutData($this->tester->buildCheckoutAttributesReferencingAnAddress(
            $cartUuid,
            $customerTransfer,
            $shipmentMethodTransfer,
            RestAddressTransfer::ID,
            $customerAddressTransfer->getUuidOrFail(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'selectedShipmentMethods[0].name' => $shipmentMethodTransfer->getNameOrFail(),
        ]);
    }

    /**
     * Unlike `/checkout`, which refuses the same payload with 1102, the checkout data does not
     * validate the selected payment method.
     */
    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('payments[].paymentMethodName', 'payments[].paymentProviderName')]
    public function testGivenAnInactivePaymentMethodWhenPostCheckoutDataThenTheCheckoutDataIsStillReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangeInactiveInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutData(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
    }
}
