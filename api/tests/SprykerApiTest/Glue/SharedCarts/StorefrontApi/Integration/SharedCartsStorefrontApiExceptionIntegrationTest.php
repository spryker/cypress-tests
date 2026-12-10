<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SharedCarts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestSharedCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\SharedCartsRestApi\SharedCartsRestApiConfig;
use SprykerApiTest\Glue\SharedCarts\SharedCartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the shared-carts resource: who may share a cart, and what happens when the
 * cart, the company user or the permission group a request names does not exist.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SharedCarts
 * @group StorefrontApi
 * @group Integration
 * @group SharedCartsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class SharedCartsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_POST_DATA_INVALID = 'Post data is invalid.';

    /**
     * No cart and no share carry this uuid - both resources are looked up by uuid, so an unknown
     * one is the only way to reach a not-found branch.
     */
    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-0000000000ff';

    protected const int UNKNOWN_CART_PERMISSION_GROUP_ID = 999999;

    /**
     * The only 400 either write operation can answer: the URI variables both carry a route
     * requirement of at least one character, so the processor's own "id missing" guards are
     * unreachable over HTTP and a body the deserializer rejects is what is left.
     */
    protected const string UNDECODABLE_BODY = '{';

    protected SharedCartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnUndecodableBodyWhenPostSharedCartThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCartWithRawBody($cartUuid, static::UNDECODABLE_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            static::RESPONSE_DETAIL_POST_DATA_INVALID,
        );
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnUndecodableBodyWhenPatchSharedCartThenItRespondsBadRequest(): void
    {
        // Arrange
        [$sharedCartUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();

        // Act
        $response = $this->tester->patchSharedCartWithRawBody($sharedCartUuid, static::UNDECODABLE_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            static::RESPONSE_DETAIL_POST_DATA_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostSharedCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postSharedCart(static::UNKNOWN_UUID, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => static::UNKNOWN_UUID,
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::UNKNOWN_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_NOT_FOUND)]
    public function testGivenACompanyUserThatDoesNotExistWhenPostSharedCartThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => static::UNKNOWN_UUID,
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $this->tester->readFirstCartPermissionGroupId(),
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_FORBIDDEN)]
    public function testGivenACompanyUserOfAnotherCompanyWhenPostSharedCartThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $outsiderTransfer = $this->tester->haveCompanyUserForNewCustomerInCompany($this->tester->haveApprovedCompany());
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => $outsiderTransfer->getUuidOrFail(),
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $this->tester->readFirstCartPermissionGroupId(),
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            SharedCartsRestApiConfig::RESPONSE_CODE_SHARE_CART_OUTSIDE_THE_COMPANY_FORBIDDEN,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_SHARE_CART_OUTSIDE_THE_COMPANY_FORBIDDEN,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAPermissionGroupThatDoesNotExistWhenPostSharedCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [, $colleagueTransfer] = $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => $colleagueTransfer->getUuidOrFail(),
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::UNKNOWN_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            SharedCartsRestApiConfig::RESPONSE_CODE_CART_PERMISSION_GROUP_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_CART_PERMISSION_GROUP_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchSharedCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->patchSharedCart(static::UNKNOWN_UUID, [
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::UNKNOWN_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAShareThatDoesNotExistWhenPatchSharedCartThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();

        // Act
        $response = $this->tester->patchSharedCart(static::UNKNOWN_UUID, [
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $this->tester->readFirstCartPermissionGroupId(),
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_CODE_SHARED_CART_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_SHARED_CART_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAPermissionGroupThatDoesNotExistWhenPatchSharedCartThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$sharedCartUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();

        // Act
        $response = $this->tester->patchSharedCart($sharedCartUuid, [
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::UNKNOWN_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            SharedCartsRestApiConfig::RESPONSE_CODE_CART_PERMISSION_GROUP_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_CART_PERMISSION_GROUP_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/shared-carts/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteSharedCartThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteSharedCart(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/shared-carts/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAShareThatDoesNotExistWhenDeleteSharedCartThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();

        // Act
        $response = $this->tester->deleteSharedCart(static::UNKNOWN_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_CODE_SHARED_CART_NOT_FOUND,
            SharedCartsRestApiConfig::RESPONSE_DETAIL_SHARED_CART_NOT_FOUND,
        );
    }
}
