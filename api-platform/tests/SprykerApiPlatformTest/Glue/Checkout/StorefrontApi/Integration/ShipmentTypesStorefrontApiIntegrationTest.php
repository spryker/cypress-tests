<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\Helper\PickupCheckoutDataHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the shipment-types resource: the public, unsecured listing of the
 * shipment types available in the current store.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group ShipmentTypesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ShipmentTypesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_SHIPMENT_TYPES = '/shipment-types';

    protected const string ATTRIBUTE_KEY = 'key';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string RELATIONSHIP_SERVICE_TYPES = 'service-types';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shipment-types')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedShipmentTypeWhenGetShipmentTypesThenItIsListed(): void
    {
        // Arrange
        $shipmentTypeTransfer = $this->tester->arrangePublishedShipmentType();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SHIPMENT_TYPES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $shipmentTypeTransfer->getKeyOrFail(),
            $this->findListedShipmentType($response, $shipmentTypeTransfer->getUuidOrFail())[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_KEY],
        );

        // The catalogue carries the shipment types the installer seeded as well, so the member the
        // fixture created is addressed by its index rather than assumed to be first.
        $memberSelector = sprintf('[%d].', $this->indexOfListedShipmentType($response, $shipmentTypeTransfer->getUuidOrFail()));
        $this->assertResponseAttributes($response, [
            $memberSelector . static::ATTRIBUTE_KEY => $shipmentTypeTransfer->getKeyOrFail(),
            $memberSelector . static::ATTRIBUTE_NAME => $shipmentTypeTransfer->getNameOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/shipment-types/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedShipmentTypeWhenGetShipmentTypeThenItIsReturned(): void
    {
        // Arrange
        $shipmentTypeTransfer = $this->tester->arrangePublishedShipmentType();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SHIPMENT_TYPES . '/' . $shipmentTypeTransfer->getUuidOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $shipmentTypeTransfer->getNameOrFail(),
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_KEY => $shipmentTypeTransfer->getKeyOrFail(),
            static::ATTRIBUTE_NAME => $shipmentTypeTransfer->getNameOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/shipment-types/{uuid}')]
    #[CoversApiIncludes('service-types')]
    public function testGivenAShipmentTypeServedByAServiceTypeWhenGetShipmentTypeWithServiceTypesIncludeThenTheServiceTypeIsIncluded(): void
    {
        // Arrange
        [
            PickupCheckoutDataHelper::KEY_SHIPMENT_TYPE => $shipmentTypeTransfer,
            PickupCheckoutDataHelper::KEY_SERVICE_TYPE => $serviceTypeTransfer,
        ] = $this->tester->arrangePublishedShipmentTypeServedByAServiceType();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf('%s/%s?include=%s', static::URI_SHIPMENT_TYPES, $shipmentTypeTransfer->getUuidOrFail(), static::RELATIONSHIP_SERVICE_TYPES),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_SERVICE_TYPES, [$serviceTypeTransfer->getUuidOrFail()]);
        $this->assertIncludedResourceAttributes($response, static::RELATIONSHIP_SERVICE_TYPES, [
            static::ATTRIBUTE_KEY => $serviceTypeTransfer->getKeyOrFail(),
            static::ATTRIBUTE_NAME => $serviceTypeTransfer->getNameOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/shipment-types')]
    #[CoversApiIncludes('service-types')]
    public function testGivenAShipmentTypeServedByAServiceTypeWhenGetShipmentTypesWithServiceTypesIncludeThenTheServiceTypeIsIncluded(): void
    {
        // Arrange
        [
            PickupCheckoutDataHelper::KEY_SERVICE_TYPE => $serviceTypeTransfer,
        ] = $this->tester->arrangePublishedShipmentTypeServedByAServiceType();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf('%s?include=%s', static::URI_SHIPMENT_TYPES, static::RELATIONSHIP_SERVICE_TYPES),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_SERVICE_TYPES, [$serviceTypeTransfer->getUuidOrFail()]);
    }

    protected function indexOfListedShipmentType(Response $response, string $uuid): int
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $index => $listedShipmentType) {
            if ($listedShipmentType[static::JSON_API_KEY_ID] === $uuid) {
                return (int)$index;
            }
        }

        $this->fail(sprintf('Shipment type "%s" is not listed in: %s', $uuid, (string)$response->getContent()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function findListedShipmentType(Response $response, string $uuid): array
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $listedShipmentType) {
            if ($listedShipmentType[static::JSON_API_KEY_ID] === $uuid) {
                return $listedShipmentType;
            }
        }

        $this->fail(sprintf('Shipment type "%s" is not listed in: %s', $uuid, (string)$response->getContent()));
    }
}
