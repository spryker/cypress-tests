<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartItemsProductOptionTransfer;
use Generated\Shared\Transfer\RestCartItemsSalesUnitAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the cart-items resource. Every write answers with the *cart* as `data`
 * and its items as `included`, so the assertions read the compound document rather than expecting
 * the item at the top level.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * The framework's own 404, which carries no code member.
     */
    protected const string RESPONSE_DETAIL_NOT_FOUND = 'Not Found';

    protected const int QUANTITY_ONE = 1;

    protected const int QUANTITY_UPDATED = 3;

    /**
     * A whole number sent as a string, which the platform has always coerced for older clients.
     */
    protected const string QUANTITY_STRINGIFIED = '2';

    protected const int QUANTITY_STRINGIFIED_AS_INTEGER = 2;

    /**
     * `amount` is declared a string, the decimal it carries keeping its scale.
     */
    protected const string SALES_UNIT_AMOUNT = '1';

    protected const string UNKNOWN_PRODUCT_OPTION_SKU = 'option-that-was-never-created';

    protected const string ATTRIBUTE_SELECTED_PRODUCT_OPTIONS = 'selectedProductOptions';

    protected const string ATTRIBUTE_SALES_UNIT_ID = 'id';

    protected const string ATTRIBUTE_SALES_UNIT_AMOUNT = 'amount';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('sku', 'quantity')]
    public function testGivenASellableProductWhenPostCartItemThenItIsAddedAndIncludedInTheCart(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [RestCartItemsAttributesTransfer::SKU => $sku, RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $payload = $this->decodeJsonApi($response);
        $this->assertSame($cartUuid, $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);

        $itemResource = $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertSame($sku, $itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::SKU]);
        $this->assertSame(
            static::QUANTITY_ONE,
            $itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::QUANTITY],
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('merchantReference')]
    public function testGivenAMerchantProductWhenPostCartItemWithItsMerchantReferenceThenTheItemCarriesTheMerchantReference(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $merchantProduct = $this->tester->arrangeMerchantProduct();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $merchantProduct['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $merchantProduct['merchantReference'],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertSame($merchantProduct['merchantReference'], $itemAttributes[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE]);
        $this->assertNull($itemAttributes[RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE] ?? null);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('productOfferReference')]
    public function testGivenAProductOfferWhenPostCartItemWithItsOfferReferenceThenTheItemCarriesTheOfferAndItsMerchant(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productOfferTransfer = $this->tester->arrangeSellableProductOffer();
        $cartUuid = $this->tester->arrangeCart();

        // Act - no merchant reference: the server resolves it from the offer.
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $itemAttributes[RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE]);
        $this->assertSame($productOfferTransfer->getMerchantReferenceOrFail(), $itemAttributes[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    public function testGivenAProductOfferWhenPostCartItemWithAnotherMerchantReferenceThenTheOffersMerchantIsRecorded(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productOfferTransfer = $this->tester->arrangeSellableProductOffer();
        $otherMerchantReference = $this->tester->arrangeOtherMerchantReference();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $otherMerchantReference,
        ]);

        // Assert - the submitted merchant is silently replaced by the offer's own.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertSame($productOfferTransfer->getMerchantReferenceOrFail(), $itemAttributes[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('salesUnit.id', 'salesUnit.amount')]
    public function testGivenAProductSoldInASalesUnitWhenPostCartItemWithTheSalesUnitThenTheItemCarriesTheSalesUnitAndAmount(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productWithSalesUnit = $this->tester->arrangeProductWithSalesUnit();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithSalesUnit['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::SALES_UNIT => [
                RestCartItemsSalesUnitAttributesTransfer::ID => $productWithSalesUnit['idSalesUnit'],
                RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::SALES_UNIT_AMOUNT,
            ],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertSame($productWithSalesUnit['idSalesUnit'], $itemAttributes[RestCartItemsAttributesTransfer::SALES_UNIT][static::ATTRIBUTE_SALES_UNIT_ID]);
        $this->assertIsNumeric($itemAttributes[RestCartItemsAttributesTransfer::SALES_UNIT][static::ATTRIBUTE_SALES_UNIT_AMOUNT]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('productOptions')]
    public function testGivenAProductWithAnOptionWhenPostCartItemWithTheOptionThenTheItemCarriesTheSelectedOption(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productWithOption = $this->tester->arrangeProductWithOption();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithOption['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => [
                [RestCartItemsProductOptionTransfer::SKU => $productWithOption['optionValueSku']],
            ],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertCount(1, $itemAttributes[static::ATTRIBUTE_SELECTED_PRODUCT_OPTIONS]);
        $this->assertSame($productWithOption['optionValueSku'], $itemAttributes[static::ATTRIBUTE_SELECTED_PRODUCT_OPTIONS][0][RestCartItemsProductOptionTransfer::SKU]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    public function testGivenAnUnknownProductOptionSkuWhenPostCartItemThenTheItemIsAddedWithoutTheOption(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productWithOption = $this->tester->arrangeProductWithOption();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithOption['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => [
                [RestCartItemsProductOptionTransfer::SKU => static::UNKNOWN_PRODUCT_OPTION_SKU],
            ],
        ]);

        // Assert - an option the product does not carry is silently dropped, not rejected.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->readItemAttributes($response);
        $this->assertSame([], $itemAttributes[static::ATTRIBUTE_SELECTED_PRODUCT_OPTIONS]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('quantity')]
    public function testGivenAStringifiedIntegerQuantityWhenPostCartItemThenItIsAccepted(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_STRINGIFIED,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(static::QUANTITY_STRINGIFIED_AS_INTEGER, $this->readItemAttributes($response)[RestCartItemsAttributesTransfer::QUANTITY]);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}')]
    #[CoversApiRequestAttributes('quantity')]
    public function testGivenACartItemWhenPatchQuantityThenTheNewQuantityIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/carts/' . $cartUuid . '/items/' . $groupKey,
            $this->tester->encodeCartItemBody(
                [RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_UPDATED],
                $groupKey,
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $itemResource = $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertSame(
            static::QUANTITY_UPDATED,
            $itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::QUANTITY],
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/items/{groupKey}')]
    public function testGivenACartItemWhenDeleteItThenItRespondsNoContentAndTheCartIsEmpty(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->deleteCart($cartUuid . '/items/' . $groupKey);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->getCart($cartUuid);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_INCLUDED] ?? []);
    }

    public function testGivenACartItemWhenGetOnItsIriAnchorThenItAnswersNotFound(): void
    {
        // Arrange - the item `Get` exists only so the router can mint the self link of a nested cart
        // item. It is marked `internal: true` and routed to NotFoundAction, and carries no coverage
        // marker because the gate demands none of an internal operation. Without the controller the
        // operation falls through and answers `200 null` instead, which is what this test pins.
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->getCart($cartUuid . '/items/' . $groupKey);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            static::RESPONSE_DETAIL_NOT_FOUND,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function readItemAttributes(Response $response): array
    {
        return $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_CART_ITEMS)[static::JSON_API_KEY_ATTRIBUTES];
    }
}
