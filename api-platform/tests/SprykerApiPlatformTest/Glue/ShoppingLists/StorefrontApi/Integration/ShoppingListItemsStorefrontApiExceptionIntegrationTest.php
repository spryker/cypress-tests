<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ShoppingListItemTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\ShoppingListsRestApi\ShoppingListsRestApiConfig;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the shopping-list-items resource. Two distinct not-found causes share the
 * 404: an unknown parent shopping list (code 1503) and an unknown item within a known list
 * (code 1504); both are asserted down to the Glue code.
 *
 * A request without an access token answers 403 and one with an unusable token answers 401 — the
 * firewall decides both before the parent list is looked up.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListItemsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListItemsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-0000000000ff';

    protected const int ITEM_QUANTITY = 2;

    protected const int ITEM_QUANTITY_UPDATED = 5;

    protected const string UNKNOWN_SKU = 'no-such-product-sku';

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownShoppingListWhenGetItemCollectionThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingListItems(static::UNKNOWN_UUID);

        // Assert
        $this->assertShoppingListNotFound($response);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownItemUuidWhenGetItemThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->getShoppingListItem($shoppingListTransfer->getUuidOrFail(), static::UNKNOWN_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_ITEM_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_ITEM_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownShoppingListWhenPostItemThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();
        $sku = $this->tester->haveAddableProductSku();

        // Act
        $response = $this->tester->postShoppingListItem(static::UNKNOWN_UUID, [ShoppingListItemTransfer::SKU => $sku, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY]);

        // Assert
        $this->assertShoppingListNotFound($response);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenASkuNoProductCarriesWhenPostItemThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [ShoppingListItemTransfer::SKU => static::UNKNOWN_SKU, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_PRODUCT_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_PRODUCT_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownItemUuidWhenPatchItemThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), static::UNKNOWN_UUID, [ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY_UPDATED]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_ITEM_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_ITEM_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownItemUuidWhenDeleteItemThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->deleteShoppingListItem($shoppingListTransfer->getUuidOrFail(), static::UNKNOWN_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_ITEM_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_ITEM_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetItemCollectionThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->getShoppingListItems(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetItemCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getShoppingListItems(static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->getShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postShoppingListItem(static::UNKNOWN_UUID, $this->anyShoppingListItemAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postShoppingListItem(static::UNKNOWN_UUID, $this->anyShoppingListItemAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->patchShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID, $this->anyShoppingListItemAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->patchShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID, $this->anyShoppingListItemAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteItemThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteItemThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteShoppingListItem(static::UNKNOWN_UUID, static::UNKNOWN_UUID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function assertShoppingListNotFound(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_CODE_SHOPPING_LIST_NOT_FOUND,
            ShoppingListsRestApiConfig::RESPONSE_DETAIL_SHOPPING_LIST_NOT_FOUND,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function anyShoppingListItemAttributes(): array
    {
        return [
            ShoppingListItemTransfer::SKU => static::UNKNOWN_SKU,
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
        ];
    }
}
