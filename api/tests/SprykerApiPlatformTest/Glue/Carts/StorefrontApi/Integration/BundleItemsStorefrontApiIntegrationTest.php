<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The bundle-items resource serves no operation of its own — it exists only as an `?include=` target
 * on carts and guest-carts. What is proven here is therefore the compound document: that a bundle the
 * cart stack exploded into component items is folded back into one bundle row and reaches the
 * response as a fully-formed JSON:API resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group BundleItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class BundleItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLE_ITEM_COUNT = 1;

    protected const string ATTRIBUTE_BUNDLE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_BUNDLE_SKU = 'sku';

    protected const string RELATIONSHIP_BUNDLE_ITEMS = 'bundle-items';

    protected const string RESOURCE_TYPE_BUNDLE_ITEMS = 'bundle-items';

    protected const int QUANTITY_ONE = 1;

    protected const string URI_BUNDLE_ITEMS = '/bundle-items';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenABundleInTheCartWhenTheCartIsRequestedWithTheBundleItemsIncludeThenTheBundleIsInTheCompoundDocument(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $bundleFixture = $this->tester->arrangeCartWithProductBundle();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithBundleItemsUri($bundleFixture['cartUuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $includedBundleItems = $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_BUNDLE_ITEMS);

        $this->assertCount(static::BUNDLE_ITEM_COUNT, $includedBundleItems, (string)$response->getContent());

        $bundleItem = current($includedBundleItems);
        $attributes = $bundleItem[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($bundleFixture['bundleSku'], $attributes[static::ATTRIBUTE_BUNDLE_SKU]);
        $this->assertSame(static::QUANTITY_ONE, $attributes[static::ATTRIBUTE_BUNDLE_QUANTITY]);
        $this->assertSame(
            static::DEFAULT_BASE_URL . static::URI_BUNDLE_ITEMS . '/' . $bundleItem[static::JSON_API_KEY_ID],
            $bundleItem[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenABundleInTheCartWhenTheCartIsRequestedWithTheBundleItemsIncludeThenTheCartLinksToTheBundle(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $bundleFixture = $this->tester->arrangeCartWithProductBundle();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithBundleItemsUri($bundleFixture['cartUuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $cart = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $relationship = $cart[static::JSON_API_KEY_RELATIONSHIPS][static::RELATIONSHIP_BUNDLE_ITEMS][static::JSON_API_KEY_DATA];
        $includedBundleItems = $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_BUNDLE_ITEMS);

        $this->assertCount(static::BUNDLE_ITEM_COUNT, $relationship);
        $this->assertArrayHasKey($relationship[0][static::JSON_API_KEY_ID], $includedBundleItems);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAPlainItemInTheCartWhenTheCartIsRequestedWithTheBundleItemsIncludeThenTheCompoundDocumentCarriesNoBundles(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithBundleItemsUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_BUNDLE_ITEMS));
    }

    protected function buildCartWithBundleItemsUri(string $cartUuid): string
    {
        return sprintf('/carts/%s?include=%s', $cartUuid, static::RELATIONSHIP_BUNDLE_ITEMS);
    }
}
