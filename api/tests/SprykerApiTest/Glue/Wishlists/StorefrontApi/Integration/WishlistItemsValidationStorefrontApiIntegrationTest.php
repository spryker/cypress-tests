<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductConfigurationTransfer;
use Generated\Shared\Transfer\WishlistItemTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the `productConfigurationInstance` value object on wishlist-items,
 * exercised against both operations whose groups activate it.
 *
 * These rules reach the generated value-object class through the `Assert\Valid` cascade on the
 * parent property, so each one is addressed by its dotted path. Assertions match the response
 * `detail` exactly rather than searching the body: a substring check cannot tell a real leaf
 * violation from the single object-level error the API answers when a whole nested object fails to
 * denormalize, and telling those apart is the point of covering the leaves at all.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistItemsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class WishlistItemsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string RESOURCE = 'wishlist-items';

    protected const string URI_COLLECTION = '/wishlists/{wishlistUuid}/wishlist-items';

    protected const string URI_ITEM = '/wishlists/{wishlistUuid}/wishlist-items/{uuid}';

    protected const string PATH_INSTANCE = 'productConfigurationInstance';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_FIELD_MISSING = 'This field is missing.';

    protected const string MESSAGE_TYPE_BOOLEAN = 'This value should be of type boolean.';

    protected const string MESSAGE_TYPE_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_GREATER_THAN_OR_EQUAL_ZERO = 'This value should be greater than or equal to 0.';

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const int PRICE_NET_AMOUNT = 100;

    protected const int PRICE_GROSS_AMOUNT = 120;

    protected const string CURRENCY_CODE = 'EUR';

    protected const string CURRENCY_NAME = 'Euro';

    protected const string CURRENCY_SYMBOL = '€';

    protected const string BLANK = '';

    protected const string NON_NUMERIC = 'abc';

    protected const string NON_BOOLEAN = 'yes';

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    public function testGivenBlankTextLeavesWhenPostItemThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem($this->blankTextLeaves());

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
            'displayData' => static::MESSAGE_NOT_BLANK,
            'configuration' => static::MESSAGE_NOT_BLANK,
            'configuratorKey' => static::MESSAGE_NOT_BLANK,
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
            'displayData' => static::MESSAGE_NOT_BLANK,
            'configuration' => static::MESSAGE_NOT_BLANK,
            'configuratorKey' => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenAnAbsentIsCompleteWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItemWithInstance($this->withoutLeaf(WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE));

        // Assert — the schema overrides the NotNull message, so an absent leaf reads as missing.
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['isComplete' => static::MESSAGE_FIELD_MISSING]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenAnAbsentIsCompleteWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItemWithInstance($this->withoutLeaf(WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE));

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['isComplete' => static::MESSAGE_FIELD_MISSING]);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'Type')]
    public function testGivenANonBooleanIsCompleteWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem([WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE => static::NON_BOOLEAN]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['isComplete' => static::MESSAGE_TYPE_BOOLEAN]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.isComplete', 'Type')]
    public function testGivenANonBooleanIsCompleteWhenPatchItemThenItIsRejected(): void
    {
        // Act — the update is write-only, so the leaf is assigned through the generated object's
        // typed setter, where PHP's weak mode would turn any non-empty string into `true`.
        $response = $this->patchConfigurableItem([WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE => static::NON_BOOLEAN]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['isComplete' => static::MESSAGE_TYPE_BOOLEAN]);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPostItemThenItIsRejected(): void
    {
        // Act — null rather than 0: the leaf is a nullable int and 0 passes NotBlank here.
        $response = $this->postConfigurableItem([WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => null]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['availableQuantity' => static::MESSAGE_NOT_BLANK]);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => null]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_INSTANCE, ['availableQuantity' => static::MESSAGE_NOT_BLANK]);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'Type')]
    public function testGivenANonNumericAvailableQuantityWhenPostItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem([
            WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => static::NON_NUMERIC,
        ]);

        // Assert
        $this->assertUnprefixedNestedViolation($response, 'availableQuantity', static::MESSAGE_TYPE_NUMERIC);
    }

    #[CoversApiOperation('PATCH', self::URI_ITEM, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.availableQuantity', 'Type')]
    public function testGivenANonNumericAvailableQuantityWhenPatchItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchConfigurableItem([
            WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => static::NON_NUMERIC,
        ]);

        // Assert
        $this->assertUnprefixedNestedViolation($response, 'availableQuantity', static::MESSAGE_TYPE_NUMERIC);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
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
        $response = $this->postConfigurableItem(['prices' => [$this->blankPrice()]]);

        // Assert
        $this->assertPriceViolations($response);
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
        $response = $this->patchConfigurableItem(['prices' => [$this->blankPrice()]]);

        // Assert
        $this->assertPriceViolations($response);
    }

    #[CoversApiOperation('POST', self::URI_COLLECTION, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenABlankVolumePriceWhenPostItemThenEveryVolumePriceFieldIsRejected(): void
    {
        // Act
        $response = $this->postConfigurableItem(['prices' => [$this->priceWithBlankVolumePrice()]]);

        // Assert
        $this->assertVolumePriceViolations($response);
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
        $response = $this->patchConfigurableItem(['prices' => [$this->priceWithBlankVolumePrice()]]);

        // Assert
        $this->assertVolumePriceViolations($response);
    }

    /**
     * @return array<string, mixed>
     */
    protected function blankTextLeaves(): array
    {
        return [
            WishlistApiTestHelper::CONFIG_KEY_DISPLAY_DATA => static::BLANK,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATION => static::BLANK,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATOR_KEY => static::BLANK,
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
            'priceTypeName' => static::BLANK,
            'netAmount' => static::BLANK,
            'grossAmount' => static::BLANK,
            'currency' => ['code' => static::BLANK, 'name' => static::BLANK, 'symbol' => static::BLANK],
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
            'volumePrices' => [[
                'netAmount' => static::BLANK,
                'grossAmount' => static::BLANK,
                'quantity' => static::BLANK,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validPrice(): array
    {
        return [
            'priceTypeName' => static::PRICE_TYPE_NAME,
            'netAmount' => static::PRICE_NET_AMOUNT,
            'grossAmount' => static::PRICE_GROSS_AMOUNT,
            'currency' => [
                'code' => static::CURRENCY_CODE,
                'name' => static::CURRENCY_NAME,
                'symbol' => static::CURRENCY_SYMBOL,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validInstance(): array
    {
        return [
            WishlistApiTestHelper::CONFIG_KEY_DISPLAY_DATA => WishlistApiTestHelper::BODY_EMPTY_JSON_OBJECT,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATION => WishlistApiTestHelper::BODY_EMPTY_JSON_OBJECT,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATOR_KEY => WishlistApiTestHelper::CONFIGURATOR_KEY,
            WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE => true,
            WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => WishlistApiTestHelper::ITEM_QUANTITY_AVAILABLE,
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
        $sku = $this->haveConfigurableProductSku();
        $wishlistTransfer = $this->arrangeWishlist();

        return $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody($sku, $instance),
        );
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
        $sku = $this->haveConfigurableProductSku();
        $wishlistTransfer = $this->arrangeWishlist();

        $createResponse = $this->tester->handleApiRequest(
            'POST',
            $this->itemCollectionUri($wishlistTransfer),
            $this->encodeItemBody($sku, $this->validInstance()),
        );
        $this->assertRespondsWithStatus($createResponse, Response::HTTP_CREATED);

        return $this->tester->handleApiRequest(
            'PATCH',
            $this->itemCollectionUri($wishlistTransfer) . '/' . $sku,
            $this->encodeItemBody($sku, $instance, $sku),
        );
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
     * A blank price trips every own field's rule at once, and the nested currency object carries
     * its own three. The first price carries the index because the rules sit behind an `All`.
     */
    protected function assertPriceViolations(Response $response): void
    {
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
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
        ]);
    }

    protected function assertVolumePriceViolations(Response $response): void
    {
        $this->assertNestedViolations($response, static::PATH_INSTANCE, [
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
        ]);
    }

    protected function arrangeWishlist(): WishlistTransfer
    {
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_ITEMS_LIST,
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return $wishlistTransfer;
    }

    /**
     * The pre-add checker rejects a `productConfigurationInstance` for a SKU that carries no
     * configuration row, so the fixture persists one.
     */
    protected function haveConfigurableProductSku(): string
    {
        $productConcreteTransfer = $this->tester->haveProduct();

        $this->tester->haveProductConfigurationTransferPersisted([
            ProductConfigurationTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductConfigurationTransfer::CONFIGURATOR_KEY => WishlistApiTestHelper::CONFIGURATOR_KEY,
        ]);

        return $productConcreteTransfer->getSkuOrFail();
    }

    protected function itemCollectionUri(WishlistTransfer $wishlistTransfer): string
    {
        return '/wishlists/' . $wishlistTransfer->getUuid() . '/wishlist-items';
    }

    /**
     * @param array<string, mixed> $productConfigurationInstance
     */
    protected function encodeItemBody(string $sku, array $productConfigurationInstance, ?string $itemUuid = null): string
    {
        $data = [
            static::JSON_API_KEY_TYPE => WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
            static::JSON_API_KEY_ATTRIBUTES => [
                WishlistItemTransfer::SKU => $sku,
                WishlistApiTestHelper::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $productConfigurationInstance,
            ],
        ];

        if ($itemUuid !== null) {
            $data[static::JSON_API_KEY_ID] = $itemUuid;
        }

        return (string)json_encode([static::JSON_API_KEY_DATA => $data]);
    }
}
