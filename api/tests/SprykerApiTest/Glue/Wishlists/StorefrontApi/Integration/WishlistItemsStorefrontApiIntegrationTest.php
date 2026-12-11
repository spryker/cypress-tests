<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistItemTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\Helper\WishlistItemDataHelper;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration happy path for the wishlist-items sub-resource: adding, updating and
 * removing items on a persisted wishlist, driven end to end through the booted kernel down to the
 * SQLite database. The item SKUs match active products seeded in the SQLite template, so the real
 * Wishlist facade persists them (an unknown SKU is silently rejected by the base module).
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_PRODUCT_OFFER_REFERENCE = 'productOfferReference';

    protected const int ITEM_QUANTITY = 1;

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items')]
    public function testGivenAWishlistWhenPostItemBySkuThenItIsCreatedWithASelfLink(): void
    {
        // Arrange
        $sku = $this->haveActiveProductSku();
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody([WishlistItemTransfer::SKU => $sku]),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($sku, $data[static::JSON_API_KEY_ID]);
        $this->assertSame($sku, $data[static::JSON_API_KEY_ATTRIBUTES][WishlistItemTransfer::SKU]);
        // The sub-resource self-link is an absolute IRI built by the router from its RequestContext,
        // so its host is a harness artifact (defaults to localhost on the suite's first request).
        // The behavior under test is the uriTemplate path — assert that, host-independently.
        $this->assertStringEndsWith(
            $this->itemUri($wishlistTransfer, $sku),
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('sku', 'quantity', 'productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAProductConfigurationInstanceWhenPostItemThenItIsCreated(): void
    {
        // Arrange
        $sku = $this->tester->havePricedConfigurableProductSku();
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody([
                WishlistItemTransfer::SKU => $sku,
                WishlistApiTestHelper::ATTRIBUTE_QUANTITY => static::ITEM_QUANTITY,
                WishlistApiTestHelper::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $this->tester->buildProductConfigurationInstance(),
            ]),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $this->assertSame(
            $sku,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][WishlistItemTransfer::SKU],
        );
        $this->assertResponseAttributes($response, [
            WishlistItemTransfer::SKU => $sku,
            'productConfigurationInstance.configuratorKey' => WishlistApiTestHelper::CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => WishlistApiTestHelper::ITEM_QUANTITY_AVAILABLE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'id',
            'availability.availability',
            'availability.isNeverOutOfStock',
            'prices',
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
        $this->assertPricesAreReturned($response);
    }

    /**
     * The `quantity` the payload carries has no outcome to assert, and the Then-clause says so
     * rather than promising one. A wishlist item has no quantity: neither `WishlistItemTransfer`
     * nor `spy_wishlist_item` carries the field, so the attribute is accepted, validated and
     * dropped. What the PATCH does change - the product configuration instance - is asserted below.
     */
    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('sku', 'quantity', 'productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAPersistedItemWhenPatchQuantityThenItRespondsOk(): void
    {
        // Arrange — a configurable item, so the configuration the response carries is round-tripped
        // rather than absent.
        $sku = $this->tester->havePricedConfigurableProductSku();
        $wishlistTransfer = $this->arrangeWishlist();
        $this->persistItem($wishlistTransfer, $sku, $this->tester->buildProductConfigurationInstance());

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->itemUri($wishlistTransfer, $sku),
            $this->encodeItemBody(
                [
                    WishlistItemTransfer::SKU => $sku,
                    WishlistApiTestHelper::ATTRIBUTE_QUANTITY => WishlistApiTestHelper::ITEM_QUANTITY_UPDATED,
                    WishlistApiTestHelper::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $this->tester->buildProductConfigurationInstance(),
                ],
                $sku,
            ),
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(
            $sku,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][WishlistItemTransfer::SKU],
        );
        $this->assertResponseAttributes($response, [
            WishlistItemTransfer::SKU => $sku,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'id',
            'availability.availability',
            'availability.isNeverOutOfStock',
            'prices',
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
        $this->assertPricesAreReturned($response);
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.configuratorKey' => WishlistApiTestHelper::CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => WishlistApiTestHelper::ITEM_QUANTITY_AVAILABLE,
        ]);
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items')]
    #[CoversApiRequestAttributes('sku', 'productOfferReference')]
    public function testGivenAnApprovedProductOfferWhenPostItemByOfferReferenceThenTheItemCarriesTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->haveApprovedProductOffer();
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody([
                WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
                static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            ]),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertResponseAttributes($response, [
            WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}')]
    #[CoversApiRequestAttributes('sku', 'productOfferReference')]
    public function testGivenAPersistedOfferItemWhenPatchWithItsOfferReferenceThenTheItemKeepsTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->haveApprovedProductOffer();
        $wishlistTransfer = $this->arrangeWishlist();
        $itemAttributes = [
            WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ];
        $this->persistItemWithAttributes($wishlistTransfer, $itemAttributes);
        $itemUuid = $productOfferTransfer->getConcreteSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->itemUri($wishlistTransfer, $itemUuid),
            $this->encodeItemBody($itemAttributes, $itemUuid),
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string)$response->getContent());
        $this->assertResponseAttributes($response, [
            WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}')]
    public function testGivenAPersistedItemWhenDeleteThenItRespondsNoContentAndTheItemIsGone(): void
    {
        // Arrange
        $sku = $this->haveActiveProductSku();
        $wishlistTransfer = $this->arrangeWishlist();
        $this->persistItem($wishlistTransfer, $sku);

        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->itemUri($wishlistTransfer, $sku));

        // Assert
        $this->assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->handleApiRequest('GET', '/wishlists/' . $wishlistTransfer->getUuid());
        $this->assertSame(
            0,
            $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][WishlistTransfer::NUMBER_OF_ITEMS],
        );
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyBodyWhenPostItemThenItRespondsBadRequest(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->itemCollectionUri($wishlistTransfer));

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenANonJsonBodyWhenPostItemThenItRespondsBadRequest(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->itemCollectionUri($wishlistTransfer), WishlistApiTestHelper::BODY_NON_JSON);

        // Assert
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    protected function arrangeWishlist(): WishlistTransfer
    {
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_ITEMS_LIST,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return $wishlistTransfer;
    }

    /**
     * The base module only stores an item whose SKU maps to an active product, so each scenario
     * provisions its own active product and drives the flow with that SKU.
     */
    protected function haveActiveProductSku(): string
    {
        return $this->tester->haveProduct()->getSkuOrFail();
    }

    /**
     * @param array<string, mixed>|null $productConfigurationInstance
     */
    protected function persistItem(
        WishlistTransfer $wishlistTransfer,
        string $sku,
        ?array $productConfigurationInstance = null,
    ): void {
        $attributes = [WishlistItemTransfer::SKU => $sku];

        if ($productConfigurationInstance !== null) {
            $attributes[WishlistApiTestHelper::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE] = $productConfigurationInstance;
        }

        $this->persistItemWithAttributes($wishlistTransfer, $attributes);
    }

    protected function assertPricesAreReturned(Response $response): void
    {
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.prices[0].priceTypeName' => WishlistItemDataHelper::PRICE_TYPE_NAME,
            'productConfigurationInstance.prices[0].netAmount' => WishlistItemDataHelper::CONFIGURATION_NET_AMOUNT,
            'productConfigurationInstance.prices[0].grossAmount' => WishlistItemDataHelper::CONFIGURATION_GROSS_AMOUNT,
            'prices[0].priceTypeName' => WishlistItemDataHelper::PRICE_TYPE_NAME,
            'prices[0].netAmount' => WishlistItemDataHelper::PRODUCT_NET_AMOUNT,
            'prices[0].grossAmount' => WishlistItemDataHelper::PRODUCT_GROSS_AMOUNT,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function persistItemWithAttributes(WishlistTransfer $wishlistTransfer, array $attributes): void
    {
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody($attributes),
        );

        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
    }

    protected function itemCollectionUri(WishlistTransfer $wishlistTransfer): string
    {
        return '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items';
    }

    protected function itemUri(WishlistTransfer $wishlistTransfer, string $itemUuid): string
    {
        return $this->itemCollectionUri($wishlistTransfer) . '/' . $itemUuid;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function encodeItemBody(array $attributes, ?string $itemUuid = null): string
    {
        $data = [
            static::JSON_API_KEY_TYPE => WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
            static::JSON_API_KEY_ATTRIBUTES => $attributes,
        ];

        if ($itemUuid !== null) {
            $data[static::JSON_API_KEY_ID] = $itemUuid;
        }

        return (string)json_encode([static::JSON_API_KEY_DATA => $data]);
    }
}
