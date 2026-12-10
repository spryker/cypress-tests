<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\SalesOrderAmendmentTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\MerchantsRestApi\MerchantsRestApiConfig;
use Spryker\Glue\OrderAmendmentsRestApi\OrderAmendmentsRestApiConfig;
use Spryker\Glue\OrdersRestApi\OrdersRestApiConfig;
use Spryker\Glue\ShipmentsRestApi\ShipmentsRestApiConfig;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the orders resource — the
 * relationship resolvers (order-amendments, order-shipments, order-items, merchants) run for
 * real against the persisted orders.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrdersStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class OrdersStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::SHIPMENT_CARRIER_NAME
     */
    protected const string SHIPMENT_CARRIER_NAME = 'Storefront API carrier';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::SPLIT_SHIPMENT_COUNT
     */
    protected const int SPLIT_SHIPMENT_COUNT = 2;

    protected const string ATTRIBUTE_CREATED_AT = 'createdAt';

    protected const string ATTRIBUTE_METHOD_NAME = 'methodName';

    protected const string ATTRIBUTE_CARRIER_NAME = 'carrierName';

    protected const string ATTRIBUTE_ITEM_UUIDS = 'itemUuids';

    protected const int ITEM_UUIDS_PER_SHIPMENT = 1;

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    #[CoversApiIncludes('order-amendments')]
    public function testGivenAnOrderWithAnAmendmentWhenGetWithIncludeThenTheAmendmentIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $salesOrderAmendmentTransfer = $this->tester->haveSalesOrderAmendment([
            SalesOrderAmendmentTransfer::ORIGINAL_ORDER_REFERENCE => $saveOrderTransfer->getOrderReference(),
            SalesOrderAmendmentTransfer::AMENDED_ORDER_REFERENCE => $saveOrderTransfer->getOrderReference(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders/' . $saveOrderTransfer->getOrderReference()
                . '?include=' . OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS, [$salesOrderAmendmentTransfer->getUuidOrFail()]);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS][static::JSON_API_KEY_DATA];
        $this->assertCount(1, $linkage);
        $this->assertSame($salesOrderAmendmentTransfer->getUuid(), $linkage[0][static::JSON_API_KEY_ID]);
        $this->assertSame(OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $included = $payload[static::JSON_API_KEY_INCLUDED];
        $this->assertCount(1, $included);
        $this->assertSame($salesOrderAmendmentTransfer->getUuid(), $included[0][static::JSON_API_KEY_ID]);
        $this->assertArrayHasKey(static::ATTRIBUTE_CREATED_AT, $included[0][static::JSON_API_KEY_ATTRIBUTES]);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    public function testGivenAnOrderWithoutSplitShipmentsWhenGetWithShipmentsIncludeThenTheRelationshipIsEmpty(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders/' . $saveOrderTransfer->getOrderReference()
                . '?include=' . ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $payload = $this->decodeJsonApi($response);
        $this->assertSame(
            [],
            $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS][static::JSON_API_KEY_DATA] ?? [],
        );
        $this->assertArrayNotHasKey(static::JSON_API_KEY_INCLUDED, $payload);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    #[CoversApiIncludes('order-shipments')]
    public function testGivenASplitShipmentOrderWhenGetWithShipmentsIncludeThenEachShipmentIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        [$saveOrderTransfer, $expectedMethodNames, $shipmentIds] = $this->tester->arrangePersistedSplitShipmentOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders/' . $saveOrderTransfer->getOrderReference()
                . '?include=' . ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS, $shipmentIds);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::SPLIT_SHIPMENT_COUNT, $linkage);

        $included = $payload[static::JSON_API_KEY_INCLUDED];
        $this->assertCount(static::SPLIT_SHIPMENT_COUNT, $included);

        sort($expectedMethodNames);

        $actualMethodNames = [];
        foreach ($included as $index => $includedResource) {
            $this->assertSame(ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS, $includedResource[static::JSON_API_KEY_TYPE]);
            $this->assertSame($linkage[$index][static::JSON_API_KEY_ID], $includedResource[static::JSON_API_KEY_ID]);
            $this->assertStringEndsWith(
                '/' . ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS . '/' . $includedResource[static::JSON_API_KEY_ID],
                $includedResource[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
            );

            $attributes = $includedResource[static::JSON_API_KEY_ATTRIBUTES];
            $this->assertCount(static::ITEM_UUIDS_PER_SHIPMENT, $attributes[static::ATTRIBUTE_ITEM_UUIDS]);
            $this->assertSame(static::SHIPMENT_CARRIER_NAME, $attributes[static::ATTRIBUTE_CARRIER_NAME]);

            $actualMethodNames[] = $attributes[static::ATTRIBUTE_METHOD_NAME];
        }
        sort($actualMethodNames);

        $this->assertSame($expectedMethodNames, $actualMethodNames);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    #[CoversApiIncludes('order-items')]
    public function testGivenAPersistedOrderWhenGetWithOrderItemsIncludeThenItsItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders/' . $saveOrderTransfer->getOrderReference()
                . '?include=' . OrdersRestApiConfig::RESOURCE_ORDER_ITEMS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship(
            $response,
            OrdersRestApiConfig::RESOURCE_ORDER_ITEMS,
            [$this->tester->arrangeFirstOrderItem($saveOrderTransfer)->getUuidOrFail()],
        );
    }

    #[CoversApiOperation('GET', '/orders')]
    #[CoversApiIncludes('order-amendments')]
    public function testGivenAnOrderWithAnAmendmentWhenGetTheCollectionWithIncludeThenTheAmendmentIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $salesOrderAmendmentTransfer = $this->tester->haveSalesOrderAmendment([
            SalesOrderAmendmentTransfer::ORIGINAL_ORDER_REFERENCE => $saveOrderTransfer->getOrderReference(),
            SalesOrderAmendmentTransfer::AMENDED_ORDER_REFERENCE => $saveOrderTransfer->getOrderReference(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders?include=' . OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS, [$salesOrderAmendmentTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/orders')]
    #[CoversApiIncludes('order-shipments')]
    public function testGivenASplitShipmentOrderWhenGetTheCollectionWithShipmentsIncludeThenEachShipmentIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        [, , $shipmentIds] = $this->tester->arrangePersistedSplitShipmentOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders?include=' . ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS, $shipmentIds);
    }

    #[CoversApiOperation('GET', '/orders')]
    public function testGivenASplitShipmentOrderWithAnUnshippedItemWhenGetTheCollectionWithShipmentsIncludeThenOnlyTheShipmentsAreIncluded(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        [$saveOrderTransfer, , $shipmentIds] = $this->tester->arrangePersistedSplitShipmentOrder($customerTransfer);
        $this->tester->detachOrderItemFromItsShipment($this->tester->arrangeFirstOrderItem($saveOrderTransfer));
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders?include=' . ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, ShipmentsRestApiConfig::RESOURCE_ORDER_SHIPMENTS, array_slice($shipmentIds, 1));
    }

    #[CoversApiOperation('GET', '/orders')]
    public function testGivenTwoOrdersWhenGetCollectionWithOrderItemsIncludeThenEachOrderIsLinkedToItsOwnItem(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $firstSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $secondSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders?include=' . OrdersRestApiConfig::RESOURCE_ORDER_ITEMS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $linkedIdsByOrderReference = $this->getLinkedIdsByResourceId($this->decodeJsonApi($response), OrdersRestApiConfig::RESOURCE_ORDER_ITEMS);
        $this->assertSame(
            [$this->tester->arrangeFirstOrderItem($firstSaveOrderTransfer)->getUuidOrFail()],
            $linkedIdsByOrderReference[$firstSaveOrderTransfer->getOrderReferenceOrFail()],
        );
        $this->assertSame(
            [$this->tester->arrangeFirstOrderItem($secondSaveOrderTransfer)->getUuidOrFail()],
            $linkedIdsByOrderReference[$secondSaveOrderTransfer->getOrderReferenceOrFail()],
        );
        $this->assertCount(2, $this->findIncludedResources($response, OrdersRestApiConfig::RESOURCE_ORDER_ITEMS));
    }

    #[CoversApiOperation('GET', '/orders')]
    public function testGivenTwoOrdersAndOneAmendedWhenGetCollectionWithAmendmentsIncludeThenOnlyTheAmendedOrderIsLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $amendedSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $otherSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $salesOrderAmendmentTransfer = $this->tester->haveSalesOrderAmendment([
            SalesOrderAmendmentTransfer::ORIGINAL_ORDER_REFERENCE => $amendedSaveOrderTransfer->getOrderReference(),
            SalesOrderAmendmentTransfer::AMENDED_ORDER_REFERENCE => $amendedSaveOrderTransfer->getOrderReference(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders?include=' . OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $linkedIdsByOrderReference = $this->getLinkedIdsByResourceId($this->decodeJsonApi($response), OrderAmendmentsRestApiConfig::RESOURCE_ORDER_AMENDMENTS);
        $this->assertSame([$salesOrderAmendmentTransfer->getUuidOrFail()], $linkedIdsByOrderReference[$amendedSaveOrderTransfer->getOrderReferenceOrFail()]);
        $this->assertSame([], $linkedIdsByOrderReference[$otherSaveOrderTransfer->getOrderReferenceOrFail()]);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    public function testGivenAnOrderSoldByAMerchantWhenGetWithMerchantsIncludeThenTheMerchantIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchant();
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer, [
            ItemTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/orders/' . $saveOrderTransfer->getOrderReference() . '?include=' . MerchantsRestApiConfig::RESOURCE_MERCHANTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $linkedIdsByOrderReference = $this->getLinkedIdsByResourceId($this->decodeJsonApi($response), MerchantsRestApiConfig::RESOURCE_MERCHANTS);
        $this->assertSame([$merchantTransfer->getMerchantReferenceOrFail()], $linkedIdsByOrderReference[$saveOrderTransfer->getOrderReferenceOrFail()]);
        $this->assertSame(
            [$merchantTransfer->getMerchantReferenceOrFail()],
            array_column($this->findIncludedResources($response, MerchantsRestApiConfig::RESOURCE_MERCHANTS), static::JSON_API_KEY_ID),
        );
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, array<string>>
     */
    protected function getLinkedIdsByResourceId(array $payload, string $relationshipName): array
    {
        $resources = $payload[static::JSON_API_KEY_DATA];
        $resources = isset($resources[static::JSON_API_KEY_ID]) ? [$resources] : $resources;
        $linkedIdsByResourceId = [];

        foreach ($resources as $resource) {
            $linkage = $resource[static::JSON_API_KEY_RELATIONSHIPS][$relationshipName][static::JSON_API_KEY_DATA] ?? [];
            $linkedIdsByResourceId[$resource[static::JSON_API_KEY_ID]] = array_column($linkage, static::JSON_API_KEY_ID);
        }

        return $linkedIdsByResourceId;
    }
}
