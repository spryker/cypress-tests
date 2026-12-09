<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\ShipmentTypesRestApi\ShipmentTypesRestApiConfig;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the error surface of the shipment-types resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group ShipmentTypesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class ShipmentTypesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_SHIPMENT_TYPE_NOT_FOUND = 'A delivery type entity was not found.';

    protected const string UNKNOWN_SHIPMENT_TYPE_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_SHIPMENT_TYPES = '/shipment-types';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shipment-types/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetShipmentTypeThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SHIPMENT_TYPES . '/' . static::UNKNOWN_SHIPMENT_TYPE_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShipmentTypesRestApiConfig::RESPONSE_CODE_SHIPMENT_TYPE_ENTITY_NOT_FOUND,
            static::RESPONSE_DETAIL_SHIPMENT_TYPE_NOT_FOUND,
        );
    }
}
