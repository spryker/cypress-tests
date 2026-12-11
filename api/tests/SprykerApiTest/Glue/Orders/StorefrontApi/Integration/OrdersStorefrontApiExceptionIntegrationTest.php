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
 * Full-layer integration for the orders resource error surface: firewall denials and the declared
 * 404 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrdersStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class OrdersStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_ORDER_REFERENCE = 'unknown-order-reference';

    protected const string FOREIGN_CUSTOMER_REFERENCE = 'foreign-customer-reference';

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/orders/{orderReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownOrderReferenceWhenGetOrderThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders/' . static::UNKNOWN_ORDER_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            OrdersRestApiConfig::RESPONSE_CODE_CANT_FIND_ORDER,
            OrdersRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ORDER,
        );
    }

    #[CoversApiOperation('GET', '/orders', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetOrderCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetOrderThenItRespondsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders/' . $saveOrderTransfer->getOrderReference());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/orders', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAForeignCustomerReferenceWhenGetTheCustomersOrderCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        $foreignCustomerTransfer = $this->tester->haveCustomer();
        $this->tester->arrangePersistedOrder($foreignCustomerTransfer);
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/customers/' . $foreignCustomerTransfer->getCustomerReferenceOrFail() . '/orders',
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/orders', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetOrderCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetOrderThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any order is looked up.
        $response = $this->tester->handleApiRequest('GET', '/orders/' . static::UNKNOWN_ORDER_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/orders', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetTheCustomersOrderCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/customers/' . static::FOREIGN_CUSTOMER_REFERENCE . '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/orders', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetTheCustomersOrderCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/customers/' . static::FOREIGN_CUSTOMER_REFERENCE . '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }
}
