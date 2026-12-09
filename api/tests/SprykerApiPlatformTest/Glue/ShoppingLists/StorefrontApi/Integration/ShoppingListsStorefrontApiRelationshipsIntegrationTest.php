<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The compound documents of the shopping-lists and shopping-list-items reads: each declared include
 * is requested against a fixture that has the related resource, and the response must link it and
 * carry it in `included`.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string INCLUDE_SHOPPING_LIST_ITEMS = 'shopping-list-items';

    protected const string INCLUDE_CONCRETE_PRODUCTS = 'concrete-products';

    protected const string INCLUDE_PRODUCT_OFFERS = 'product-offers';

    protected const string INCLUDE_MERCHANTS = 'merchants';

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shopping-lists')]
    #[CoversApiIncludes('shopping-list-items')]
    public function testGivenAShoppingListWithAnItemWhenGetCollectionWithItemsIncludeThenTheItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        [, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingLists([static::INCLUDE_SHOPPING_LIST_ITEMS]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::INCLUDE_SHOPPING_LIST_ITEMS, [$shoppingListItemTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{uuid}')]
    #[CoversApiIncludes('shopping-list-items')]
    public function testGivenAShoppingListWithAnItemWhenGetByUuidWithItemsIncludeThenTheItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingList($shoppingListTransfer->getUuidOrFail(), [static::INCLUDE_SHOPPING_LIST_ITEMS]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::INCLUDE_SHOPPING_LIST_ITEMS, [$shoppingListItemTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items')]
    #[CoversApiIncludes('concrete-products', 'product-offers', 'merchants')]
    public function testGivenAProductOfferItemWhenGetItemCollectionWithItsIncludesThenTheProductTheOfferAndTheMerchantAreIncludedAndLinked(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithProductOfferItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingListItems(
            $shoppingListTransfer->getUuidOrFail(),
            [static::INCLUDE_CONCRETE_PRODUCTS, static::INCLUDE_PRODUCT_OFFERS, static::INCLUDE_MERCHANTS],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::INCLUDE_CONCRETE_PRODUCTS, [$shoppingListItemTransfer->getSkuOrFail()]);
        $this->assertIncludedRelationship($response, static::INCLUDE_PRODUCT_OFFERS, [$shoppingListItemTransfer->getProductOfferReferenceOrFail()]);
        $this->assertIncludedRelationship($response, static::INCLUDE_MERCHANTS, [$shoppingListItemTransfer->getMerchantReferenceOrFail()]);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    #[CoversApiIncludes('concrete-products', 'product-offers', 'merchants')]
    public function testGivenAProductOfferItemWhenGetItByUuidWithItsIncludesThenTheProductTheOfferAndTheMerchantAreIncludedAndLinked(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithProductOfferItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingListItem(
            $shoppingListTransfer->getUuidOrFail(),
            $shoppingListItemTransfer->getUuidOrFail(),
            [static::INCLUDE_CONCRETE_PRODUCTS, static::INCLUDE_PRODUCT_OFFERS, static::INCLUDE_MERCHANTS],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::INCLUDE_CONCRETE_PRODUCTS, [$shoppingListItemTransfer->getSkuOrFail()]);
        $this->assertIncludedRelationship($response, static::INCLUDE_PRODUCT_OFFERS, [$shoppingListItemTransfer->getProductOfferReferenceOrFail()]);
        $this->assertIncludedRelationship($response, static::INCLUDE_MERCHANTS, [$shoppingListItemTransfer->getMerchantReferenceOrFail()]);
    }
}
