<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductConfigurationInstanceTransfer;
use Generated\Shared\Transfer\ProductConfigurationTransfer;
use Generated\Shared\Transfer\ShoppingListItemTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the shopping-list-items resource, exercised against each operation
 * whose validation group activates the rule. The create group also guards the SKU; the update group
 * carries the quantity rules alone, because a PATCH never rewrites the product.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListItemsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ShoppingListItemsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const int ITEM_QUANTITY = 2;

    protected const int ITEM_QUANTITY_UPDATED = 5;

    protected const string BLANK = '';

    protected const int QUANTITY_AT_LOWER_BOUND = 0;

    protected const int QUANTITY_AT_UPPER_BOUND = 2147483647;

    /**
     * An array rather than a stray scalar: the denormalizer coerces strings, floats and booleans
     * into the property's declared int before validation runs, so only a structured value survives
     * as far as the Type constraint.
     */
    protected const array NOT_AN_INTEGER = [];

    protected const string RESOURCE = 'shopping-list-items';

    protected const string URI_ITEM_COLLECTION = '/shopping-lists/{shoppingListUuid}/shopping-list-items';

    protected const string URI_ITEM = '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}';

    protected const string PATH_INSTANCE = 'productConfigurationInstance';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_FIELD_MISSING = 'This field is missing.';

    protected const string MESSAGE_TYPE_BOOLEAN = 'This value should be of type boolean.';

    protected const string MESSAGE_TYPE_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_GREATER_THAN_OR_EQUAL_ZERO = 'This value should be greater than or equal to 0.';

    protected const string PRICE_KEY_PRICE_TYPE_NAME = 'priceTypeName';

    protected const string PRICE_KEY_NET_AMOUNT = 'netAmount';

    protected const string PRICE_KEY_GROSS_AMOUNT = 'grossAmount';

    protected const string PRICE_KEY_CURRENCY = 'currency';

    protected const string PRICE_KEY_VOLUME_PRICES = 'volumePrices';

    protected const string VOLUME_PRICE_KEY_QUANTITY = 'quantity';

    protected const string CURRENCY_KEY_CODE = 'code';

    protected const string CURRENCY_KEY_NAME = 'name';

    protected const string CURRENCY_KEY_SYMBOL = 'symbol';

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const int PRICE_NET_AMOUNT = 100;

    protected const int PRICE_GROSS_AMOUNT = 120;

    protected const string CURRENCY_CODE = 'EUR';

    protected const string CURRENCY_NAME = 'Euro';

    protected const string CURRENCY_SYMBOL = '€';

    protected const string CONFIGURATOR_KEY = 'CONCRETE_PRODUCT_TYPE';

    protected const string EMPTY_JSON_OBJECT = '{}';

    protected const int AVAILABLE_QUANTITY = 5;

    protected const string NON_NUMERIC = 'abc';

    protected const string NON_BOOLEAN = 'yes';

    /**
     * Marks an override as a whole-instance replacement rather than a per-leaf merge.
     */
    protected ShoppingListsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'sku', 'NotBlank')]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'NotBlank')]
    public function testGivenBothRequiredFieldsBlankWhenPostItemThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->postItem([
            ShoppingListItemTransfer::SKU => static::BLANK,
            ShoppingListItemTransfer::QUANTITY => null,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::SKU);
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'Type')]
    public function testGivenAQuantityThatIsNotAnIntegerWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postItem([ShoppingListItemTransfer::QUANTITY => static::NOT_AN_INTEGER]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postItem([ShoppingListItemTransfer::QUANTITY => static::QUANTITY_AT_LOWER_BOUND]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/shopping-lists/{shoppingListUuid}/shopping-list-items', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'LessThan')]
    public function testGivenAQuantityAtItsUpperBoundWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postItem([ShoppingListItemTransfer::QUANTITY => static::QUANTITY_AT_UPPER_BOUND]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'NotBlank')]
    public function testGivenABlankQuantityWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchItem([ShoppingListItemTransfer::QUANTITY => null]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'Type')]
    public function testGivenAQuantityThatIsNotAnIntegerWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchItem([ShoppingListItemTransfer::QUANTITY => static::NOT_AN_INTEGER]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchItem([ShoppingListItemTransfer::QUANTITY => static::QUANTITY_AT_LOWER_BOUND]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/shopping-lists/{shoppingListUuid}/shopping-list-items/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shopping-list-items', 'quantity', 'LessThan')]
    public function testGivenAQuantityAtItsUpperBoundWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchItem([ShoppingListItemTransfer::QUANTITY => static::QUANTITY_AT_UPPER_BOUND]);

        // Assert
        $this->assertValidationFailedForAttribute($response, ShoppingListItemTransfer::QUANTITY);
    }

    /**
     * A payload the schema accepts in full, so a test that wants one field rejected overrides just
     * that field and knows nothing else can be the cause.
     *
     * @param array<string, mixed> $override
     */
    protected function postItem(array $override): Response
    {
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);
        $sku = $this->tester->haveAddableProductSku();
        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        return $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), $override + [ShoppingListItemTransfer::SKU => $sku, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchItem(array $attributes): Response
    {
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();

        return $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), $shoppingListItemTransfer->getUuidOrFail(), $attributes);
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    public function testGivenBlankTextLeavesWhenPostItemThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem($this->blankTextLeaves());

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::DISPLAY_DATA => static::MESSAGE_NOT_BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATION => static::MESSAGE_NOT_BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATOR_KEY => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    public function testGivenBlankTextLeavesWhenPatchItemThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem($this->blankTextLeaves());

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::DISPLAY_DATA => static::MESSAGE_NOT_BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATION => static::MESSAGE_NOT_BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATOR_KEY => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenAnAbsentIsCompleteWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItemWithInstance($this->withoutLeaf(ProductConfigurationInstanceTransfer::IS_COMPLETE));

        // Assert — the schema overrides the NotNull message, so an absent leaf reads as missing.
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::MESSAGE_FIELD_MISSING,
        ]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenAnAbsentIsCompleteWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItemWithInstance($this->withoutLeaf(ProductConfigurationInstanceTransfer::IS_COMPLETE));

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::MESSAGE_FIELD_MISSING,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'Type')]
    public function testGivenANonBooleanIsCompleteWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem([
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::NON_BOOLEAN,
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::MESSAGE_TYPE_BOOLEAN,
        ]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'Type')]
    public function testGivenANonBooleanIsCompleteWhenPatchItemThenItIsRejected(): void
    {
        // Act — the update is write-only, so the leaf is assigned through the generated object's
        // typed setter, where PHP's weak mode would turn any non-empty string into `true`.
        $response = $this->patchConfigurableItem([
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::NON_BOOLEAN,
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::IS_COMPLETE => static::MESSAGE_TYPE_BOOLEAN,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPostItemThenItIsRejected(): void
    {
        // Act — null rather than 0: the leaf is a nullable int and 0 passes NotBlank here.
        $response = $this->postConfigurableItem([
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => null,
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => null,
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'Type')]
    public function testGivenANonNumericAvailableQuantityWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem([
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => static::NON_NUMERIC,
        ]);

        // Assert
        $this->assertUnprefixedNestedViolation(
            $response,
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY,
            static::MESSAGE_TYPE_NUMERIC,
        );
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'Type')]
    public function testGivenANonNumericAvailableQuantityWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => static::NON_NUMERIC,
        ]);

        // Assert
        $this->assertUnprefixedNestedViolation(
            $response,
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY,
            static::MESSAGE_TYPE_NUMERIC,
        );
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.priceTypeName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.code', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.name', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.symbol', 'NotBlank')]
    public function testGivenABlankPriceWhenPostItemThenEveryPriceFieldIsRejected(): void
    {
        // Act — a blank amount trips NotBlank, Type and GreaterThanOrEqual together.
        $response = $this->postConfigurableItem([
            ProductConfigurationInstanceTransfer::PRICES => [$this->blankPrice()],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, $this->expectedPriceViolations());
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.priceTypeName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.code', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.name', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.currency.symbol', 'NotBlank')]
    public function testGivenABlankPriceWhenPatchItemThenEveryPriceFieldIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([
            ProductConfigurationInstanceTransfer::PRICES => [$this->blankPrice()],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, $this->expectedPriceViolations());
    }

    #[CoversApiOperation('POST', self::URI_ITEM_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenABlankVolumePriceWhenPostItemThenEveryVolumePriceFieldIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem([
            ProductConfigurationInstanceTransfer::PRICES => [$this->priceWithBlankVolumePrice()],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, $this->expectedVolumePriceViolations());
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenABlankVolumePriceWhenPatchItemThenEveryVolumePriceFieldIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([
            ProductConfigurationInstanceTransfer::PRICES => [$this->priceWithBlankVolumePrice()],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, $this->expectedVolumePriceViolations());
    }

    /**
     * @return array<string, mixed>
     */
    protected function blankTextLeaves(): array
    {
        return [
            ProductConfigurationInstanceTransfer::DISPLAY_DATA => static::BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATION => static::BLANK,
            ProductConfigurationInstanceTransfer::CONFIGURATOR_KEY => static::BLANK,
        ];
    }

    /**
     * A price whose every own field is blank: the amounts additionally trip their type and bound
     * rules, and the nested currency object carries its own three.
     *
     * @return array<string, mixed>
     */
    protected function blankPrice(): array
    {
        return [
            static::PRICE_KEY_PRICE_TYPE_NAME => static::BLANK,
            static::PRICE_KEY_NET_AMOUNT => static::BLANK,
            static::PRICE_KEY_GROSS_AMOUNT => static::BLANK,
            static::PRICE_KEY_CURRENCY => [
                static::CURRENCY_KEY_CODE => static::BLANK,
                static::CURRENCY_KEY_NAME => static::BLANK,
                static::CURRENCY_KEY_SYMBOL => static::BLANK,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function priceWithBlankVolumePrice(): array
    {
        // Blank rather than non-numeric: a blank amount trips the type rule and the lower bound
        // together, where a non-numeric one only ever reaches the type rule.
        return $this->validPrice() + [
            static::PRICE_KEY_VOLUME_PRICES => [[
                static::PRICE_KEY_NET_AMOUNT => static::BLANK,
                static::PRICE_KEY_GROSS_AMOUNT => static::BLANK,
                static::VOLUME_PRICE_KEY_QUANTITY => static::BLANK,
            ]],
        ];
    }

    /**
     * The first price carries the index because the rules sit behind an `All` over the collection.
     *
     * @return array<string, array<string>>
     */
    protected function expectedPriceViolations(): array
    {
        return [
            'prices.0.priceTypeName' => [static::MESSAGE_NOT_BLANK],
            'prices.0.netAmount' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.grossAmount' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.currency.code' => [static::MESSAGE_NOT_BLANK],
            'prices.0.currency.name' => [static::MESSAGE_NOT_BLANK],
            'prices.0.currency.symbol' => [static::MESSAGE_NOT_BLANK],
        ];
    }

    /**
     * @return array<string, array<string>>
     */
    protected function expectedVolumePriceViolations(): array
    {
        return [
            'prices.0.volumePrices.0.netAmount' => [
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.volumePrices.0.grossAmount' => [
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.volumePrices.0.quantity' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validPrice(): array
    {
        return [
            static::PRICE_KEY_PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            static::PRICE_KEY_NET_AMOUNT => static::PRICE_NET_AMOUNT,
            static::PRICE_KEY_GROSS_AMOUNT => static::PRICE_GROSS_AMOUNT,
            static::PRICE_KEY_CURRENCY => [
                static::CURRENCY_KEY_CODE => static::CURRENCY_CODE,
                static::CURRENCY_KEY_NAME => static::CURRENCY_NAME,
                static::CURRENCY_KEY_SYMBOL => static::CURRENCY_SYMBOL,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validInstance(): array
    {
        return [
            ProductConfigurationInstanceTransfer::DISPLAY_DATA => static::EMPTY_JSON_OBJECT,
            ProductConfigurationInstanceTransfer::CONFIGURATION => static::EMPTY_JSON_OBJECT,
            ProductConfigurationInstanceTransfer::CONFIGURATOR_KEY => static::CONFIGURATOR_KEY,
            ProductConfigurationInstanceTransfer::IS_COMPLETE => true,
            ProductConfigurationInstanceTransfer::AVAILABLE_QUANTITY => static::AVAILABLE_QUANTITY,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function withoutLeaf(string $leaf): array
    {
        $instance = $this->validInstance();
        unset($instance[$leaf]);

        return $instance;
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected function instanceWith(array $overrides): array
    {
        return array_merge($this->validInstance(), $overrides);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    protected function postConfigurableItem(array $overrides): Response
    {
        return $this->postConfigurableItemWithInstance($this->instanceWith($overrides));
    }

    /**
     * Takes the configuration instance whole, for the scenarios that remove a leaf rather than
     * override one.
     *
     * @param array<string, mixed> $instance
     */
    protected function postConfigurableItemWithInstance(array $instance): Response
    {
        [$shoppingListTransfer, $sku] = $this->arrangeConfigurableProductForAuthenticatedCompanyUser();

        return $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [ShoppingListItemTransfer::SKU => $sku, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY, ShoppingListItemTransfer::PRODUCT_CONFIGURATION_INSTANCE => $instance]);
    }

    /**
     * PATCH addresses a persisted item, so the scenario first creates a valid configurable one and
     * only then submits the malformed instance.
     *
     * @param array<string, mixed> $overrides
     */
    protected function patchConfigurableItem(array $overrides): Response
    {
        return $this->patchConfigurableItemWithInstance($this->instanceWith($overrides));
    }

    /**
     * Takes the configuration instance whole, for the scenarios that remove a leaf rather than
     * override one.
     *
     * @param array<string, mixed> $instance
     */
    protected function patchConfigurableItemWithInstance(array $instance): Response
    {
        [$shoppingListTransfer, $sku] = $this->arrangeConfigurableProductForAuthenticatedCompanyUser();

        $createResponse = $this->tester->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [ShoppingListItemTransfer::SKU => $sku, ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY, ShoppingListItemTransfer::PRODUCT_CONFIGURATION_INSTANCE => $this->validInstance()]);
        $this->assertRespondsWithStatus($createResponse, Response::HTTP_CREATED);

        $itemUuid = $this->decodeJsonApi($createResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID];

        return $this->tester->patchShoppingListItem($shoppingListTransfer->getUuidOrFail(), $itemUuid, [ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY_UPDATED, ShoppingListItemTransfer::PRODUCT_CONFIGURATION_INSTANCE => $instance]);
    }

    /**
     * The pre-add checker rejects a `productConfigurationInstance` for a SKU that carries no
     * configuration row, so the fixture persists one.
     *
     * @return array{\Generated\Shared\Transfer\ShoppingListTransfer, string}
     */
    protected function arrangeConfigurableProductForAuthenticatedCompanyUser(): array
    {
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->tester->haveShoppingListOwnedBy($companyUserTransfer);

        $productConcreteTransfer = $this->tester->haveFullProduct([ProductConcreteTransfer::IS_ACTIVE => true]);
        $this->tester->haveProductConfigurationTransferPersisted([
            ProductConfigurationTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductConfigurationTransfer::CONFIGURATOR_KEY => static::CONFIGURATOR_KEY,
        ]);

        $this->tester->authenticateAsCompanyUser($companyUserTransfer);

        return [$shoppingListTransfer, $productConcreteTransfer->getSkuOrFail()];
    }
}
