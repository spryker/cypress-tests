<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistItemTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the wishlists resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string FIRST_WISHLIST_NAME = 'First storefront wishlist';

    protected const string SECOND_WISHLIST_NAME = 'Second storefront wishlist';

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/wishlists/{uuid}')]
    #[CoversApiIncludes('wishlist-items')]
    public function testGivenAWishlistWithAnItemWhenGetWithIncludeThenTheItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $sku = $this->tester->haveProduct()->getSkuOrFail();
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_LIST_WITH_ITEMS,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);
        $this->persistItem($wishlistTransfer, $sku);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/wishlists/' . $wishlistTransfer->getUuid() . '?include=' . WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS][static::JSON_API_KEY_DATA];
        $this->assertCount(1, $linkage);
        $this->assertSame($sku, $linkage[0][static::JSON_API_KEY_ID]);
        $this->assertSame(WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $included = $payload[static::JSON_API_KEY_INCLUDED];
        $this->assertCount(1, $included);
        $this->assertSame($sku, $included[0][static::JSON_API_KEY_ID]);
        $this->assertSame($sku, $included[0][static::JSON_API_KEY_ATTRIBUTES][WishlistItemTransfer::SKU]);
        // The item self-link is an absolute IRI built by the router from its RequestContext, so its
        // host is a harness artifact (defaults to localhost on the suite's first request). Assert
        // the uriTemplate path — the behavior under test — host-independently.
        $this->assertStringEndsWith(
            '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items/' . $sku,
            $included[0][static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertIncludedRelationship($response, WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS, [$sku]);
    }

    public function testGivenAWishlistItemWhenGetOnItsIriAnchorThenItAnswersNotFound(): void
    {
        // Arrange - the item `Get` exists only so the router can mint the self link asserted above.
        // It is marked `internal: true` and routed to NotFoundAction, and carries no marker because
        // the contract coverage gate demands no coverage of an internal operation. Without the
        // controller the operation falls through and answers `200 null` instead, which is what this
        // test pins.
        $sku = $this->tester->haveProduct()->getSkuOrFail();
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_LIST_WITH_ITEMS,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);
        $this->persistItem($wishlistTransfer, $sku);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items/' . $sku,
        );

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    #[CoversApiOperation('GET', '/wishlists')]
    public function testGivenTwoWishlistsWithAnItemEachWhenGetCollectionWithIncludeThenEachWishlistIsLinkedToItsOwnItem(): void
    {
        // Arrange
        $firstSku = $this->tester->haveProduct()->getSkuOrFail();
        $secondSku = $this->tester->haveProduct()->getSkuOrFail();
        $customerTransfer = $this->tester->haveCustomer();
        $firstWishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => static::FIRST_WISHLIST_NAME,
        ]);
        $secondWishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => static::SECOND_WISHLIST_NAME,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);
        $this->persistItem($firstWishlistTransfer, $firstSku);
        $this->persistItem($secondWishlistTransfer, $secondSku);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/wishlists?include=' . WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $linkedSkusByWishlistUuid = [];
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $wishlist) {
            $linkage = $wishlist[static::JSON_API_KEY_RELATIONSHIPS][WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS][static::JSON_API_KEY_DATA] ?? [];
            $linkedSkusByWishlistUuid[$wishlist[static::JSON_API_KEY_ID]] = array_column($linkage, static::JSON_API_KEY_ID);
        }

        $this->assertSame([$firstSku], $linkedSkusByWishlistUuid[$firstWishlistTransfer->getUuidOrFail()]);
        $this->assertSame([$secondSku], $linkedSkusByWishlistUuid[$secondWishlistTransfer->getUuidOrFail()]);
        $this->assertEqualsCanonicalizing(
            [$firstSku, $secondSku],
            array_column($this->findIncludedResources($response, WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS), static::JSON_API_KEY_ID),
        );
    }

    protected function persistItem(WishlistTransfer $wishlistTransfer, string $sku): void
    {
        $body = (string)json_encode([
            static::JSON_API_KEY_DATA => [
                static::JSON_API_KEY_TYPE => WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
                static::JSON_API_KEY_ATTRIBUTES => [WishlistItemTransfer::SKU => $sku],
            ],
        ]);

        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items',
            $body,
        );

        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());
    }
}
