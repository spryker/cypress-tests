<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Shared\Price\PriceConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the guest-carts resource. The guest operations are unsecured, so instead of
 * the 401/403 pair a secured resource produces, the identity failure is a 400 for the missing
 * `X-Anonymous-Customer-Unique-Id` header.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string CART_NAME = 'Storefront API cart';

    protected const string INVALID_CURRENCY_CODE = 'XXX';

    protected const string INVALID_PRICE_MODE = 'INVALID_MODE';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/guest-carts', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenGetGuestCartCollectionThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/guest-carts');

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('GET', '/guest-carts/{uuid}', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenGetGuestCartThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/guest-carts/' . static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('GET', '/guest-carts/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetGuestCartThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/guest-carts/' . static::UNKNOWN_CART_UUID,
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPatchGuestCartThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/guest-carts/' . static::UNKNOWN_CART_UUID,
            $this->encodeGuestCartBodyWithName(static::UNKNOWN_CART_UUID),
        );

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenPatchGuestCartThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/guest-carts/' . static::UNKNOWN_CART_UUID,
            $this->encodeGuestCartBodyWithName(static::UNKNOWN_CART_UUID),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT)]
    public function testGivenAnUnavailableCurrencyWhenPatchGuestCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::CURRENCY => static::INVALID_CURRENCY_CODE]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CURRENCY_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT)]
    public function testGivenAnUnavailablePriceModeWhenPatchEmptyGuestCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange — an empty guest cart, because with an item the price-mode guard answers first.
        $cartUuid = $this->tester->arrangeEmptyGuestCart();

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::PRICE_MODE => static::INVALID_PRICE_MODE]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_PRICE_MODE_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_CART_CANT_BE_UPDATED)]
    public function testGivenAGuestCartWithAnItemWhenPatchPriceModeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_NET]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_CART_CANT_BE_UPDATED,
            CartsRestApiConfig::EXCEPTION_MESSAGE_PRICE_MODE_CANT_BE_CHANGED,
        );
    }

    protected function assertBadRequestForMissingAnonymousCustomerUniqueId(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CartsRestApiConfig::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
            CartsRestApiConfig::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
        );
    }

    protected function encodeGuestCartBodyWithName(?string $cartUuid = null): string
    {
        return $this->tester->encodeGuestCartBody([RestCartsAttributesTransfer::NAME => static::CART_NAME], $cartUuid);
    }
}
