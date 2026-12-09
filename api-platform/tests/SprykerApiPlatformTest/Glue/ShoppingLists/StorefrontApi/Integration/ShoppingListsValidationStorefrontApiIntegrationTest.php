<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ShoppingListTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the shopping-lists resource: the name constraints, exercised against
 * both operations whose validation group activates them.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string BLANK_NAME = '';

    protected const int NAME_MAX_LENGTH = 255;

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/shopping-lists', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-lists', 'name', 'NotBlank')]
    public function testGivenABlankNameWhenPostShoppingListThenItIsRejected(): void
    {
        // Act
        $response = $this->postShoppingList(static::BLANK_NAME);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListTransfer::NAME);
    }

    #[CoversApiOperation('POST', '/shopping-lists', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-lists', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameOverItsMaximumWhenPostShoppingListThenItIsRejected(): void
    {
        // Act
        $response = $this->postShoppingList($this->buildOverlongName());

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-lists', 'name', 'NotBlank')]
    public function testGivenABlankNameWhenPatchShoppingListThenItIsRejected(): void
    {
        // Act
        $response = $this->patchShoppingList(static::BLANK_NAME);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-lists', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameOverItsMaximumWhenPatchShoppingListThenItIsRejected(): void
    {
        // Act
        $response = $this->patchShoppingList($this->buildOverlongName());

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListTransfer::NAME);
    }

    protected function postShoppingList(string $name): Response
    {
        $this->tester->arrangeAuthenticatedCompanyUser();

        return $this->tester->postShoppingList([ShoppingListTransfer::NAME => $name]);
    }

    protected function patchShoppingList(string $name): Response
    {
        $shoppingListTransfer = $this->tester->arrangeShoppingListForAuthenticatedCompanyUser();

        return $this->tester->patchShoppingList($shoppingListTransfer->getUuidOrFail(), [ShoppingListTransfer::NAME => $name]);
    }

    protected function buildOverlongName(): string
    {
        return str_repeat('a', static::NAME_MAX_LENGTH + 1);
    }
}
