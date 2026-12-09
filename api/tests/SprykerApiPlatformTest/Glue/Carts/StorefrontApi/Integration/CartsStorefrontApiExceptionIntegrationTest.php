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
 * The error surface of the carts resource: every status, Glue code and detail comes out of the real
 * stack — the firewall for the auth negatives, the entity-tag subscriber for the preconditions, and
 * the Zed reader and deleter for the rest.
 *
 * A request without an access token answers 403 and one with an unusable token answers 401; the
 * firewall decides both before any cart is looked up, which is why the negatives can name an
 * arbitrary uuid.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CartsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string CART_NAME = 'Storefront API cart';

    protected const string CART_NAME_RENAMED = 'Storefront API renamed cart';

    /**
     * @uses \Spryker\ApiPlatform\EventSubscriber\EntityTagSubscriber
     */
    protected const string ENTITY_TAG_STALE = 'stale-entity-tag';

    protected const string INVALID_STORE_NAME = 'NOT-A-STORE';

    protected const string INVALID_CURRENCY_CODE = 'XXX';

    protected const string INVALID_PRICE_MODE = 'INVALID_MODE';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCartCollectionThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->getCarts();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/carts', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCartCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCarts();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->getCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCartThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetCartThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->getCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', '/carts', $this->getCartBody());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCartThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('POST', '/carts', $this->getCartBody());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchCartThenItRespondsForbidden(): void
    {
        // Act — the entity-tag subscriber stands aside while no identity is resolved, so the
        // firewall answers before the missing If-Match header could produce a 428.
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/carts/' . static::UNKNOWN_CART_UUID,
            $this->getCartBody(static::UNKNOWN_CART_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchCartThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/carts/' . static::UNKNOWN_CART_UUID,
            $this->getCartBody(static::UNKNOWN_CART_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_PRECONDITION_REQUIRED)]
    public function testGivenNoIfMatchHeaderWhenPatchCartThenItRespondsPreconditionRequired(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->patchCartWithoutEntityTag($cartUuid, [RestCartsAttributesTransfer::NAME => static::CART_NAME_RENAMED]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_PRECONDITION_REQUIRED);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_PRECONDITION_FAILED)]
    public function testGivenAStaleIfMatchHeaderWhenPatchCartThenItRespondsPreconditionFailed(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/carts/' . $cartUuid,
            $this->tester->encodeCartBody([RestCartsAttributesTransfer::NAME => static::CART_NAME_RENAMED], $cartUuid),
            ['If-Match' => static::ENTITY_TAG_STALE],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_PRECONDITION_FAILED);
    }

    #[CoversApiOperation('DELETE', '/carts/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/carts/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteCartThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/carts/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenDeleteCartThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->deleteCart(static::UNKNOWN_CART_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenTheOnlyCartWhenDeleteItThenItRespondsUnprocessableEntity(): void
    {
        // Arrange — PersistentCart refuses to delete a customer's last cart in the store.
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->deleteCart($cartUuid);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_FAILED_DELETING_CART,
            CartsRestApiConfig::EXCEPTION_MESSAGE_FAILED_DELETING_CART,
        );
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_STORE_DATA_IS_INVALID)]
    public function testGivenAStoreOtherThanTheCurrentOneWhenPostCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::STORE => static::INVALID_STORE_NAME] + $this->validCartAttributes());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_STORE_DATA_IS_INVALID,
            CartsRestApiConfig::EXCEPTION_MESSAGE_STORE_DATA_IS_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT)]
    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_CREATING_CART)]
    public function testGivenAnUnavailableCurrencyWhenPostCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::CURRENCY => static::INVALID_CURRENCY_CODE] + $this->validCartAttributes());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CURRENCY_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT)]
    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_CREATING_CART)]
    public function testGivenAnUnavailablePriceModeWhenPostCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::PRICE_MODE => static::INVALID_PRICE_MODE] + $this->validCartAttributes());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_PRICE_MODE_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT)]
    public function testGivenAnUnavailableCurrencyWhenPatchCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::CURRENCY => static::INVALID_CURRENCY_CODE,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_CURRENCY_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CURRENCY_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT)]
    public function testGivenAnUnavailablePriceModeWhenPatchEmptyCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange — an empty cart, because with an item the price-mode guard answers first.
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::PRICE_MODE => static::INVALID_PRICE_MODE,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_PRICE_MODE_DATA_IS_INCORRECT,
            CartsRestApiConfig::EXCEPTION_MESSAGE_PRICE_MODE_DATA_IS_INCORRECT,
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_CART_CANT_BE_UPDATED)]
    public function testGivenACartWithAnItemWhenPatchPriceModeThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_NET,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CartsRestApiConfig::RESPONSE_CODE_CART_CANT_BE_UPDATED,
            CartsRestApiConfig::EXCEPTION_MESSAGE_PRICE_MODE_CANT_BE_CHANGED,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function validCartAttributes(): array
    {
        return [
            RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
            RestCartsAttributesTransfer::CURRENCY => $this->tester->getCurrentCurrencyCode(),
            RestCartsAttributesTransfer::STORE => $this->tester->getCurrentStoreName(),
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
        ];
    }

    protected function getCartBody(?string $cartUuid = null): string
    {
        return $this->tester->encodeCartBody($this->validCartAttributes(), $cartUuid);
    }
}
