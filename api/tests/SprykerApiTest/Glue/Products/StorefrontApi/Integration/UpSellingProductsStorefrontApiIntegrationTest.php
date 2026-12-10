<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Glue\UpSellingProductsRestApi\UpSellingProductsRestApiConfig;
use Spryker\Shared\Price\PriceConfig;
use Spryker\Shared\ProductRelation\ProductRelationTypes;
use SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The up-selling endpoints of the `abstract-products` resource, for an authenticated cart and for a
 * guest cart.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group UpSellingProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class UpSellingProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const string URI_CART_UP_SELLING_PRODUCTS = '/carts/%s/up-selling-products';

    protected const string URI_GUEST_CART_UP_SELLING_PRODUCTS = '/guest-carts/%s/up-selling-products';

    protected const string URI_CART_UP_SELLING_PRODUCTS_WITH_QUERY = '/carts/%s/up-selling-products?%s';

    protected const string URI_GUEST_CART_UP_SELLING_PRODUCTS_WITH_QUERY = '/guest-carts/%s/up-selling-products?%s';

    protected const string URI_CARTS = '/carts';

    protected const string URI_GUEST_CART_ITEMS = '/guest-cart-items';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string ANONYMOUS_CUSTOMER_UNIQUE_ID = 'products-storefront-api-guest';

    protected const string OTHER_ANONYMOUS_CUSTOMER_UNIQUE_ID = 'products-storefront-api-other-guest';

    protected const string CART_NAME = 'Storefront API up-selling cart';

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const int PRODUCT_NET_AMOUNT = 777;

    protected const int PRODUCT_GROSS_AMOUNT = 888;

    protected const int QUANTITY_ONE = 1;

    protected const int SINGLE_ELEMENT_COUNT = 1;

    protected const string ATTRIBUTE_SKU = 'sku';

    /**
     * The firewall answers before any resource provider runs, and its code and detail live on a
     * protected constant of the authenticator, so both literals are copied here.
     *
     * @uses \Spryker\ApiPlatform\Security\OauthAuthenticator::ERROR_CODE_UNAUTHORIZED
     */
    protected const string RESPONSE_CODE_INVALID_ACCESS_TOKEN = '001';

    /**
     * @uses \Spryker\ApiPlatform\Security\OauthAuthenticator::ERROR_DETAIL_INVALID_TOKEN
     */
    protected const string RESPONSE_DETAIL_INVALID_ACCESS_TOKEN = 'Invalid access token.';

    protected ProductsApiIntegrationTester $tester;

    /**
     * Up-selling relations are materialised by the back-office rule engine rather than by a write on
     * the storefront, so a cart of unrelated products is the arrangeable success case: the endpoint
     * answers 200 with an empty collection.
     */
    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products')]
    public function testGivenACartWithoutUpSellingRelationsWhenGetItsUpSellingProductsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());
        $cartUuid = $this->arrangeCartWithItem($this->arrangeSellableProduct());

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, $cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartWhenGetItsUpSellingProductsThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            UpSellingProductsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            UpSellingProductsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCartUpSellingProductsThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    /**
     * The non-empty branch: the provider hands the materialised relation's member ids to the
     * abstract-product provider rather than answering an empty collection.
     */
    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACartWithAnUpSellingRelationWhenGetItsUpSellingProductsThenItRespondsWithTheRelatedProduct(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        $cartProductConcreteTransfer = $this->arrangeSellableProduct();
        $cartUuid = $this->arrangeCartWithItem($cartProductConcreteTransfer);
        $upSellingProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->arrangeMaterialisedProductRelation(
            $cartProductConcreteTransfer->getFkProductAbstractOrFail(),
            $upSellingProductConcreteTransfer->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_UP_SELLING,
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, $cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $collection);
        $this->assertSame(
            $upSellingProductConcreteTransfer->getAbstractSkuOrFail(),
            $collection[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SKU],
        );
        $this->assertAbstractProductShapeIsRecorded($response, $upSellingProductConcreteTransfer);
    }

    /**
     * The guest twin of the non-empty branch: the same relation resolved for a cart the anonymous
     * customer id owns rather than an authenticated customer.
     */
    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAGuestCartWithAnUpSellingRelationWhenGetItsUpSellingProductsThenItRespondsWithTheRelatedProduct(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();

        $cartProductConcreteTransfer = $this->arrangeSellableProduct();
        $guestCartUuid = $this->arrangeGuestCartWithItem($cartProductConcreteTransfer, static::ANONYMOUS_CUSTOMER_UNIQUE_ID);
        $upSellingProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->arrangeMaterialisedProductRelation(
            $cartProductConcreteTransfer->getFkProductAbstractOrFail(),
            $upSellingProductConcreteTransfer->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_UP_SELLING,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS, $guestCartUuid),
            null,
            $this->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $collection);
        $this->assertSame(
            $upSellingProductConcreteTransfer->getAbstractSkuOrFail(),
            $collection[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SKU],
        );
        $this->assertAbstractProductShapeIsRecorded($response, $upSellingProductConcreteTransfer);
    }

    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenACartWithAFullyRelatedUpSellingProductWhenGetItsUpSellingProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];
        $cartProductConcreteTransfer = $this->arrangeSellableProduct();
        $cartUuid = $this->arrangeCartWithItem($cartProductConcreteTransfer);

        $this->tester->arrangeMaterialisedProductRelation(
            $cartProductConcreteTransfer->getFkProductAbstractOrFail(),
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_UP_SELLING,
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CART_UP_SELLING_PRODUCTS_WITH_QUERY,
            $cartUuid,
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenAGuestCartWithAFullyRelatedUpSellingProductWhenGetItsUpSellingProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();

        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];
        $cartProductConcreteTransfer = $this->arrangeSellableProduct();
        $guestCartUuid = $this->arrangeGuestCartWithItem($cartProductConcreteTransfer, static::ANONYMOUS_CUSTOMER_UNIQUE_ID);

        $this->tester->arrangeMaterialisedProductRelation(
            $cartProductConcreteTransfer->getFkProductAbstractOrFail(),
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_UP_SELLING,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS_WITH_QUERY, $guestCartUuid, $this->buildEveryIncludeQuery($includedIds)),
            null,
            $this->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCartUpSellingProductsThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            static::RESPONSE_CODE_INVALID_ACCESS_TOKEN,
            static::RESPONSE_DETAIL_INVALID_ACCESS_TOKEN,
        );
    }

    /**
     * A cart that exists but belongs to someone else answers exactly as a cart that does not exist.
     * That is the contract: the cart's existence must not leak to a caller who does not own it, and
     * the unknown-cart test cannot prove it because it never creates a cart at all.
     */
    #[CoversApiOperation('GET', '/carts/{cartId}/up-selling-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnotherCustomersCartWhenGetItsUpSellingProductsThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());
        $cartUuid = $this->arrangeCartWithItem($this->arrangeSellableProduct());

        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CART_UP_SELLING_PRODUCTS, $cartUuid));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            UpSellingProductsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            UpSellingProductsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products')]
    public function testGivenAGuestCartWithoutUpSellingRelationsWhenGetItsUpSellingProductsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $guestCartUuid = $this->arrangeGuestCartWithItem(
            $this->arrangeSellableProduct(),
            static::ANONYMOUS_CUSTOMER_UNIQUE_ID,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS, $guestCartUuid),
            null,
            $this->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownGuestCartWhenGetItsUpSellingProductsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS, static::UNKNOWN_CART_UUID),
            null,
            $this->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            UpSellingProductsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            UpSellingProductsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    /**
     * The guest half of the same isolation: the anonymous-customer header is the only identity a
     * guest cart has, so a second guest naming the first guest's cart must not reach it.
     */
    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAMismatchedAnonymousCustomerIdWhenGetGuestCartUpSellingProductsThenItRespondsNotFound(): void
    {
        // Arrange
        $guestCartUuid = $this->arrangeGuestCartWithItem(
            $this->arrangeSellableProduct(),
            static::ANONYMOUS_CUSTOMER_UNIQUE_ID,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS, $guestCartUuid),
            null,
            $this->getAnonymousCustomerHeaders(static::OTHER_ANONYMOUS_CUSTOMER_UNIQUE_ID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            UpSellingProductsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            UpSellingProductsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    /**
     * The guest identity comes from the anonymous-customer header alone, so a request without it
     * cannot name a cart at all.
     */
    #[CoversApiOperation('GET', '/guest-carts/{guestCartId}/up-selling-products', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenGetGuestCartUpSellingProductsThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_GUEST_CART_UP_SELLING_PRODUCTS, static::UNKNOWN_CART_UUID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            UpSellingProductsRestApiConfig::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
            UpSellingProductsRestApiConfig::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
        );
    }

    /**
     * A concrete product with stock and a price in the current store — the minimum a cart item
     * needs to pass the Zed-side cart pre-checks.
     */
    protected function arrangeSellableProduct(): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->tester->haveFullProduct();

        $this->tester->haveProductInStockForStore(
            $this->tester->getLocator()->store()->facade()->getCurrentStore(),
            [
                StockProductTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
                StockProductTransfer::IS_NEVER_OUT_OF_STOCK => true,
            ],
        );

        $this->tester->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => static::PRODUCT_NET_AMOUNT,
                MoneyValueTransfer::GROSS_AMOUNT => static::PRODUCT_GROSS_AMOUNT,
            ],
        ]);

        return $productConcreteTransfer;
    }

    /**
     * The cart is created through the API rather than the Quote facade: the persistent-cart stack
     * owns the default-cart bookkeeping the up-selling lookup reads back.
     */
    protected function arrangeCartWithItem(ProductConcreteTransfer $productConcreteTransfer): string
    {
        $response = $this->tester->handleApiRequest('POST', static::URI_CARTS, $this->tester->encodeJsonApiBody(
            CartsRestApiConfig::RESOURCE_CARTS,
            [
                RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
                RestCartsAttributesTransfer::CURRENCY => $this->tester->getCurrentCurrencyCode(),
                RestCartsAttributesTransfer::STORE => $this->tester->getCurrentStoreName(),
                RestCartsAttributesTransfer::NAME => static::CART_NAME,
            ],
        ));

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $cartUuid = (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID];

        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CARTS . '/' . $cartUuid . '/items',
            $this->tester->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_CART_ITEMS, [
                RestCartItemsAttributesTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            ]),
        );

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return $cartUuid;
    }

    protected function arrangeGuestCartWithItem(
        ProductConcreteTransfer $productConcreteTransfer,
        string $anonymousCustomerUniqueId,
    ): string {
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_GUEST_CART_ITEMS,
            $this->tester->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS, [
                RestCartItemsAttributesTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            ]),
            $this->getAnonymousCustomerHeaders($anonymousCustomerUniqueId),
        );

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID];
    }

    /**
     * @return array<string, string>
     */
    protected function getAnonymousCustomerHeaders(
        string $anonymousCustomerUniqueId = self::ANONYMOUS_CUSTOMER_UNIQUE_ID,
    ): array {
        return [CartsRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID => $anonymousCustomerUniqueId];
    }
}
