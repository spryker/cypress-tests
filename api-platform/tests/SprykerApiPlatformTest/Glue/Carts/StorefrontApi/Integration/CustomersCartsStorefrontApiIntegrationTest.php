<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\Scenario;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customers-carts resource — the customer-scoped listing of the same
 * carts `GET /carts` returns, guarded by the ownership voter on top of the customer role.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CustomersCartsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersCartsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use CartShapeAssertionsTrait;
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CUSTOMER_REFERENCE = 'DE--nobody';

    protected const string CART_NAME = 'Storefront API cart';

    protected const string CART_NAME_OTHER = 'Storefront API second cart';

    /**
     * @uses \Spryker\ApiPlatform\EventSubscriber\GlueApiExceptionSubscriber::ERROR_CODE_MISSING_ACCESS_TOKEN
     */
    protected const string RESPONSE_CODE_MISSING_ACCESS_TOKEN = '002';

    /**
     * @uses \Spryker\ApiPlatform\EventSubscriber\GlueApiExceptionSubscriber::ERROR_CODE_UNAUTHORIZED_REQUEST
     */
    protected const string RESPONSE_CODE_UNAUTHORIZED_REQUEST = '802';

    /**
     * @uses \Spryker\ApiPlatform\EventSubscriber\GlueApiExceptionSubscriber::ERROR_DETAIL_UNAUTHORIZED_REQUEST
     */
    protected const string EXCEPTION_MESSAGE_UNAUTHORIZED_REQUEST = 'Unauthorized request.';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers/{customerReference}/carts')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedCartsWhenGetCustomerCartsThenBothAreReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        [$firstCartUuid, $voucher] = $this->arrangeCartWithItemVoucherAndThreshold();
        $secondCartUuid = $this->tester->arrangeCart(static::CART_NAME_OTHER);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->customerCartsUri($customerTransfer->getCustomerReferenceOrFail()));

        // Assert - the arranged threshold is not answered here, which contract_coverage_baseline lists.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEqualsCanonicalizing(
            [$firstCartUuid, $secondCartUuid],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
        // The cart created last is the customer's default one.
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME,
            expectedIsDefault: false,
            memberPath: $this->cartMemberPath($response, $firstCartUuid),
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
            expectedMessages: null,
        );
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/carts', Response::HTTP_FORBIDDEN, code: self::RESPONSE_CODE_MISSING_ACCESS_TOKEN)]
    public function testGivenNoAccessTokenWhenGetCustomerCartsThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->handleApiRequest('GET', $this->customerCartsUri(static::UNKNOWN_CUSTOMER_REFERENCE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/carts', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCustomerCartsThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->customerCartsUri(static::UNKNOWN_CUSTOMER_REFERENCE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/carts', Response::HTTP_FORBIDDEN, code: self::RESPONSE_CODE_UNAUTHORIZED_REQUEST, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAnotherCustomersReferenceWhenGetCustomerCartsThenItRespondsForbidden(): void
    {
        // Arrange — the ownership voter decides before the provider runs, so the other customer
        // needs no cart of their own.
        $this->tester->arrangeAuthenticatedCustomer();
        $foreignCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->customerCartsUri($foreignCustomerTransfer->getCustomerReferenceOrFail()));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            static::RESPONSE_CODE_UNAUTHORIZED_REQUEST,
            static::EXCEPTION_MESSAGE_UNAUTHORIZED_REQUEST,
        );
        $this->assertArrayNotHasKey(static::JSON_API_KEY_DATA, $this->decodeJsonApi($response));
    }

    protected function customerCartsUri(string $customerReference): string
    {
        return sprintf('/customers/%s/carts', $customerReference);
    }
}
