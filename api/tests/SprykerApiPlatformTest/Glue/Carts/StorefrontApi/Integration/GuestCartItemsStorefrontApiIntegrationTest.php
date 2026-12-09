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
 * Full-layer integration for the guest-cart-items resource. The collection-level `POST` provisions
 * the guest cart on demand, while the nested `POST` adds to a cart that already exists — two
 * distinct operations sharing one processor.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * The framework's own 404, which carries no code member.
     */
    protected const string RESPONSE_DETAIL_NOT_FOUND = 'Not Found';

    protected const int QUANTITY_ONE = 1;

    protected const int QUANTITY_UPDATED = 3;

    /**
     * `amount` is declared a string, the decimal it carries keeping its scale.
     */
    protected const string SALES_UNIT_AMOUNT = '1';

    protected const string UNKNOWN_PRODUCT_OPTION_SKU = 'option-that-was-never-created';

    protected const string ATTRIBUTE_SELECTED_PRODUCT_OPTIONS = 'selectedProductOptions';

    protected const string ATTRIBUTE_SALES_UNIT_ID = 'id';

    protected const string ATTRIBUTE_SALES_UNIT_AMOUNT = 'amount';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('sku', 'quantity')]
    public function testGivenNoGuestCartWhenPostGuestCartItemThenTheCartIsCreatedWithTheItem(): void
    {
        // Arrange
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();

        // Act
        $response = $this->tester->postGuestCartItem([RestCartItemsAttributesTransfer::SKU => $sku, RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertNotEmpty($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);

        $itemResource = $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertSame($sku, $itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::SKU]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('sku', 'quantity')]
    public function testGivenAGuestCartWhenPostAnotherItemToItThenItIsAddedToTheSameCart(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/guest-carts/' . $cartUuid . '/guest-cart-items',
            $this->tester->encodeGuestCartItemBody([
                RestCartItemsAttributesTransfer::SKU => $sku,
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            ]),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $payload = $this->decodeJsonApi($response);
        $this->assertSame($cartUuid, $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
        $this->assertContains(
            $sku,
            array_column(
                array_column($payload[static::JSON_API_KEY_INCLUDED], static::JSON_API_KEY_ATTRIBUTES),
                RestCartItemsAttributesTransfer::SKU,
            ),
        );
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('merchantReference')]
    public function testGivenAMerchantProductWhenPostGuestCartItemWithItsMerchantReferenceThenTheItemCarriesTheMerchantReference(): void
    {
        // Arrange
        $merchantProduct = $this->tester->arrangeMerchantProduct();

        // Act
        $response = $this->tester->postGuestCartItem([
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

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('productOfferReference')]
    public function testGivenAProductOfferWhenPostGuestCartItemWithItsOfferReferenceThenTheItemCarriesTheOfferAndItsMerchant(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeSellableProductOffer();

        // Act - no merchant reference: the server resolves it from the offer.
        $response = $this->tester->postGuestCartItem([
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

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('productOfferReference')]
    public function testGivenAGuestCartAndAProductOfferWhenPostItemWithItsOfferReferenceToTheCartThenTheItemCarriesTheOfferAndItsMerchant(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $productOfferTransfer = $this->tester->arrangeSellableProductOffer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/guest-carts/' . $cartUuid . '/guest-cart-items',
            $this->tester->encodeGuestCartItemBody([
                RestCartItemsAttributesTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
                RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            ]),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $offerItemAttributes = $this->findItemAttributesBySku($response, $productOfferTransfer->getConcreteSkuOrFail());
        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $offerItemAttributes[RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE]);
        $this->assertSame($productOfferTransfer->getMerchantReferenceOrFail(), $offerItemAttributes[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE]);
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    public function testGivenAProductOfferWhenPostGuestCartItemWithAnotherMerchantReferenceThenTheOffersMerchantIsRecorded(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeSellableProductOffer();
        $otherMerchantReference = $this->tester->arrangeOtherMerchantReference();

        // Act
        $response = $this->tester->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $otherMerchantReference,
        ]);

        // Assert - the submitted merchant is silently replaced by the offer's own.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            $productOfferTransfer->getMerchantReferenceOrFail(),
            $this->readItemAttributes($response)[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE],
        );
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('salesUnit.id', 'salesUnit.amount')]
    public function testGivenAProductSoldInASalesUnitWhenPostGuestCartItemWithTheSalesUnitThenTheItemCarriesTheSalesUnitAndAmount(): void
    {
        // Arrange
        $productWithSalesUnit = $this->tester->arrangeProductWithSalesUnit();

        // Act
        $response = $this->tester->postGuestCartItem([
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

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('productOptions')]
    public function testGivenAProductWithAnOptionWhenPostGuestCartItemWithTheOptionThenTheItemCarriesTheSelectedOption(): void
    {
        // Arrange
        $productWithOption = $this->tester->arrangeProductWithOption();

        // Act
        $response = $this->tester->postGuestCartItem([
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

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('merchantReference')]
    public function testGivenAGuestCartAndAMerchantProductWhenPostItemWithItsMerchantReferenceToTheCartThenTheItemCarriesTheMerchantReference(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $merchantProduct = $this->tester->arrangeMerchantProduct();

        // Act
        $response = $this->postItemToGuestCart($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $merchantProduct['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::MERCHANT_REFERENCE => $merchantProduct['merchantReference'],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            $merchantProduct['merchantReference'],
            $this->findItemAttributesBySku($response, $merchantProduct['sku'])[RestCartItemsAttributesTransfer::MERCHANT_REFERENCE],
        );
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('salesUnit.id', 'salesUnit.amount')]
    public function testGivenAGuestCartAndAProductSoldInASalesUnitWhenPostItemWithTheSalesUnitToTheCartThenTheItemCarriesTheSalesUnit(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $productWithSalesUnit = $this->tester->arrangeProductWithSalesUnit();

        // Act
        $response = $this->postItemToGuestCart($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithSalesUnit['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::SALES_UNIT => [
                RestCartItemsSalesUnitAttributesTransfer::ID => $productWithSalesUnit['idSalesUnit'],
                RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::SALES_UNIT_AMOUNT,
            ],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemAttributes = $this->findItemAttributesBySku($response, $productWithSalesUnit['sku']);
        $this->assertSame($productWithSalesUnit['idSalesUnit'], $itemAttributes[RestCartItemsAttributesTransfer::SALES_UNIT][static::ATTRIBUTE_SALES_UNIT_ID]);
        $this->assertIsNumeric($itemAttributes[RestCartItemsAttributesTransfer::SALES_UNIT][static::ATTRIBUTE_SALES_UNIT_AMOUNT]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('productOptions')]
    public function testGivenAGuestCartAndAProductWithAnOptionWhenPostItemWithTheOptionToTheCartThenTheItemCarriesTheSelectedOption(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $productWithOption = $this->tester->arrangeProductWithOption();

        // Act
        $response = $this->postItemToGuestCart($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productWithOption['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => [
                [RestCartItemsProductOptionTransfer::SKU => $productWithOption['optionValueSku']],
            ],
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $selectedProductOptions = $this->findItemAttributesBySku($response, $productWithOption['sku'])[static::ATTRIBUTE_SELECTED_PRODUCT_OPTIONS];
        $this->assertCount(1, $selectedProductOptions);
        $this->assertSame($productWithOption['optionValueSku'], $selectedProductOptions[0][RestCartItemsProductOptionTransfer::SKU]);
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    public function testGivenAnUnknownProductOptionSkuWhenPostGuestCartItemThenTheItemIsAddedWithoutTheOption(): void
    {
        // Arrange
        $productWithOption = $this->tester->arrangeProductWithOption();

        // Act
        $response = $this->tester->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $productWithOption['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => [
                [RestCartItemsProductOptionTransfer::SKU => static::UNKNOWN_PRODUCT_OPTION_SKU],
            ],
        ]);

        // Assert - an option the product does not carry is silently dropped, not rejected.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame([], $this->readItemAttributes($response)[static::ATTRIBUTE_SELECTED_PRODUCT_OPTIONS]);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}')]
    #[CoversApiRequestAttributes('quantity')]
    public function testGivenAGuestCartItemWhenPatchQuantityThenTheNewQuantityIsReturned(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->patchGuestCartItem($cartUuid, $groupKey, [RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_UPDATED]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $itemResource = $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertSame(
            static::QUANTITY_UPDATED,
            $itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::QUANTITY],
        );
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-cart-items/{groupKey}')]
    public function testGivenAGuestCartItemWhenDeleteItThenItRespondsNoContentAndTheCartIsEmpty(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'DELETE',
            $this->tester->guestCartItemUri($cartUuid, $groupKey),
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->handleApiRequest(
            'GET',
            '/guest-carts/' . $cartUuid,
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_INCLUDED] ?? []);
    }

    public function testGivenAGuestCartItemWhenGetOnItsIriAnchorThenItAnswersNotFound(): void
    {
        // Arrange - the item `Get` exists only so the router can mint the self link of a nested cart
        // item. It is marked `internal: true` and routed to NotFoundAction, and carries no coverage
        // marker because the gate demands none of an internal operation. Without the controller the
        // operation falls through and answers `200 null` instead, which is what this test pins.
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->tester->guestCartItemUri($cartUuid, $groupKey),
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            static::RESPONSE_DETAIL_NOT_FOUND,
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postItemToGuestCart(string $cartUuid, array $attributes): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            sprintf('/guest-carts/%s/%s', $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
            $this->tester->encodeGuestCartItemBody($attributes),
            $this->tester->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function readItemAttributes(Response $response): array
    {
        return $this->findIncludedResource($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS)[static::JSON_API_KEY_ATTRIBUTES];
    }

    /**
     * @return array<string, mixed>
     */
    protected function findItemAttributesBySku(Response $response, string $sku): array
    {
        foreach ($this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS) as $itemResource) {
            if ($itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::SKU] === $sku) {
                return $itemResource[static::JSON_API_KEY_ATTRIBUTES];
            }
        }

        $this->fail(sprintf('No guest cart item of "%s" in: %s', $sku, (string)$response->getContent()));
    }
}
