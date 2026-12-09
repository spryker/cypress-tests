<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\RestAddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use Spryker\Glue\ServicePointsRestApi\ServicePointsRestApiConfig;
use Spryker\Glue\ShipmentsRestApi\ShipmentsRestApiConfig;
use Spryker\Glue\ShipmentTypesRestApi\ShipmentTypesRestApiConfig;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper;
use SprykerApiPlatformTest\Glue\Checkout\Helper\PickupCheckoutDataHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the checkout-data resource. None of
 * shipments, shipment-methods and payment-methods has operations of its own; all three are
 * reachable only as compound-document members of the checkout data read for a cart.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutDataStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutDataStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper::AVAILABLE_PAYMENT_METHOD_NAME
     */
    protected const string AVAILABLE_PAYMENT_METHOD_NAME = 'Storefront API invoice';

    /**
     * @uses \SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper::AVAILABLE_PAYMENT_PROVIDER_KEY
     */
    protected const string AVAILABLE_PAYMENT_PROVIDER_KEY = 'storefront-api-payment-provider';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_CARRIER_NAME = 'carrierName';

    protected const string ATTRIBUTE_ITEMS = 'items';

    protected const string ATTRIBUTE_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string ADDRESS_KEY_ID = 'id';

    protected const string ADDRESS_KEY_ADDRESS1 = 'address1';

    protected const string ADDRESS_KEY_ISO2_CODE = 'iso2Code';

    protected const string ADDRESS_KEY_COUNTRY = 'country';

    protected const string SAVED_ADDRESS_ISO2_CODE = 'DE';

    protected const string ATTRIBUTE_SELECTED_SHIPMENT_METHOD = 'selectedShipmentMethod';

    protected const string SELECTED_SHIPMENT_METHOD_KEY_ID = 'id';

    protected const string SELECTED_SHIPMENT_METHOD_KEY_NAME = 'name';

    protected const string ATTRIBUTE_PAYMENT_METHOD_NAME = 'paymentMethodName';

    protected const string ATTRIBUTE_PAYMENT_PROVIDER_NAME = 'paymentProviderName';

    protected const int SHIPMENT_GROUP_COUNT = 1;

    protected const int SHIPMENT_METHOD_COUNT = 1;

    protected const int PAYMENT_METHOD_COUNT = 1;

    protected const int CART_ITEM_COUNT = 1;

    protected const string ATTRIBUTE_KEY = 'key';

    protected const string ATTRIBUTE_ID_CART = 'idCart';

    protected const string ATTRIBUTE_REQUESTED_DELIVERY_DATE = 'requestedDeliveryDate';

    protected const string REQUESTED_DELIVERY_DATE = '2030-01-31';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout-data')]
    public function testGivenACheckoutReadyCartWhenPostCheckoutDataWithShipmentsIncludeThenTheShipmentGroupIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
            ShipmentsRestApiConfig::RESOURCE_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][ShipmentsRestApiConfig::RESOURCE_SHIPMENTS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::SHIPMENT_GROUP_COUNT, $linkage);
        $this->assertSame(ShipmentsRestApiConfig::RESOURCE_SHIPMENTS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $includedResource = $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS);
        $this->assertSame($linkage[0][static::JSON_API_KEY_ID], $includedResource[static::JSON_API_KEY_ID]);

        $attributes = $includedResource[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertCount(static::CART_ITEM_COUNT, $attributes[static::ATTRIBUTE_ITEMS]);
        $this->assertSame(
            $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            $attributes[static::ATTRIBUTE_SELECTED_SHIPMENT_METHOD][static::SELECTED_SHIPMENT_METHOD_KEY_ID],
        );
        $this->assertSame(
            $shipmentMethodTransfer->getNameOrFail(),
            $attributes[static::ATTRIBUTE_SELECTED_SHIPMENT_METHOD][static::SELECTED_SHIPMENT_METHOD_KEY_NAME],
        );

        $this->assertStringEndsWith(
            '/' . ShipmentsRestApiConfig::RESOURCE_SHIPMENTS . '/' . $includedResource[static::JSON_API_KEY_ID],
            $includedResource[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    public function testGivenASavedShippingAddressWhenPostCheckoutDataWithShipmentsIncludeThenTheShipmentCarriesTheAddressCountry(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();
        $addressTransfer = $this->tester->haveCustomerAddress([
            AddressTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            AddressTransfer::ISO2_CODE => static::SAVED_ADDRESS_ISO2_CODE,
        ]);
        $countryTransfer = $this->tester->getLocator()->country()->facade()
            ->getCountryByIso2Code(static::SAVED_ADDRESS_ISO2_CODE);
        $attributes = $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer);
        $attributes[static::ATTRIBUTE_SHIPPING_ADDRESS][static::ADDRESS_KEY_ID] = $addressTransfer->getUuidOrFail();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude($attributes, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $shippingAddress = $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS)[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SHIPPING_ADDRESS];
        $this->assertSame($addressTransfer->getAddress1(), $shippingAddress[static::ADDRESS_KEY_ADDRESS1]);
        $this->assertSame(static::SAVED_ADDRESS_ISO2_CODE, $shippingAddress[static::ADDRESS_KEY_ISO2_CODE]);
        $this->assertSame($countryTransfer->getNameOrFail(), $shippingAddress[static::ADDRESS_KEY_COUNTRY]);
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    public function testGivenACheckoutReadyCartWhenPostCheckoutDataWithShipmentMethodsIncludeThenTheAvailableMethodIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
            ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::SHIPMENT_METHOD_COUNT, $linkage);
        $this->assertSame(
            (string)$shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            $linkage[0][static::JSON_API_KEY_ID],
        );
        $this->assertSame(ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $includedResource = $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS);

        $attributes = $includedResource[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($shipmentMethodTransfer->getNameOrFail(), $attributes[static::ATTRIBUTE_NAME]);
        $this->assertSame($shipmentMethodTransfer->getCarrierNameOrFail(), $attributes[static::ATTRIBUTE_CARRIER_NAME]);

        $this->assertStringEndsWith(
            '/' . ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS . '/' . $includedResource[static::JSON_API_KEY_ID],
            $includedResource[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    public function testGivenAnAvailablePaymentMethodWhenPostCheckoutDataWithPaymentMethodsIncludeThenTheMethodIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $paymentMethodTransfer = $this->tester->arrangeAvailablePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
            PaymentsRestApiConfig::RESOURCE_PAYMENT_METHODS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][PaymentsRestApiConfig::RESOURCE_PAYMENT_METHODS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::PAYMENT_METHOD_COUNT, $linkage);
        $this->assertSame(
            (string)$paymentMethodTransfer->getIdPaymentMethodOrFail(),
            $linkage[0][static::JSON_API_KEY_ID],
        );
        $this->assertSame(PaymentsRestApiConfig::RESOURCE_PAYMENT_METHODS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $includedResource = $this->findIncludedResource($response, PaymentsRestApiConfig::RESOURCE_PAYMENT_METHODS);

        $attributes = $includedResource[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(static::AVAILABLE_PAYMENT_METHOD_NAME, $attributes[static::ATTRIBUTE_PAYMENT_METHOD_NAME]);
        $this->assertSame(static::AVAILABLE_PAYMENT_PROVIDER_KEY, $attributes[static::ATTRIBUTE_PAYMENT_PROVIDER_NAME]);

        $this->assertStringEndsWith(
            '/' . PaymentsRestApiConfig::RESOURCE_PAYMENT_METHODS . '/' . $includedResource[static::JSON_API_KEY_ID],
            $includedResource[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    /**
     * `shipment` is optional: the checkout data reads a cart shipped per item group alone.
     */
    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('shipments[].idShipmentMethod', 'shipments[].items', 'shipments[].shippingAddress')]
    #[CoversApiIncludes('shipments')]
    public function testGivenItemLevelShipmentsOnlyWhenPostCheckoutDataWithShipmentsIncludeThenTheShipmentGroupCarriesTheRequestedMethod(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildSplitShipmentCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer, $itemGroupKey),
            ShipmentsRestApiConfig::RESOURCE_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $includedShipment = $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS);
        $this->assertIncludedRelationship($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS, [$includedShipment[static::JSON_API_KEY_ID]]);

        $attributes = $includedShipment[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame([$itemGroupKey], $attributes[static::ATTRIBUTE_ITEMS]);
        $this->assertSame(
            $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            $attributes[static::ATTRIBUTE_SELECTED_SHIPMENT_METHOD][static::SELECTED_SHIPMENT_METHOD_KEY_ID],
        );
    }

    /**
     * The Glue validators accept a published service point when no pickup shipment method is
     * selected, so the request carries the cart and the assignment alone.
     */
    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('servicePoints[].idServicePoint', 'servicePoints[].items')]
    #[CoversApiIncludes('service-points')]
    public function testGivenAPublishedServicePointAssignedToACartItemWhenPostCheckoutDataWithServicePointsIncludeThenItIsSelectedAndRenderedAsIncluded(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();
        $servicePointTransfer = $this->tester->arrangePublishedServicePointWithAddress();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            [static::ATTRIBUTE_ID_CART => $cartUuid]
            + $this->tester->buildServicePointAttributes([[$servicePointTransfer->getUuidOrFail(), [$itemGroupKey]]]),
            ServicePointsRestApiConfig::RESOURCE_SERVICE_POINTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'selectedServicePoints[0].idServicePoint' => $servicePointTransfer->getUuidOrFail(),
            'selectedServicePoints[0].items[0]' => $itemGroupKey,
        ]);

        $this->assertIncludedRelationship($response, ServicePointsRestApiConfig::RESOURCE_SERVICE_POINTS, [$servicePointTransfer->getUuidOrFail()]);
        $this->assertIncludedResourceAttributes($response, ServicePointsRestApiConfig::RESOURCE_SERVICE_POINTS, [
            static::ATTRIBUTE_NAME => $servicePointTransfer->getNameOrFail(),
            static::ATTRIBUTE_KEY => $servicePointTransfer->getKeyOrFail(),
        ]);
    }

    /**
     * The selected shipment type is read through the relationships, not the deprecated
     * `selectedShipmentTypes` attribute: the included selected method links to its shipment type,
     * which is included alongside it.
     */
    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiIncludes('shipment-types')]
    public function testGivenAPickupCartWhenPostCheckoutDataWithShipmentMethodsAndShipmentTypesIncludeThenTheSelectedMethodLinksToItsShipmentType(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        [
            PickupCheckoutDataHelper::KEY_SHIPMENT_TYPE => $shipmentTypeTransfer,
            PickupCheckoutDataHelper::KEY_SHIPMENT_METHOD => $shipmentMethodTransfer,
            PickupCheckoutDataHelper::KEY_SERVICE_POINT => $servicePointTransfer,
            PickupCheckoutDataHelper::KEY_PRODUCT_OFFER => $productOfferTransfer,
        ] = $this->tester->arrangePickupAtServicePoint();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCartWithProductOffer($productOfferTransfer);

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer)
            + $this->tester->buildServicePointAttributes([[$servicePointTransfer->getUuidOrFail(), [$itemGroupKey]]]),
            sprintf('%s,%s', ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS, ShipmentTypesRestApiConfig::RESOURCE_SHIPMENT_TYPES),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, ShipmentTypesRestApiConfig::RESOURCE_SHIPMENT_TYPES, [$shipmentTypeTransfer->getUuidOrFail()]);
        $this->assertSame(
            [[static::JSON_API_KEY_TYPE => ShipmentTypesRestApiConfig::RESOURCE_SHIPMENT_TYPES, static::JSON_API_KEY_ID => $shipmentTypeTransfer->getUuidOrFail()]],
            $this->findIncludedResourceById(
                $response,
                ShipmentsRestApiConfig::RESOURCE_SHIPMENT_METHODS,
                (string)$shipmentMethodTransfer->getIdShipmentMethodOrFail(),
            )[static::JSON_API_KEY_RELATIONSHIPS][ShipmentTypesRestApiConfig::RESOURCE_SHIPMENT_TYPES][static::JSON_API_KEY_DATA],
        );

        $includedShipmentTypeAttributes = $this->findIncludedResourceById(
            $response,
            ShipmentTypesRestApiConfig::RESOURCE_SHIPMENT_TYPES,
            $shipmentTypeTransfer->getUuidOrFail(),
        )[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($shipmentTypeTransfer->getNameOrFail(), $includedShipmentTypeAttributes[static::ATTRIBUTE_NAME]);
        $this->assertSame($shipmentTypeTransfer->getKeyOrFail(), $includedShipmentTypeAttributes[static::ATTRIBUTE_KEY]);
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('billingAddress.idCompanyBusinessUnitAddress', 'shippingAddress.idCompanyBusinessUnitAddress')]
    public function testGivenAnAddressOfTheCompanyBusinessUnitWhenPostCheckoutDataReferencingItThenTheShipmentGroupShipsToIt(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyUnitAddressTransfer = $this->tester->arrangeAddressOfCompanyBusinessUnit($companyUserTransfer);
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildCheckoutAttributesReferencingAnAddress(
                $cartUuid,
                $companyUserTransfer->getCustomerOrFail(),
                $shipmentMethodTransfer,
                RestAddressTransfer::ID_COMPANY_BUSINESS_UNIT_ADDRESS,
                $companyUnitAddressTransfer->getUuidOrFail(),
            ),
            ShipmentsRestApiConfig::RESOURCE_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $shippingAddress = $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS)[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SHIPPING_ADDRESS];
        $this->assertSame($companyUnitAddressTransfer->getAddress1OrFail(), $shippingAddress[RestAddressTransfer::ADDRESS1]);
        $this->assertSame($companyUnitAddressTransfer->getUuidOrFail(), $shippingAddress[RestAddressTransfer::ID_COMPANY_BUSINESS_UNIT_ADDRESS]);
    }

    #[CoversApiOperation('POST', '/checkout-data')]
    #[CoversApiRequestAttributes('shipments[].requestedDeliveryDate')]
    public function testGivenARequestedDeliveryDateWhenPostCheckoutDataWithShipmentsIncludeThenTheShipmentGroupCarriesIt(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();

        // Act
        $response = $this->tester->postCheckoutDataWithInclude(
            $this->tester->buildSplitShipmentCheckoutAttributes(
                $cartUuid,
                $customerTransfer,
                $shipmentMethodTransfer,
                $itemGroupKey,
                static::REQUESTED_DELIVERY_DATE,
            ),
            ShipmentsRestApiConfig::RESOURCE_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            static::REQUESTED_DELIVERY_DATE,
            $this->findIncludedResource($response, ShipmentsRestApiConfig::RESOURCE_SHIPMENTS)[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_REQUESTED_DELIVERY_DATE],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function findIncludedResource(Response $response, string $resourceType): array
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_INCLUDED] ?? [] as $includedResource) {
            if ($includedResource[static::JSON_API_KEY_TYPE] === $resourceType) {
                return $includedResource;
            }
        }

        $this->fail(sprintf('No included "%s" resource in: %s', $resourceType, (string)$response->getContent()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function findIncludedResourceById(Response $response, string $resourceType, string $id): array
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_INCLUDED] ?? [] as $includedResource) {
            if ($includedResource[static::JSON_API_KEY_TYPE] === $resourceType && $includedResource[static::JSON_API_KEY_ID] === $id) {
                return $includedResource;
            }
        }

        $this->fail(sprintf('No included "%s" resource "%s" in: %s', $resourceType, $id, (string)$response->getContent()));
    }
}
