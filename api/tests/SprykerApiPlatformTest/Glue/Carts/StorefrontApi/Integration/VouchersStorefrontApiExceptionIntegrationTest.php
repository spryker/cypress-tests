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
 * The error surface of the vouchers resource: the firewall denials on the authenticated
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
 * @group VouchersStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class VouchersStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string UNKNOWN_CODE = 'code-that-was-never-issued';

    protected const string ATTRIBUTE_DISCOUNTS = 'discounts';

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

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCartVoucherThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postCartVoucher(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCartVoucherThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCartVoucher(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartWhenPostCartVoucherThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCartVoucher(static::UNKNOWN_CART_UUID, $this->tester->haveValidPercentageVoucherCodeForCurrentStore());

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED)]
    public function testGivenAnUnknownCodeWhenPostCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartVoucher($cartUuid, static::UNKNOWN_CODE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANT_BE_ADDED,
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteCartVoucherThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteCartVoucher(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteCartVoucherThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCartVoucher(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartWhenDeleteCartVoucherThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->deleteCartVoucher(static::UNKNOWN_CART_UUID, static::UNKNOWN_CODE);

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPostGuestCartVoucherThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postGuestCartVoucher(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            static::HEADERS_WITHOUT_ANONYMOUS_CUSTOMER,
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGuestCartWhenPostGuestCartVoucherThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->postGuestCartVoucher(
            static::UNKNOWN_CART_UUID,
            $this->tester->haveValidPercentageVoucherCodeForCurrentStore(),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED)]
    public function testGivenAnUnknownCodeWhenPostGuestCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartVoucher($cartUuid, static::UNKNOWN_CODE, $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANT_BE_ADDED,
        );
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/vouchers/{code}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenDeleteGuestCartVoucherThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->deleteGuestCartVoucher(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            static::HEADERS_WITHOUT_ANONYMOUS_CUSTOMER,
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/vouchers/{code}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGuestCartWhenDeleteGuestCartVoucherThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->deleteGuestCartVoucher(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_CODE,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertCartNotFound($response);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_NOT_FOUND)]
    public function testGivenAVoucherNotAppliedToTheCartWhenDeleteCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange — a voucher that exists but was never applied to this cart.
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->deleteCartVoucher($cartUuid, $this->tester->haveValidPercentageVoucherCodeForCurrentStore());

        // Assert
        $this->assertVoucherNotFoundInCart($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/vouchers/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_NOT_FOUND)]
    public function testGivenAVoucherNotAppliedToTheGuestCartWhenDeleteGuestCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->deleteGuestCartVoucher(
            $cartUuid,
            $this->tester->haveValidPercentageVoucherCodeForCurrentStore(),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertVoucherNotFoundInCart($response);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED)]
    public function testGivenALockedCartWhenDeleteCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postCartVoucher($cartUuid, $code)->getStatusCode());
        $this->tester->lockCart($cartUuid);

        // Act
        $response = $this->tester->deleteCartVoucher($cartUuid, $code);

        // Assert — the lock message is not mapped on this route, so it falls back to the generic
        // removal code; its detail is the untranslated glossary key, which is not part of the contract.
        $this->assertRespondsWithErrorCode(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED,
        );
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/vouchers/{code}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED)]
    public function testGivenALockedGuestCartWhenDeleteGuestCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertSame(
            Response::HTTP_CREATED,
            $this->tester->postGuestCartVoucher($cartUuid, $code, $this->tester->getAnonymousCustomerHeaders())->getStatusCode(),
        );
        $this->tester->lockCart($cartUuid);

        // Act
        $response = $this->tester->deleteGuestCartVoucher($cartUuid, $code, $this->tester->getAnonymousCustomerHeaders());

        // Assert — the lock message is not mapped on this route, so it falls back to the generic
        // removal code; its detail is the untranslated glossary key, which is not part of the contract.
        $this->assertRespondsWithErrorCode(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANNOT_BE_REMOVED,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED)]
    public function testGivenAVoucherNotApplicableToTheCartItemsWhenPostCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartVoucher($cartUuid, $this->tester->haveVoucherCodeNotApplicableToAnyItem());

        // Assert
        $this->assertCartCodeCannotBeAdded($response);
        $this->assertResponseAttributes($this->tester->getCart($cartUuid), [static::ATTRIBUTE_DISCOUNTS => []]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED)]
    public function testGivenAVoucherNotApplicableToTheCartItemsWhenPostGuestCartVoucherThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartVoucher(
            $cartUuid,
            $this->tester->haveVoucherCodeNotApplicableToAnyItem(),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertCartCodeCannotBeAdded($response);
        $this->assertResponseAttributes($this->tester->getGuestCart($cartUuid), [static::ATTRIBUTE_DISCOUNTS => []]);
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

    protected function assertVoucherNotFoundInCart(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_NOT_FOUND,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_NOT_FOUND,
        );
    }

    protected function assertCartCodeCannotBeAdded(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartCodesRestApiConfig::RESPONSE_CODE_CART_CODE_CANT_BE_ADDED,
            CartCodesRestApiConfig::EXCEPTION_MESSAGE_CART_CODE_CANT_BE_ADDED,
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
