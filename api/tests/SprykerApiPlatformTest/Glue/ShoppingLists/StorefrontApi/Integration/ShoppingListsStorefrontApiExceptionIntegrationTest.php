<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ShoppingListTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\ShoppingListsRestApi\ShoppingListsRestApiConfig;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the shopping-lists resource: every status, Glue code and detail comes out of
 * the real stack — the firewall for the auth negatives, the Zed writer and reader for the rest.
 *
 * A request without an access token answers 403 and one with an unusable token answers 401; the
 * firewall decides both before any shopping list is looked up, which is why the negatives can name
 * an arbitrary uuid.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-0000000000ff';

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shopping-lists/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetShoppingListThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_NOT_FOUND,
        );
    }

    /**
     * A list owned by another company user is invisible rather than forbidden: the reader narrows
     * its query by the company user asking, so the row never reaches the provider. Without this
     * case a reader that dropped that scoping would still answer not-found to every test above,
     * because they all ask for a uuid nobody owns.
     */
    #[CoversApiOperation('GET', '/shopping-lists/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAShoppingListOfAnotherCompanyUserWhenGetShoppingListThenItRespondsNotFound(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($otherCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingList($shoppingListTransfer->getUuidOrFail());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenPatchShoppingListThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();
        $name = $this->tester->buildShoppingList()->getNameOrFail();

        // Act
        $response = $this->tester->patchShoppingList(static::UNKNOWN_UUID, [ShoppingListTransfer::NAME => $name]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenDeleteShoppingListThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->deleteShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/shopping-lists', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnAlreadyUsedNameWhenPostShoppingListThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->postShoppingList([ShoppingListTransfer::NAME => $shoppingListTransfer->getNameOrFail()]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_DUPLICATE_NAME,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_DUPLICATE_NAME,
        );
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnotherShoppingListWithTheNameWhenPatchToThatNameThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $takenShoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $renamedShoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->patchShoppingList($renamedShoppingListTransfer->getUuidOrFail(), [ShoppingListTransfer::NAME => $takenShoppingListTransfer->getNameOrFail()]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_DUPLICATE_NAME,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_DUPLICATE_NAME,
        );
    }

    #[CoversApiOperation('GET', '/shopping-lists', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetShoppingListCollectionThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->getShoppingLists();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/shopping-lists', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetShoppingListCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getShoppingLists();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetShoppingListThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->getShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetShoppingListThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/shopping-lists', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostShoppingListThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postShoppingList($this->anyShoppingListAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/shopping-lists', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostShoppingListThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postShoppingList($this->anyShoppingListAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchShoppingListThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->patchShoppingList(static::UNKNOWN_UUID, $this->anyShoppingListAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchShoppingListThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->patchShoppingList(static::UNKNOWN_UUID, $this->anyShoppingListAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteShoppingListThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteShoppingListThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteShoppingList(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * @return array<string, mixed>
     */
    protected function anyShoppingListAttributes(): array
    {
        return [ShoppingListTransfer::NAME => $this->tester->buildShoppingList()->getNameOrFail()];
    }
}
