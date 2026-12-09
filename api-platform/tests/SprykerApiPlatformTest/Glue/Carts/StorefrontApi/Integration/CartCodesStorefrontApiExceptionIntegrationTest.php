<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CartCodesRestApi\CartCodesRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the cart-codes resource: the firewall denials on the authenticated
 * operations, the missing anonymous-customer header on the guest ones, and the cart- and
 * code-level failures both halves share.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartCodesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CartCodesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string UNKNOWN_CODE = 'code-that-was-never-issued';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY
     */
    protected const string RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY = '109';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY
     */
    protected const string EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY = 'Anonymous customer unique id is empty.';

    /**
     * @var array<string, string>
     */
    protected const array HEADERS_WITHOUT_ANONYMOUS_CUSTOMER = [];

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCartCodeThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postCartCode(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCartCodeThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCartCode(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartWhenPostCartCodeThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCartCode(static::UNKNOWN_CART_UUID, $this->tester->haveValidPercentageVoucherCodeForCurrentStore());

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownCodeWhenPostCartCodeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartCode($cartUuid, static::UNKNOWN_CODE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANT_BE_ADDED,
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteCartCodeThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteCartCode(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteCartCodeThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCartCode(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartWhenDeleteCartCodeThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->deleteCartCode(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/cart-codes', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPostGuestCartCodeThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postGuestCartCode(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            static::HEADERS_WITHOUT_ANONYMOUS_CUSTOMER,
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/cart-codes', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGuestCartWhenPostGuestCartCodeThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->postGuestCartCode(
            static::UNKNOWN_CART_UUID,
            $this->tester->haveValidPercentageVoucherCodeForCurrentStore(),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/cart-codes', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownCodeWhenPostGuestCartCodeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartCode($cartUuid, static::UNKNOWN_CODE, $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANT_BE_ADDED,
        );
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/cart-codes/{code}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenDeleteGuestCartCodeThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->deleteGuestCartCode(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            static::HEADERS_WITHOUT_ANONYMOUS_CUSTOMER,
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/cart-codes/{code}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGuestCartWhenDeleteGuestCartCodeThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->deleteGuestCartCode(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED)]
    public function testGivenALockedCartWhenDeleteCartCodeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postCartCode($cartUuid, $code)->getStatusCode());
        $this->tester->lockCart($cartUuid);

        // Act
        $response = $this->tester->deleteCartCode($cartUuid, $code);

        // Assert
        $this->assertCartCodeCannotBeRemoved($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/cart-codes/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED)]
    public function testGivenALockedGuestCartWhenDeleteGuestCartCodeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $headers = $this->tester->getAnonymousCustomerHeaders();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postGuestCartCode($cartUuid, $code, $headers)->getStatusCode());
        $this->tester->lockCart($cartUuid);

        // Act
        $response = $this->tester->deleteGuestCartCode($cartUuid, $code, $headers);

        // Assert
        $this->assertCartCodeCannotBeRemoved($response);
    }

    protected function assertCartNotFound(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    protected function assertCartCodeCannotBeRemoved(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANNOT_BE_REMOVED,
        );
    }

    protected function assertBadRequestForEmptyAnonymousCustomerUniqueId(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
            static::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
        );
    }
}
