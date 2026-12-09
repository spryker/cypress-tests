<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductConfigurationInstanceTransfer;
use Generated\Shared\Transfer\ShoppingListItemTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the shopping-list-items resource CRUD surface, which lives entirely
 * under the parent shopping list's URI.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int ITEM_QUANTITY = 2;

    protected const int ITEM_QUANTITY_UPDATED = 5;

    protected const string ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE = 'productConfigurationInstance';

    protected const string ITEM_CONFIGURATOR_KEY = 'DATE_TIME_CONFIGURATOR';

    protected const int ITEM_QUANTITY_AVAILABLE = 7;

    protected const string CONFIG_KEY_PRICES = 'prices';

    protected const string ITEM_DISPLAY_DATA_UPDATED = '{"Preferred time of the day":"Afternoon","Date":"9.09.2050"}';

    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAShoppingListWithAnItemWhenGetCollectionThenTheItemIsReturned(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->getShoppingListItems($shoppingListTransfer->getUuidOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame([$shoppingListItemTransfer->getUuid()], array_column($data, static::JSON_API_KEY_ID));
        $this->assertSame($shoppingListItemTransfer->getSku(), $data[0][static::JSON_API_KEY_ATTRIBUTES][ShoppingListItemTransfer::SKU]);
        $this->assertSame(static::ITEM_QUANTITY, $data[0][static::JSON_API_KEY_ATTRIBUTES][ShoppingListItemTransfer::QUANTITY]);
        $this->assertResponseAttributes($response, [
            ShoppingListItemTransfer::SKU => $shoppingListItemTransfer->getSkuOrFail(),
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
        ]);
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.configuratorKey' => static::ITEM_CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => static::ITEM_QUANTITY_AVAILABLE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
    }

    #[CoversApiOperation('GET', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedItemWhenGetByUuidThenTheSerializedItemWithNestedSelfLinkIsReturned(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();
        $itemPath = $this->tester->shoppingListItemPath(
            $shoppingListTransfer->getUuidOrFail(),
            $shoppingListItemTransfer->getUuidOrFail(),
        );

        // Act
        $response = $this->tester->getShoppingListItem(
            $shoppingListTransfer->getUuidOrFail(),
            $shoppingListItemTransfer->getUuidOrFail(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($shoppingListItemTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame($shoppingListItemTransfer->getSku(), $data[static::JSON_API_KEY_ATTRIBUTES][ShoppingListItemTransfer::SKU]);
        // The sub-resource self-link is an absolute IRI the router builds from its RequestContext,
        // so its host is a harness artifact. The behaviour under test is that the nested uriTemplate
        // carries both identifiers — assert that, host-independently.
        $this->assertStringEndsWith($itemPath, $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF]);
        $this->assertResponseAttributes($response, [
            ShoppingListItemTransfer::SKU => $shoppingListItemTransfer->getSkuOrFail(),
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
        ]);
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.configuratorKey' => static::ITEM_CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => static::ITEM_QUANTITY_AVAILABLE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('sku', 'quantity', 'productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAConcreteProductWhenPostItemThenItIsAddedToTheShoppingList(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $sku = $this->tester->haveConfigurableProductSku();
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        // Act
        $response = $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [ShoppingListItemTransfer::SKU => $sku, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY, static::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $this->tester->buildProductConfigurationInstance()]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($sku, $attributes[ShoppingListItemTransfer::SKU]);
        $this->assertSame(static::ITEM_QUANTITY, $attributes[ShoppingListItemTransfer::QUANTITY]);

        $submittedPrice = $this->tester->buildProductConfigurationInstance()[static::CONFIG_KEY_PRICES][0];
        $answeredPrice = $attributes[static::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE][static::CONFIG_KEY_PRICES][0];
        $this->assertEquals($submittedPrice, array_intersect_key($answeredPrice, $submittedPrice));

        $followUpResponse = $this->tester->getShoppingListItems($shoppingListTransfer->getUuidOrFail());
        $this->assertCount(1, $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA]);

        $this->assertResponseAttributes($response, [
            ShoppingListItemTransfer::SKU => $sku,
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
        ]);
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.configuratorKey' => static::ITEM_CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => static::ITEM_QUANTITY_AVAILABLE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('quantity', 'productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAPersistedItemWhenPatchQuantityThenItIsUpdated(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail(), [ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY_UPDATED, static::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $this->tester->buildProductConfigurationInstance()]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            static::ITEM_QUANTITY_UPDATED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][ShoppingListItemTransfer::QUANTITY],
        );
        $this->assertResponseAttributes($response, [
            ShoppingListItemTransfer::SKU => $shoppingListItemTransfer->getSkuOrFail(),
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY_UPDATED,
        ]);
        $this->assertResponseAttributes($response, [
            'productConfigurationInstance.configuratorKey' => static::ITEM_CONFIGURATOR_KEY,
            'productConfigurationInstance.isComplete' => true,
            'productConfigurationInstance.availableQuantity' => static::ITEM_QUANTITY_AVAILABLE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'productConfigurationInstance.configuration',
            'productConfigurationInstance.displayData',
            'productConfigurationInstance.prices',
        ]);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    #[CoversApiRequestAttributes('productConfigurationInstance.displayData')]
    public function testGivenAConfiguredItemWhenPatchItsDisplayDataThenTheItemCarriesTheNewDisplayData(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();
        $productConfigurationInstance = [ProductConfigurationInstanceTransfer::DISPLAY_DATA => static::ITEM_DISPLAY_DATA_UPDATED] + $this->tester->buildProductConfigurationInstance();

        // Act
        $response = $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail(), [ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY, static::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $productConfigurationInstance]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, ['productConfigurationInstance.displayData' => static::ITEM_DISPLAY_DATA_UPDATED]);
        $followUpResponse = $this->tester->getShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail());
        $this->assertResponseAttributes($followUpResponse, ['productConfigurationInstance.displayData' => static::ITEM_DISPLAY_DATA_UPDATED]);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items')]
    #[CoversApiRequestAttributes('productOfferReference')]
    public function testGivenAMerchantProductOfferWhenPostItemWithItsReferenceThenTheItemCarriesTheOfferAndItsMerchant(): void
    {
        // Arrange
        $shoppingListTransfer = $this->tester->arrangeShoppingListForAuthenticatedCompanyUser();
        $productOfferTransfer = $this->tester->haveAddableProductOffer();

        // Act
        $response = $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [
            ShoppingListItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
            ShoppingListItemTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($productOfferTransfer->getConcreteSkuOrFail(), $attributes[ShoppingListItemTransfer::SKU]);
        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $attributes[ShoppingListItemTransfer::PRODUCT_OFFER_REFERENCE]);
        $this->assertSame($productOfferTransfer->getMerchantReferenceOrFail(), $attributes[ShoppingListItemTransfer::MERCHANT_REFERENCE]);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    #[CoversApiRequestAttributes('sku', 'productOfferReference')]
    public function testGivenAProductOfferItemWhenPatchItToAnotherOfferThenTheItemCarriesTheOtherOfferAndItsProduct(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithProductOfferItemForAuthenticatedCompanyUser();
        $otherProductOfferTransfer = $this->tester->haveAddableProductOffer();

        // Act
        $response = $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail(), [
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY_UPDATED,
            ShoppingListItemTransfer::SKU => $otherProductOfferTransfer->getConcreteSkuOrFail(),
            ShoppingListItemTransfer::PRODUCT_OFFER_REFERENCE => $otherProductOfferTransfer->getProductOfferReferenceOrFail(),
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $followUpResponse = $this->tester->getShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail());
        $attributes = $this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($otherProductOfferTransfer->getConcreteSkuOrFail(), $attributes[ShoppingListItemTransfer::SKU]);
        $this->assertSame($otherProductOfferTransfer->getProductOfferReferenceOrFail(), $attributes[ShoppingListItemTransfer::PRODUCT_OFFER_REFERENCE]);
        $this->assertSame(static::ITEM_QUANTITY_UPDATED, $attributes[ShoppingListItemTransfer::QUANTITY]);
    }

    #[CoversApiOperation('DELETE', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}')]
    public function testGivenAPersistedItemWhenDeleteThenItRespondsNoContentAndTheItemIsGone(): void
    {
        // Arrange
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->deleteShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->getShoppingListItems($shoppingListTransfer->getUuidOrFail());
        $this->assertEmpty($this->decodeJsonApi($followUpResponse)[static::JSON_API_KEY_DATA]);
    }
}
