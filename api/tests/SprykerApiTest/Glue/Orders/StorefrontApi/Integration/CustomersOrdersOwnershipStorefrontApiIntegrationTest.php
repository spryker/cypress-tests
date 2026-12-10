<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use ApiPlatform\State\ProviderInterface;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Security\AccessDeniedErrorResponseBuilder;
use Spryker\Glue\OrdersRestApi\Api\Storefront\Provider\CustomersOrdersStorefrontProvider;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group CustomersOrdersOwnershipStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersOrdersOwnershipStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers/{customerReference}/orders', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnotherCustomersReferenceWhenGetTheCustomersOrderCollectionThenTheOwnershipVoterRespondsForbidden(): void
    {
        // Arrange
        $foreignCustomerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());
        $this->replaceProviderWithOneThatServesAnyCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/customers/' . $foreignCustomerTransfer->getCustomerReferenceOrFail() . '/orders',
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            AccessDeniedErrorResponseBuilder::ERROR_CODE_UNAUTHORIZED_REQUEST,
            AccessDeniedErrorResponseBuilder::ERROR_DETAIL_UNAUTHORIZED_REQUEST,
        );
    }

    protected function replaceProviderWithOneThatServesAnyCustomer(): void
    {
        $provider = $this->createStub(ProviderInterface::class);
        $provider->method('provide')->willReturn([]);

        $this->setService(CustomersOrdersStorefrontProvider::class, $provider);

        // The shared kernel refuses a replacement once another test has built the real provider,
        // which would let the real provider's own ownership check answer instead of the voter.
        $this->assertSame($provider, $this->getService(CustomersOrdersStorefrontProvider::class));
    }
}
