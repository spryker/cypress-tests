<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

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
 * The guest twin of {@see ProductConfigurationCartItemsStorefrontApiIntegrationTest}: the same
 * configurable product, added to and updated in a cart that belongs to an anonymous customer id
 * rather than to an authenticated customer.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group ProductConfigurationGuestCartItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductConfigurationGuestCartItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use CartItemShapeAssertionsTrait;
    use JsonApiResponseAssertionsTrait;

    protected const string CONFIGURATION_SUBMITTED = '{"time_of_day":"2"}';

    protected const string DISPLAY_DATA_SUBMITTED = '{"Preferred time of the day":"Afternoon"}';

    protected const string ATTRIBUTE_PRICES = 'prices';

    protected const int QUANTITY_ONE = 1;

    protected const int QUANTITY_UPDATED = 3;

    protected CartsApiIntegrationTester $tester;

    /**
     * The collection-level `POST` provisions the guest cart on demand, so this is both the create
     * of the cart and the add of its first item.
     */
    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenNoGuestCartWhenPostAConfigurableItemThenTheCartIsCreatedWithTheConfiguredItem(): void
    {
        // Arrange
        $productWithOption = $this->tester->arrangeConfigurableProductWithOption();
        $sku = $productWithOption['sku'];

        // Act
        $response = $this->postConfigurableGuestCartItem('/guest-cart-items', $sku, $productWithOption['optionValueSku']);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
        $this->assertGuestCartItemShapeIsRecorded($response, $sku, $itemResources[0], static::QUANTITY_ONE, $productWithOption);
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    public function testGivenAConfigurationInstanceWithNullPricesWhenPostItThenTheItemCarriesTheSubmittedConfiguration(): void
    {
        // Arrange
        $sku = $this->tester->arrangeConfigurableProduct();

        // Act
        $response = $this->postConfigurableGuestCartItem('/guest-cart-items', $sku, productConfigurationInstanceOverride: [static::ATTRIBUTE_PRICES => null]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('productConfigurationInstance.availableQuantity', 'productConfigurationInstance.configuration', 'productConfigurationInstance.configuratorKey', 'productConfigurationInstance.displayData', 'productConfigurationInstance.isComplete', 'productConfigurationInstance.prices')]
    public function testGivenAGuestCartWhenPostAConfigurableItemToItThenTheItemCarriesTheSubmittedConfiguration(): void
    {
        // Arrange
        $productWithOption = $this->tester->arrangeConfigurableProductWithOption();
        $sku = $productWithOption['sku'];
        $cartUuid = $this->arrangeGuestCartWithConfigurableItem($sku, $productWithOption['optionValueSku'])[0];

        // Act — the same product with the same configuration merges into the one line it already has.
        $response = $this->postConfigurableGuestCartItem(
            '/guest-carts/' . $cartUuid . '/guest-cart-items',
            $sku,
            $productWithOption['optionValueSku'],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertGuestCartItemShapeIsRecorded($response, $sku, $itemResources[0], static::QUANTITY_ONE * 2, $productWithOption);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConfigurableGuestCartItemWhenPatchItsQuantityThenItsConfigurationSurvives(): void
    {
        // Arrange
        $productWithOption = $this->tester->arrangeConfigurableProductWithOption();
        $sku = $productWithOption['sku'];
        [$cartUuid, $groupKey] = $this->arrangeGuestCartWithConfigurableItem($sku, $productWithOption['optionValueSku']);

        // Act
        $response = $this->tester->patchGuestCartItem($cartUuid, $groupKey, [RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_UPDATED]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $itemResources = $this->findIncludedResources($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS);
        $this->assertCount(1, $itemResources);
        $this->assertSame($groupKey, $itemResources[0][static::JSON_API_KEY_ID]);
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $this->tester->readConfiguration($itemResources[0]));
        $this->assertGuestCartItemShapeIsRecorded($response, $sku, $itemResources[0], static::QUANTITY_UPDATED, $productWithOption);
    }

    /**
     * @param array<string, mixed> $itemResource
     * @param array{sku: string, optionValueSku: string, optionPrice: int}|array|null $expectedOption
     */
    protected function assertGuestCartItemShapeIsRecorded(
        Response $response,
        string $sku,
        array $itemResource,
        int $quantity,
        ?array $expectedOption = null,
    ): void {
        $this->assertCartItemShapeIsRecorded(
            $response,
            CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS,
            $sku,
            (string)$itemResource[static::JSON_API_KEY_ATTRIBUTES][RestCartItemsAttributesTransfer::ABSTRACT_SKU],
            $quantity,
            $expectedOption,
        );
    }

    /**
     * @return array{0: string, 1: string} The guest cart uuid and the group key of the configured item.
     */
    protected function arrangeGuestCartWithConfigurableItem(string $sku, ?string $optionValueSku = null): array
    {
        $response = $this->postConfigurableGuestCartItem('/guest-cart-items', $sku, $optionValueSku);

        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return [
            (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
            $this->readIncludedResourceId($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
        ];
    }

    /**
     * @param array<string, mixed> $productConfigurationInstanceOverride
     */
    protected function postConfigurableGuestCartItem(
        string $uri,
        string $sku,
        ?string $optionValueSku = null,
        array $productConfigurationInstanceOverride = [],
    ): Response {
        return $this->tester->handleApiRequest(
            'POST',
            $uri,
            $this->tester->encodeGuestCartItemBody([
                RestCartItemsAttributesTransfer::SKU => $sku,
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
                RestCartItemsAttributesTransfer::PRODUCT_CONFIGURATION_INSTANCE => $productConfigurationInstanceOverride
                    + $this->tester->buildProductConfigurationInstanceAttributes(static::CONFIGURATION_SUBMITTED, static::DISPLAY_DATA_SUBMITTED),
                RestCartItemsAttributesTransfer::PRODUCT_OPTIONS => $optionValueSku === null ? [] : [[RestCartItemsProductOptionTransfer::SKU => $optionValueSku]],
            ]),
            $this->tester->getAnonymousCustomerHeaders(),
        );
    }
}
