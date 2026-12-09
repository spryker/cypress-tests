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
 * The bundled-items resource serves no operation of its own — it exists only as an `?include=` target
 * on bundle-items, itself an include target on carts. What is proven here is therefore the two-level
 * compound document: the cart's bundle carries its component items, and each component arrives as a
 * fully-formed JSON:API resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group BundledItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class BundledItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLED_PRODUCT_QUANTITY = 2;

    protected const int BUNDLE_ITEM_COUNT = 1;

    protected const string ATTRIBUTE_BUNDLE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_BUNDLE_SKU = 'sku';

    protected const string ATTRIBUTE_GROUP_KEY = 'groupKey';

    protected const string ATTRIBUTE_ABSTRACT_SKU = 'abstractSku';

    protected const string ATTRIBUTE_AMOUNT = 'amount';

    protected const string ATTRIBUTE_CALCULATIONS = 'calculations';

    protected const string CALCULATION_UNIT_PRICE = 'unitPrice';

    protected const string RELATIONSHIP_BUNDLE_ITEMS = 'bundle-items';

    protected const string RESOURCE_TYPE_BUNDLE_ITEMS = 'bundle-items';

    protected const string RESOURCE_TYPE_BUNDLED_ITEMS = 'bundled-items';

    protected const string RELATIONSHIP_BUNDLED_ITEMS = 'bundled-items';

    protected const string URI_BUNDLED_ITEMS = '/bundled-items';

    protected const int BUNDLED_ITEM_COUNT = 1;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenABundleInTheCartWhenTheCartIsRequestedWithTheBundledItemsIncludeThenTheComponentIsInTheCompoundDocument(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $bundleFixture = $this->tester->arrangeCartWithProductBundle();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithBundledItemsUri($bundleFixture['cartUuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $includedBundledItems = $this->tester->filterIncludedByType($document, static::RESOURCE_TYPE_BUNDLED_ITEMS);

        $this->assertCount(static::BUNDLED_ITEM_COUNT, $includedBundledItems, (string)$response->getContent());

        $bundledItem = current($includedBundledItems);
        $attributes = $bundledItem[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($bundledItem[static::JSON_API_KEY_ID], $attributes[static::ATTRIBUTE_GROUP_KEY]);
        $this->assertSame($bundleFixture['componentSku'], $attributes[static::ATTRIBUTE_BUNDLE_SKU]);
        $this->assertSame($bundleFixture['componentAbstractSku'], $attributes[static::ATTRIBUTE_ABSTRACT_SKU]);
        $this->assertSame(static::BUNDLED_PRODUCT_QUANTITY, $attributes[static::ATTRIBUTE_BUNDLE_QUANTITY]);
        $this->assertNull($attributes[static::ATTRIBUTE_AMOUNT]);

        // The bundle's price is distributed over its components, so what they add up to is what the bundle costs.
        $bundleItem = current($this->tester->filterIncludedByType($document, static::RESOURCE_TYPE_BUNDLE_ITEMS));
        $this->assertSame(
            $bundleItem[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_CALCULATIONS][static::CALCULATION_UNIT_PRICE],
            $attributes[static::ATTRIBUTE_CALCULATIONS][static::CALCULATION_UNIT_PRICE] * static::BUNDLED_PRODUCT_QUANTITY,
        );
        $this->assertSame(
            static::DEFAULT_BASE_URL . static::URI_BUNDLED_ITEMS . '/' . $bundledItem[static::JSON_API_KEY_ID],
            $bundledItem[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    /**
     * The second hop is what produces the components: asking for the parent leg alone leaves them
     * out, which is what distinguishes a genuine nested include from a bundle-items side effect.
     */
    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenABundleInTheCartWhenOnlyTheBundleItemsIncludeIsAskedForThenNoComponentsAreInTheCompoundDocument(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $bundleFixture = $this->tester->arrangeCartWithProductBundle();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf('/carts/%s?include=%s', $bundleFixture['cartUuid'], static::RELATIONSHIP_BUNDLE_ITEMS),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);

        $this->assertCount(static::BUNDLE_ITEM_COUNT, $this->tester->filterIncludedByType($document, static::RESOURCE_TYPE_BUNDLE_ITEMS));
        $this->assertSame([], $this->tester->filterIncludedByType($document, static::RESOURCE_TYPE_BUNDLED_ITEMS));
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAPlainItemInTheCartWhenTheCartIsRequestedWithTheBundledItemsIncludeThenTheCompoundDocumentCarriesNoComponents(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithBundledItemsUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [],
            $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_BUNDLED_ITEMS),
        );
    }

    /**
     * bundled-items hangs off bundle-items, so the parent leg has to be asked for as well — an
     * include path only resolves when every hop on it is in the query.
     */
    protected function buildCartWithBundledItemsUri(string $cartUuid): string
    {
        return sprintf(
            '/carts/%s?include=%s,%s',
            $cartUuid,
            static::RELATIONSHIP_BUNDLE_ITEMS,
            static::RELATIONSHIP_BUNDLED_ITEMS,
        );
    }
}
