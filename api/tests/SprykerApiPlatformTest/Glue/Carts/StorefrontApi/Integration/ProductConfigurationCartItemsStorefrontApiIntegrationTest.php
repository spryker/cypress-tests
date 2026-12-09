<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartItemCalculationsTransfer;
use Generated\Shared\Transfer\RestCartItemProductConfigurationInstanceAttributesTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartItemsProductOptionTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * What a product configuration changes about the cart-items resource, beyond the request shape the
 * validation suite next door covers: which stored configuration an update leaves behind, and what
 * makes two items of the same product distinct.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group ProductConfigurationCartItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductConfigurationCartItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use CartItemShapeAssertionsTrait;
    use JsonApiResponseAssertionsTrait;

    protected const string CONFIGURATION_OTHER = '{"time_of_day":"4"}';

    protected const string CONFIGURATION_SUBMITTED = '{"time_of_day":"2"}';

    protected const string DISPLAY_DATA_OTHER = '{"Preferred time of the day":"Evening"}';

    protected const string DISPLAY_DATA_SUBMITTED = '{"Preferred time of the day":"Afternoon"}';

    protected const string ATTRIBUTE_PRICES = 'prices';

    protected const int QUANTITY_ONE = 1;

    protected const int QUANTITY_UPDATED = 3;

    protected CartsApiIntegrationTester $tester;

    /**
     * A quantity update re-runs the cart calculation, and what an item of a configurable product
     * costs comes off the configuration rather than off the product:
     * {@see \Spryker\Zed\ProductConfigurationCart\Communication\Plugin\PriceCartConnector\ProductConfigurationPriceProductExpanderPlugin::expandPriceProductTransfers()}
     * adds the submitted prices under a dimension keyed by the configuration hash. The two prices
     * and the two configurations are deliberately distinct here, so an item recalculated against
     * the product's price or re-defaulted out of storage is visible rather than coincidentally
     * right.
     */
    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConfigurableCartItemWhenPatchItsQuantityThenItsConfigurationAndItsPriceSurvive(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productWithOption = $this->tester->arrangeConfigurableProductWithOption();
        $sku = $productWithOption['sku'];
        [$cartUuid, $groupKey] = $this->arrangeCartWithConfigurableItem($sku, $productWithOption['optionValueSku']);

        // Act
        $response = $this->tester->patchCartItem($cartUuid, $groupKey, [RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_UPDATED]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertCount(1, $itemResources, 'The update left the cart with more than the item it changed.');
        $this->assertSame(
            $groupKey,
            $itemResources[0][static::JSON_API_KEY_ID],
            'The update moved the item to another group key.',
        );

        $attributes = $itemResources[0][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(static::QUANTITY_UPDATED, $attributes[RestCartItemsAttributesTransfer::QUANTITY]);

        $productConfigurationInstance = $this->tester->readProductConfigurationInstance($itemResources[0]);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
        $this->assertSame(
            static::DISPLAY_DATA_SUBMITTED,
            $productConfigurationInstance[RestCartItemProductConfigurationInstanceAttributesTransfer::DISPLAY_DATA],
        );

        $calculations = $attributes[RestCartItemsAttributesTransfer::CALCULATIONS];
        $this->assertSame($this->tester->configuredUnitPrice(), $calculations[RestCartItemCalculationsTransfer::UNIT_PRICE]);
        $this->assertSame(
            $this->tester->configuredUnitPrice() * static::QUANTITY_UPDATED,
            $calculations[RestCartItemCalculationsTransfer::SUM_PRICE],
        );
        $this->assertCartItemShapeIsRecorded(
            $response,
            CartsRestApiConfig::RESOURCE_CART_ITEMS,
            $sku,
            $this->readAbstractSku($itemResources[0]),
            static::QUANTITY_UPDATED,
            $productWithOption,
        );
    }

    /**
     * @param array<string, mixed> $itemResource
     */
    protected function readAbstractSku(array $itemResource): string
    {
        return (string)$itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::ABSTRACT_SKU];
    }

    /**
     * The add itself, on an empty cart, so the one item the response includes is unambiguously the
     * one that was posted.
     */
    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAConfigurableProductWhenPostItToAnEmptyCartThenTheItemCarriesTheSubmittedConfiguration(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $productWithOption = $this->tester->arrangeConfigurableProductWithOption();
        $sku = $productWithOption['sku'];
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->postConfigurableCartItem($cartUuid, $sku, $this->tester->buildProductConfigurationInstanceAttributes(static::CONFIGURATION_SUBMITTED, static::DISPLAY_DATA_SUBMITTED), $productWithOption['optionValueSku']);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
        $this->assertCartItemShapeIsRecorded(
            $response,
            CartsRestApiConfig::RESOURCE_CART_ITEMS,
            $sku,
            $this->readAbstractSku($itemResources[0]),
            static::QUANTITY_ONE,
            $productWithOption,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    public function testGivenAConfigurationInstanceWithNullPricesWhenPostItThenTheItemCarriesTheSubmittedConfiguration(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $sku = $this->tester->arrangeConfigurableProduct();
        $cartUuid = $this->tester->arrangeCart();

        $productConfigurationInstance = $this->tester->buildProductConfigurationInstanceAttributes(static::CONFIGURATION_SUBMITTED, static::DISPLAY_DATA_SUBMITTED);
        $productConfigurationInstance[static::ATTRIBUTE_PRICES] = null;

        // Act
        $response = $this->postConfigurableCartItem($cartUuid, $sku, $productConfigurationInstance);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
    }

    /**
     * Two items of the same product are the same line only when their configuration is:
     * {@see \Spryker\Zed\ProductConfigurationCart\Business\Expander\ProductConfigurationGroupKeyItemExpander::buildProductConfigurationGroupKey()}
     * appends a hash of the instance to the group key the cart merges on.
     */
    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    public function testGivenAConfigurableCartItemWhenPostTheSameProductWithAnotherConfigurationThenBothAreSeparateItems(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $sku = $this->tester->arrangeConfigurableProduct();
        [$cartUuid, $groupKey] = $this->arrangeCartWithConfigurableItem($sku);

        // Act
        $response = $this->postConfigurableCartItem(
            $cartUuid,
            $sku,
            $this->tester->buildProductConfigurationInstanceAttributes(static::CONFIGURATION_OTHER, static::DISPLAY_DATA_OTHER),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_CART_ITEMS);
        $this->assertCount(2, $itemResources, 'The second configuration was merged into the first item.');

        $configurations = array_map(
            fn (array $itemResource): string => $this->tester->readConfiguration($itemResource),
            $itemResources,
        );
        $this->assertEqualsCanonicalizing([static::CONFIGURATION_SUBMITTED, static::CONFIGURATION_OTHER], $configurations);

        $groupKeys = array_column($itemResources, static::JSON_API_KEY_ID);
        $this->assertContains($groupKey, $groupKeys);
        $this->assertCount(2, array_unique($groupKeys));
    }

    /**
     * @return array{0: string, 1: string} The cart uuid and the group key of the configurable item.
     */
    protected function arrangeCartWithConfigurableItem(string $sku, ?string $optionValueSku = null): array
    {
        $cartUuid = $this->tester->arrangeCart();
        $response = $this->postConfigurableCartItem($cartUuid, $sku, $this->tester->buildProductConfigurationInstanceAttributes(static::CONFIGURATION_SUBMITTED, static::DISPLAY_DATA_SUBMITTED), $optionValueSku);

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return [$cartUuid, $this->readIncludedResourceId($response, CartsRestApiConfig::RESOURCE_CART_ITEMS)];
    }

    /**
     * @param array<string, mixed> $productConfigurationInstanceAttributes
     */
    protected function postConfigurableCartItem(
        string $cartUuid,
        string $sku,
        array $productConfigurationInstanceAttributes,
        ?string $optionValueSku = null,
    ): Response {
        return $this->tester->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            RestCartItemsAttributesTransfer::PRODUCT_CONFIGURATION_INSTANCE => $productConfigurationInstanceAttributes,
            RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => $optionValueSku === null ? [] : [[RestCartItemsProductOptionTransfer::SKU => $optionValueSku]],
        ]);
    }
}
