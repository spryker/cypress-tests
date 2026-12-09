<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartItemsSalesUnitAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the cart-items resource. An unknown cart uuid is reported as a missing cart,
 * an unknown group key on a cart that exists as a missing item — the two carry different Glue codes
 * under the same 404.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartItemsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CartItemsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string UNKNOWN_ITEM_GROUP_KEY = 'unknown-group-key';

    protected const string SKU_UNKNOWN = 'sku-that-was-never-created';

    protected const int QUANTITY_ONE = 1;

    protected const string ERROR_KEY_CODE = 'code';

    protected const string ERROR_KEY_DETAIL = 'detail';

    protected const string UNKNOWN_PRODUCT_OFFER_REFERENCE = 'offer-that-was-never-created';

    protected const int UNKNOWN_SALES_UNIT_ID = 999999999;

    /**
     * `amount` is declared a string, the decimal it carries keeping its scale.
     */
    protected const string SALES_UNIT_AMOUNT = '1';

    /**
     * The host lane has no glossary, so the detail is the untranslated key the Zed pre-check adds.
     *
     * @uses \Spryker\Zed\ProductOffer\Business\Checker\ItemProductOfferChecker::GLOSSARY_KEY_ERROR_INVALID_PRODUCT_OFFER_REFERENCE
     */
    protected const string GLOSSARY_KEY_INVALID_PRODUCT_OFFER_REFERENCE = 'product-offer.info.reference.invalid';

    /**
     * @uses \Spryker\Zed\MerchantProduct\Business\Validator\MerchantProductCartValidator::GLOSSARY_KEY_INVALID_MERCHANT_PRODUCT
     */
    protected const string GLOSSARY_KEY_INVALID_MERCHANT_PRODUCT = 'merchant_product.message.invalid';

    /**
     * @uses \Spryker\Zed\ProductMeasurementUnit\Business\CartChange\CartChangeSalesUnitExpander::GLOSSARY_KEY_CART_ITEM_SALES_UNIT_IS_NOT_FOUND
     */
    protected const string GLOSSARY_KEY_SALES_UNIT_NOT_FOUND = 'cart.item.sales_unit.not_found';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCartItemThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->handleApiRequest(
            'POST',
            '/carts/' . static::UNKNOWN_CART_UUID . '/items',
            $this->encodeUnfulfillableCartItemBody(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCartItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/carts/' . static::UNKNOWN_CART_UUID . '/items',
            $this->encodeUnfulfillableCartItemBody(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartUuidWhenPostCartItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();

        // Act
        $response = $this->tester->postCartItem(static::UNKNOWN_CART_UUID, [RestCartItemsAttributesTransfer::SKU => $sku, RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAnUnknownProductOfferReferenceWhenPostCartItemThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => static::UNKNOWN_PRODUCT_OFFER_REFERENCE,
        ]);

        // Assert
        $this->assertItemRejectedByTheCart($response, static::GLOSSARY_KEY_INVALID_PRODUCT_OFFER_REFERENCE);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAMerchantProductWhenPostCartItemWithAnotherMerchantReferenceThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();
        $merchantProduct = $this->tester->arrangeMerchantProduct();
        $otherMerchantReference = $this->tester->arrangeOtherMerchantReference();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $merchantProduct['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $otherMerchantReference,
        ]);

        // Assert
        $this->assertItemRejectedByTheCart($response, static::GLOSSARY_KEY_INVALID_MERCHANT_PRODUCT);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAnUnknownSalesUnitIdWhenPostCartItemThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange - a product sold in a sales unit, so the rejection is the id rather than the product.
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();
        $productWithSalesUnit = $this->tester->arrangeProductWithSalesUnit();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithSalesUnit['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::SALES_UNIT => [
                RestCartItemsSalesUnitAttributesTransfer::ID => static::UNKNOWN_SALES_UNIT_ID,
                RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::SALES_UNIT_AMOUNT,
            ],
        ]);

        // Assert
        $this->assertItemRejectedByTheCart($response, static::GLOSSARY_KEY_SALES_UNIT_NOT_FOUND);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchCartItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->tester->cartItemUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY),
            $this->encodeUnfulfillableCartItemBody(static::UNKNOWN_ITEM_GROUP_KEY),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchCartItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->tester->cartItemUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY),
            $this->encodeUnfulfillableCartItemBody(static::UNKNOWN_ITEM_GROUP_KEY),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGroupKeyWhenPatchCartItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->tester->cartItemUri($cartUuid, static::UNKNOWN_ITEM_GROUP_KEY),
            $this->encodeUnfulfillableCartItemBody(static::UNKNOWN_ITEM_GROUP_KEY),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_ITEM_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_ITEM_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/items/{groupKey}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteCartItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteCartItem(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteCartItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCartItem(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/items/{groupKey}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGroupKeyWhenDeleteCartItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->deleteCartItem($cartUuid, static::UNKNOWN_ITEM_GROUP_KEY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_ITEM_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_ITEM_NOT_FOUND,
        );
    }

    /**
     * A well-formed cart-item body that names a product which does not exist, so the request can
     * never succeed on its payload. Every test here expects a failure, and the ones that expect an
     * authentication or authorization failure are rejected before the sku is ever resolved.
     */
    protected function encodeUnfulfillableCartItemBody(?string $groupKey = null): string
    {
        return $this->tester->encodeCartItemBody([
            RestCartItemsAttributesTransfer::SKU => static::SKU_UNKNOWN,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ], $groupKey);
    }

    /**
     * A Zed pre-check rejection surfaces as one item-validation error per failed pre-check - an
     * unknown offer also fails the availability check - followed by the generic failure of the
     * write.
     */
    protected function assertItemRejectedByTheCart(Response $response, string $expectedDetail): void
    {
        $this->assertRespondsWithStatus($response, Response::HTTP_UNPROCESSABLE_ENTITY);

        $errors = $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS];
        $detailsByCode = [];

        foreach ($errors as $error) {
            $detailsByCode[$error[static::ERROR_KEY_CODE]][] = $error[static::ERROR_KEY_DETAIL];
        }

        $this->assertSame(CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION, $errors[0][static::ERROR_KEY_CODE], (string)$response->getContent());
        $this->assertContains($expectedDetail, $detailsByCode[CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION], (string)$response->getContent());
        $this->assertArrayHasKey(CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM, $detailsByCode, (string)$response->getContent());
    }
}
