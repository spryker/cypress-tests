<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the wishlists resource error surface: every error status, Glue code
 * and detail is produced by the REAL stack (Zed writer/updater, firewall) and asserted against the
 * triplets declared in WishlistsRestApiConfig — no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/wishlists/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetWishlistThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnAlreadyUsedNameWhenPostWishlistThenItRespondsBadRequest(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_TAKEN,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_TAKEN));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_WITH_SAME_NAME_ALREADY_EXISTS,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_WITH_SAME_NAME_ALREADY_EXISTS,
        );
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAMalformedNameWhenPostWishlistThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_INVALID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_NAME_INVALID,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_NAME_INVALID,
        );
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnotherWishlistWithTheNameWhenPatchToThatNameThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_TAKEN,
        ]);
        $otherWishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_OTHER,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . $otherWishlistTransfer->getUuid(),
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_TAKEN, $otherWishlistTransfer->getUuid()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_WITH_SAME_NAME_ALREADY_EXISTS,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_WITH_SAME_NAME_ALREADY_EXISTS,
        );
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenPatchWishlistThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID,
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_ANY, WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/wishlists/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenDeleteWishlistThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('DELETE', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_CODE_WISHLIST_NOT_FOUND,
            WishlistsRestApiConfig::RESPONSE_DETAIL_WISHLIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/wishlists', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetWishlistCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists');

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            WishlistsRestApiConfig::RESPONSE_CODE_FORBIDDEN,
            WishlistsRestApiConfig::RESPONSE_DETAIL_MISSING_ACCESS_TOKEN,
        );
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostWishlistThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_ANY));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            WishlistsRestApiConfig::RESPONSE_CODE_FORBIDDEN,
            WishlistsRestApiConfig::RESPONSE_DETAIL_MISSING_ACCESS_TOKEN,
        );
    }

    #[CoversApiOperation('GET', '/wishlists', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetWishlistCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/wishlists', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnAuthenticatedCustomerWithoutTheCustomerScopeWhenGetWishlistCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->actingWithScopes([]);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('wishlists', 'name', 'NotBlank')]
    public function testGivenABlankNameWhenPostWishlistThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_BLANK));

        // Assert
        $this->assertValidationFailedForAttribute($response, WishlistTransfer::NAME);
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('wishlists', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameExceedingMaxLengthWhenPostWishlistThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody($this->buildOverlongName()));

        // Assert
        $this->assertValidationFailedForAttribute($response, WishlistTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('wishlists', 'name', 'NotBlank')]
    public function testGivenABlankNameWhenPatchWishlistThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangePersistedWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . $wishlistTransfer->getUuid(),
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_BLANK, $wishlistTransfer->getUuid()),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, WishlistTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('wishlists', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameExceedingMaxLengthWhenPatchWishlistThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $wishlistTransfer = $this->arrangePersistedWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . $wishlistTransfer->getUuid(),
            $this->encodeWishlistBody($this->buildOverlongName(), $wishlistTransfer->getUuid()),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, WishlistTransfer::NAME);
    }

    #[CoversApiOperation('POST', '/wishlists', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostWishlistThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('POST', '/wishlists', $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_ANY));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/wishlists/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetWishlistThenItRespondsForbidden(): void
    {
        // Act — the firewall rejects the anonymous request before any wishlist is looked up.
        $response = $this->tester->handleApiRequest('GET', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/wishlists/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetWishlistThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchWishlistThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID,
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_ANY, WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/wishlists/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchWishlistThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID,
            $this->encodeWishlistBody(WishlistApiTestHelper::WISHLIST_NAME_ANY, WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteWishlistThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('DELETE', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/wishlists/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteWishlistThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('DELETE', '/wishlists/' . WishlistApiTestHelper::UNKNOWN_WISHLIST_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function arrangePersistedWishlist(): WishlistTransfer
    {
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_ANY,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return $wishlistTransfer;
    }

    protected function buildOverlongName(): string
    {
        return str_repeat('a', WishlistApiTestHelper::WISHLIST_NAME_MAX_LENGTH + 1);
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
