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
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the wishlist-items sub-resource error surface: the status, Glue code
 * and detail are produced by the REAL stack (Zed adder/updater/deleter) and asserted against the
 * triplets declared in WishlistsRestApiConfig.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistItemsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistItemsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownWishlistWhenPostItemThenItRespondsCannotAddItem(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID . '/wishlist-items',
            $this->encodeItemBody([WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU]),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_CANT_ADD_ITEM,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_CANT_ADD_ITEM,
        );
    }

    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownItemWhenPatchItemThenItRespondsNotFound(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->itemUri($wishlistTransfer, WishlistApiTestHelper::UNKNOWN_ITEM_UUID),
            $this->encodeItemBody([WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU], WishlistApiTestHelper::UNKNOWN_ITEM_UUID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_CODE_NO_ITEM_WITH_PROVIDED_ID,
            WishlistsRestApiConfig::RESPONSE_DETAIL_NO_ITEM_WITH_PROVIDED_SKU,
        );
    }

    #[CoversApiOperation('DELETE', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownItemWhenDeleteItemThenItRespondsNotFound(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->itemUri($wishlistTransfer, WishlistApiTestHelper::UNKNOWN_ITEM_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_CODE_NO_ITEM_WITH_PROVIDED_ID,
            WishlistsRestApiConfig::RESPONSE_DETAIL_NO_ITEM_WITH_PROVIDED_SKU,
        );
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('wishlist-items', 'sku', 'NotBlank')]
    public function testGivenABlankSkuWhenPostItemThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangeWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items',
            $this->encodeItemBody([WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU_BLANK]),
        );

        // Assert
        $body = (string)$response->getContent();
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode(), $body);
        $this->assertStringContainsString(WishlistItemTransfer::SKU, $body, sprintf('Expected a validation violation for "%s". Body: %s', WishlistItemTransfer::SKU, $body));
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostItemThenItRespondsForbidden(): void
    {
        // Act — the firewall rejects the anonymous request before the wishlist is resolved.
        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID . '/wishlist-items',
            $this->encodeItemBody([WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/wishlists/{wishlistUuid}/wishlist-items', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID . '/wishlist-items',
            $this->encodeItemBody([WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->unknownItemUri(),
            $this->encodeItemBody(
                [WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU],
                WishlistApiTestHelper::UNKNOWN_ITEM_UUID,
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->unknownItemUri(),
            $this->encodeItemBody(
                [WishlistItemTransfer::SKU => WishlistApiTestHelper::ITEM_SKU],
                WishlistApiTestHelper::UNKNOWN_ITEM_UUID,
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->unknownItemUri());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{wishlistUuid}/wishlist-items/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->unknownItemUri());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function unknownItemUri(): string
    {
        return '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID
            . '/wishlist-items/' . WishlistApiTestHelper::UNKNOWN_ITEM_UUID;
    }

    protected function arrangeWishlist(): WishlistTransfer
    {
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_EXISTING_LIST,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return $wishlistTransfer;
    }

    protected function itemUri(WishlistTransfer $wishlistTransfer, string $itemUuid): string
    {
        return '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items/' . $itemUuid;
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
