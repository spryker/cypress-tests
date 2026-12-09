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
 * The error surface of the guest-cart-items resource: the missing anonymous-customer header on
 * every operation, and the not-found pair on the two that address an existing item.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartItemsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartItemsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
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

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPostGuestCartItemThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', '/guest-cart-items', $this->anyGuestCartItemBody());

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAnUnknownProductOfferReferenceWhenPostGuestCartItemThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();

        // Act
        $response = $this->tester->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => static::UNKNOWN_PRODUCT_OFFER_REFERENCE,
        ]);

        // Assert
        $this->assertItemRejectedByTheCart($response, static::GLOSSARY_KEY_INVALID_PRODUCT_OFFER_REFERENCE);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAMerchantProductWhenPostGuestCartItemWithAnotherMerchantReferenceThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange
        $merchantProduct = $this->tester->arrangeMerchantProduct();
        $otherMerchantReference = $this->tester->arrangeOtherMerchantReference();

        // Act
        $response = $this->tester->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $merchantProduct['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $otherMerchantReference,
        ]);

        // Assert
        $this->assertItemRejectedByTheCart($response, static::GLOSSARY_KEY_INVALID_MERCHANT_PRODUCT);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_ITEM_VALIDATION)]
    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: CartsRestApiConfig::RESPONSE_CODE_FAILED_ADDING_CART_ITEM)]
    public function testGivenAnUnknownSalesUnitIdWhenPostGuestCartItemThenItRespondsUnprocessableWithAnItemValidationError(): void
    {
        // Arrange - a product sold in a sales unit, so the rejection is the id rather than the product.
        $productWithSalesUnit = $this->tester->arrangeProductWithSalesUnit();

        // Act
        $response = $this->tester->postGuestCartItem([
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

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPostGuestCartItemForCartThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/guest-carts/' . static::UNKNOWN_CART_UUID . '/guest-cart-items',
            $this->anyGuestCartItemBody(),
        );

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPatchGuestCartItemThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->tester->guestCartItemUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY),
            $this->anyGuestCartItemBody(static::UNKNOWN_ITEM_GROUP_KEY),
        );

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGroupKeyWhenPatchGuestCartItemThenItRespondsNotFound(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->tester->guestCartItemUri($cartUuid, static::UNKNOWN_ITEM_GROUP_KEY),
            $this->anyGuestCartItemBody(static::UNKNOWN_ITEM_GROUP_KEY),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertItemNotFound($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenDeleteGuestCartItemThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'DELETE',
            $this->tester->guestCartItemUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_ITEM_GROUP_KEY),
        );

        // Assert
        $this->assertBadRequestForMissingAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGroupKeyWhenDeleteGuestCartItemThenItRespondsNotFound(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'DELETE',
            $this->tester->guestCartItemUri($cartUuid, static::UNKNOWN_ITEM_GROUP_KEY),
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertItemNotFound($response);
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

    protected function assertItemNotFound(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartsRestApiConfig::RESPONSE_CODE_ITEM_NOT_FOUND,
            CartsRestApiConfig::EXCEPTION_MESSAGE_CART_ITEM_NOT_FOUND,
        );
    }

    protected function anyGuestCartItemBody(?string $groupKey = null): string
    {
        return $this->tester->encodeGuestCartItemBody([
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
