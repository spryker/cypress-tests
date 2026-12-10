<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the wishlists resource CRUD surface.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/wishlists/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedWishlistWhenGetByUuidThenTheSerializedWishlistWithSelfLinkIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_EXISTING,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists/' . $wishlistTransfer->getUuid());

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($wishlistTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(WishlistApiTestHelper::WISHLIST_NAME_EXISTING, $attributes[WishlistTransfer::NAME]);
        $this->assertSame(0, $attributes[WishlistTransfer::NUMBER_OF_ITEMS]);
        $this->assertArrayHasKey(WishlistTransfer::CREATED_AT, $attributes);
        $this->assertArrayHasKey(WishlistTransfer::UPDATED_AT, $attributes);

        $this->assertSame(
            static::DEFAULT_BASE_URL . '/wishlists/' . $wishlistTransfer->getUuid(),
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertResponseAttributes($response, [
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_EXISTING,
            WishlistTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            WishlistTransfer::CREATED_AT,
            WishlistTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('GET', '/wishlists')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedWishlistsWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_FIRST,
        ]);
        $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_SECOND,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists');

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertCount(
            WishlistApiTestHelper::WISHLIST_COLLECTION_COUNT,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA],
        );
        $this->assertResponseAttributes($response, [
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_FIRST,
            WishlistTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            WishlistTransfer::CREATED_AT,
            WishlistTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('POST', '/wishlists')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAnAuthenticatedCustomerWhenPostWishlistThenItIsCreatedAndPersisted(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/wishlists',
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_CREATED),
        );

        // Assert
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(WishlistApiTestHelper::WISHLIST_NAME_CREATED, $data[static::JSON_API_KEY_ATTRIBUTES][WishlistTransfer::NAME]);

        $followUpResponse = $this->tester->handleApiRequest('GET', '/wishlists/' . $data[static::JSON_API_KEY_ID]);
        $this->assertSame(Response::HTTP_OK, $followUpResponse->getStatusCode());
        $this->assertSame(
            WishlistApiTestHelper::WISHLIST_NAME_CREATED,
            $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][WishlistTransfer::NAME],
        );
        $this->assertResponseAttributes($response, [
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_CREATED,
            WishlistTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            WishlistTransfer::CREATED_AT,
            WishlistTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAPersistedWishlistWhenPatchNameThenItIsRenamed(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_EXISTING,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . $wishlistTransfer->getUuid(),
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_RENAMED, $wishlistTransfer->getUuid()),
        );

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(
            WishlistApiTestHelper::WISHLIST_NAME_RENAMED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][WishlistTransfer::NAME],
        );
        $this->assertResponseAttributes($response, [
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_RENAMED,
            WishlistTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            WishlistTransfer::CREATED_AT,
            WishlistTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{uuid}')]
    public function testGivenAPersistedWishlistWhenDeleteThenItRespondsNoContentAndTheRowIsGone(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_EXISTING,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('DELETE', '/wishlists/' . $wishlistTransfer->getUuid());

        // Assert
        $this->assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->handleApiRequest('GET', '/wishlists/' . $wishlistTransfer->getUuid());
        $this->assertSame(Response::HTTP_NOT_FOUND, $followUpResponse->getStatusCode());
    }

    protected function encodeWishlistBody(string $name, ?string $uuid = null): string
    {
        $data = [
            static::JSON_API_KEY_TYPE => WishlistsRestApiConfig::RESOURCE_WISHLISTS,
            static::JSON_API_KEY_ATTRIBUTES => [WishlistTransfer::NAME => $name],
        ];

        if ($uuid !== null) {
            $data[static::JSON_API_KEY_ID] = $uuid;
        }

        return (string)json_encode([static::JSON_API_KEY_DATA => $data]);
    }
}
