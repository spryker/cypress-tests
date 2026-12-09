<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ShoppingListTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the shopping-lists resource CRUD surface.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shopping-lists/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedShoppingListWhenGetByUuidThenTheSerializedShoppingListWithSelfLinkIsReturned(): void
    {
        // Arrange
        $shoppingListTransfer = $this->tester->arrangeShoppingListForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingList($shoppingListTransfer->getUuidOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($shoppingListTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($shoppingListTransfer->getName(), $attributes[ShoppingListTransfer::NAME]);
        $this->assertSame(0, $attributes[ShoppingListTransfer::NUMBER_OF_ITEMS]);
        $this->assertArrayHasKey(ShoppingListTransfer::CREATED_AT, $attributes);
        $this->assertArrayHasKey(ShoppingListTransfer::UPDATED_AT, $attributes);

        // The self-link is an absolute IRI the router builds from its RequestContext, whose host is
        // a harness artifact of the reused kernel rather than anything the resource controls —
        // assert the uriTemplate path, host-independently.
        $this->assertStringEndsWith(
            $this->tester->shoppingListPath($shoppingListTransfer->getUuidOrFail()),
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertResponseAttributes($response, [
            ShoppingListTransfer::NAME => $shoppingListTransfer->getNameOrFail(),
            ShoppingListTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            ShoppingListTransfer::CREATED_AT,
            ShoppingListTransfer::UPDATED_AT,
            ShoppingListTransfer::OWNER,
        ]);
    }

    #[CoversApiOperation('GET', '/shopping-lists')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedShoppingListsWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $firstShoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $secondShoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->getShoppingLists();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertEqualsCanonicalizing(
            [$firstShoppingListTransfer->getUuid(), $secondShoppingListTransfer->getUuid()],
            array_column($data, static::JSON_API_KEY_ID),
        );

        $memberSelector = sprintf('[%d].', (int)array_search($firstShoppingListTransfer->getUuid(), array_column($data, static::JSON_API_KEY_ID), true));
        $this->assertResponseAttributes($response, [
            $memberSelector . ShoppingListTransfer::NAME => $firstShoppingListTransfer->getNameOrFail(),
            $memberSelector . ShoppingListTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            $memberSelector . ShoppingListTransfer::CREATED_AT,
            $memberSelector . ShoppingListTransfer::UPDATED_AT,
            $memberSelector . ShoppingListTransfer::OWNER,
        ]);
    }

    #[CoversApiOperation('POST', '/shopping-lists')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAnAuthenticatedCustomerWhenPostShoppingListThenItIsCreatedAndPersisted(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();
        $name = $this->tester->buildShoppingList()->getNameOrFail();

        // Act
        $response = $this->tester->postShoppingList([ShoppingListTransfer::NAME => $name]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($name, $data[static::JSON_API_KEY_ATTRIBUTES][ShoppingListTransfer::NAME]);

        $followUpResponse = $this->tester->getShoppingList($data[static::JSON_API_KEY_ID]);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);
        $this->assertSame(
            $name,
            $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][ShoppingListTransfer::NAME],
        );
        $this->assertResponseAttributes($response, [
            ShoppingListTransfer::NAME => $name,
            ShoppingListTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            ShoppingListTransfer::CREATED_AT,
            ShoppingListTransfer::UPDATED_AT,
            ShoppingListTransfer::OWNER,
        ]);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAPersistedShoppingListWhenPatchNameThenItIsRenamed(): void
    {
        // Arrange
        $shoppingListTransfer = $this->tester->arrangeShoppingListForAuthenticatedCompanyUser();
        $newName = $this->tester->buildShoppingList()->getNameOrFail();

        // Act
        $response = $this->tester->patchShoppingList($shoppingListTransfer->getUuidOrFail(), [ShoppingListTransfer::NAME => $newName]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $newName,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][ShoppingListTransfer::NAME],
        );
        $this->assertResponseAttributes($response, [
            ShoppingListTransfer::NAME => $newName,
            ShoppingListTransfer::NUMBER_OF_ITEMS => 0,
        ]);
        $this->assertResponseAttributesPresent($response, [
            ShoppingListTransfer::CREATED_AT,
            ShoppingListTransfer::UPDATED_AT,
            ShoppingListTransfer::OWNER,
        ]);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{uuid}')]
    public function testGivenAPersistedShoppingListWhenDeleteThenItRespondsNoContentAndTheRowIsGone(): void
    {
        // Arrange
        $shoppingListTransfer = $this->tester->arrangeShoppingListForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->deleteShoppingList($shoppingListTransfer->getUuidOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->getShoppingList($shoppingListTransfer->getUuidOrFail());
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_NOT_FOUND);
    }
}
