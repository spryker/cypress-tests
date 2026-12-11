<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\OrdersRestApi\OrdersRestApiConfig;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the order-items resource error surface: firewall denials and the
 * declared 404 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrderItemsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class OrderItemsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_ORDER_ITEM_UUID = '00000000-0000-0000-0000-000000000000';

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/orders/{orderReference}/order-items/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetOrderItemThenItRespondsNotFound(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            '/orders/%s/order-items/%s',
            $saveOrderTransfer->getOrderReference(),
            static::UNKNOWN_ORDER_ITEM_UUID,
        ));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            OrdersRestApiConfig::RESPONSE_CODE_CANT_FIND_ORDER,
            OrdersRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ORDER,
        );
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}/order-items/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetOrderItemThenItRespondsForbidden(): void
    {
        // Arrange
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($this->tester->haveCustomer());
        $itemTransfer = $this->tester->arrangeFirstOrderItem($saveOrderTransfer);
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            '/orders/%s/order-items/%s',
            $saveOrderTransfer->getOrderReference(),
            $itemTransfer->getUuid(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}/order-items/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetOrderItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($this->tester->haveCustomer());
        $itemTransfer = $this->tester->arrangeFirstOrderItem($saveOrderTransfer);
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any order item is looked up.
        $response = $this->tester->handleApiRequest('GET', sprintf(
            '/orders/%s/order-items/%s',
            $saveOrderTransfer->getOrderReference(),
            $itemTransfer->getUuid(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
