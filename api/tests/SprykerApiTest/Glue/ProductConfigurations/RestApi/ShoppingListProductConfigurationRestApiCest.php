<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ProductConfigurations\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ShoppingListsRestApi\ShoppingListsRestApiConfig;
use SprykerApiTest\Glue\ProductConfigurations\ProductConfigurationsApiTester;
use SprykerApiTest\Glue\ProductConfigurations\RestApi\Fixtures\ShoppingListProductConfigurationsRestApiFixtures;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group ProductConfigurations
 * @group RestApi
 * @group ShoppingListProductConfigurationRestApiCest
 * Add your own group annotations below this line
 */
class ShoppingListProductConfigurationRestApiCest
{
    protected ShoppingListProductConfigurationsRestApiFixtures $fixtures;

    public function loadFixtures(ProductConfigurationsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\ProductConfigurations\RestApi\Fixtures\ShoppingListProductConfigurationsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(ShoppingListProductConfigurationsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestUpdateConfigurableShoppingListItemsInShoppingList(ProductConfigurationsApiTester $I): void
    {
        // Arrange
        $I->amAuthorizedCustomer($this->fixtures->getCustomerTransfer());

        // Act
        $I->sendPatch(
            $I->formatUrl(
                '{resourceShoppingLists}/{shoppingListUuid}/{resourceShoppingListItems}/{shoppingListItemUuid}',
                [
                    'resourceShoppingLists' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LISTS,
                    'shoppingListUuid' => $this->fixtures->getShoppingList()->getUuid(),
                    'resourceShoppingListItems' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                    'shoppingListItemUuid' => $this->fixtures->getShoppingListItem()->getUuid(),
                ],
            ),
            [
                'data' => [
                    'type' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                    'attributes' => [
                        'sku' => $this->fixtures->getProductConcreteTransfer()->getSku(),
                        'quantity' => 1,
                        'productConfigurationInstance' => $this->fixtures::PRODUCT_CONFIGURATION_SHOPPING_LIST_ITEM_DATA,
                    ],
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource contains `productConfiguration` attribute')
            ->whenI()
            ->seeSingleResourceHasAttribute('productConfigurationInstance');
    }

    /**
     * @depends loadFixtures
     */
    public function requestCleanUpConfigurableShoppingListItemsInShoppingList(ProductConfigurationsApiTester $I): void
    {
        // Arrange
        $I->amAuthorizedCustomer($this->fixtures->getCustomerTransfer());

        // Act
        $I->sendPatch(
            $I->formatUrl(
                '{resourceShoppingLists}/{shoppingListUuid}/{resourceShoppingListItems}/{shoppingListItemUuid}',
                [
                    'resourceShoppingLists' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LISTS,
                    'shoppingListUuid' => $this->fixtures->getShoppingList()->getUuid(),
                    'resourceShoppingListItems' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                    'shoppingListItemUuid' => $this->fixtures->getShoppingListItem()->getUuid(),
                ],
            ),
            [
                'data' => [
                    'type' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                    'attributes' => [
                        'sku' => $this->fixtures->getProductConcreteTransfer()->getSku(),
                        'quantity' => 1,
                        'productConfigurationInstance' => null,
                    ],
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->assertNull($I->grabDataFromResponseByJsonPath('$.data.attributes.productConfigurationInstance')[0]);
    }

    /**
     * @depends loadFixtures
     */
    public function requestAddConfigurableShoppingListItemsToShoppingList(ProductConfigurationsApiTester $I): void
    {
        // Arrange
        $I->amAuthorizedCustomer($this->fixtures->getCustomerTransfer());

        // Act
        $I->sendPOST(
            $I->formatUrl(
                '{resourceShoppingLists}/{shoppingListUuid}/{resourceShoppingListItems}?include={resourceShoppingListItems}',
                [
                    'resourceShoppingLists' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LISTS,
                    'shoppingListUuid' => $this->fixtures->getShoppingList()->getUuid(),
                    'resourceShoppingListItems' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                ],
            ),
            [
                'data' => [
                    'type' => ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS,
                    'attributes' => [
                        'sku' => $this->fixtures->getProductConcreteTransfer()->getSku(),
                        'quantity' => 1,
                        'productConfigurationInstance' => $this->fixtures::PRODUCT_CONFIGURATION_SHOPPING_LIST_ITEM_DATA,
                    ],
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource contains `productConfiguration` attribute')
            ->whenI()
            ->seeSingleResourceHasAttribute('productConfigurationInstance');
    }
}
