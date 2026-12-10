<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\WishlistItemTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for a wishlist item added against a product offer: real firewall, real
 * Wishlist facade over the in-process Zed RPC, real SQLite persistence.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistOfferItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistOfferItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_PRODUCT_OFFER_REFERENCE = 'productOfferReference';

    protected const string ATTRIBUTE_MERCHANT_REFERENCE = 'merchantReference';

    protected const string ATTRIBUTE_PRICES = 'prices';

    /**
     * @uses \Spryker\Shared\PriceProduct\PriceProductConfig::PRICE_TYPE_DEFAULT
     */
    protected const string PRICE_TYPE_DEFAULT = 'DEFAULT';

    /**
     * @uses \Spryker\Zed\MerchantProductOfferWishlistRestApi\Business\Updater\MerchantProductOfferWishlistRestApiUpdater::WISHLIST_ITEM_IDENTIFIER_PATTERN
     */
    protected const string WISHLIST_ITEM_IDENTIFIER_PATTERN = '%s_%s';

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items')]
    public function testGivenAnApprovedProductOfferWhenPostItemByOfferReferenceThenTheItemCarriesTheMerchantOfTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->haveApprovedProductOffer();
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody($this->buildOfferItemAttributes($productOfferTransfer)),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            static::ATTRIBUTE_MERCHANT_REFERENCE => $productOfferTransfer->getMerchantReferenceOrFail(),
        ]);
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items')]
    public function testGivenAProductWithOneDefaultPriceWhenPostItemThenTheItemCarriesThatPriceOnce(): void
    {
        // Arrange
        $productOfferTransfer = $this->haveApprovedProductOffer();
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody($this->buildOfferItemAttributes($productOfferTransfer)),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
        $this->assertResponseAttributes($response, [
            'prices[0].priceTypeName' => static::PRICE_TYPE_DEFAULT,
        ]);
        $this->assertCount(
            1,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES],
        );
    }

    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}')]
    public function testGivenAPersistedOfferItemWhenPatchByItsIdentifierThenTheItemKeepsTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->haveApprovedProductOffer();
        $wishlistTransfer = $this->arrangeWishlist();
        $itemAttributes = $this->buildOfferItemAttributes($productOfferTransfer);
        $this->persistItem($wishlistTransfer, $itemAttributes);
        $itemUuid = sprintf(
            static::WISHLIST_ITEM_IDENTIFIER_PATTERN,
            $productOfferTransfer->getConcreteSkuOrFail(),
            $productOfferTransfer->getProductOfferReferenceOrFail(),
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->itemCollectionUri($wishlistTransfer) . '/' . $itemUuid,
            $this->encodeItemBody($itemAttributes, $itemUuid),
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($itemUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
        $this->assertResponseAttributes($response, [
            WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);
    }

    protected function haveApprovedProductOffer(): ProductOfferTransfer
    {
        $storeTransfer = $this->tester->getLocator()->store()->facade()->getCurrentStore();
        $merchantTransfer = $this->tester->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$storeTransfer->getIdStoreOrFail()],
            ],
        ]);
        $productConcreteTransfer = $this->tester->haveFullProduct([
            ProductConcreteTransfer::IS_ACTIVE => true,
        ]);
        $this->tester->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSku(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSku(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcrete(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_DEFAULT,
        ]);

        $productOfferTransfer = $this->tester->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
        ]);
        $this->tester->haveProductOfferStore($productOfferTransfer, $storeTransfer);

        return $productOfferTransfer;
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
     * @return array<string, string>
     */
    protected function buildOfferItemAttributes(ProductOfferTransfer $productOfferTransfer): array
    {
        return [
            WishlistItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            static::ATTRIBUTE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ];
    }

    /**
     * @param array<string, string> $attributes
     */
    protected function persistItem(WishlistTransfer $wishlistTransfer, array $attributes): void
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

    /**
     * @param array<string, string> $attributes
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
