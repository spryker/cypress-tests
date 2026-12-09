<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the configured-bundles resource on an authenticated cart: adding a
 * bundle assembled from a template, changing how many of it the cart holds, and removing it. Every
 * write answers with the parent cart, so the assertions follow the cart and its bundle group key.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group ConfiguredBundlesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConfiguredBundlesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLE_QUANTITY_UPDATED = 2;

    /**
     * A whole number sent as a string, which every other integer attribute accepts as well.
     */
    protected const string BUNDLE_QUANTITY_STRINGIFIED = '1';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles')]
    #[CoversApiRequestAttributes]
    public function testGivenATemplateWhenPostConfiguredBundleThenTheUpdatedCartIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postConfiguredBundle($cartUuid, $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
        $this->assertNotSame('', $this->tester->readConfiguredBundleGroupKey($response, CartsRestApiConfig::RESOURCE_CART_ITEMS));
        $this->assertSame($templateUuid, $this->tester->readConfiguredBundleTemplateUuid($response, CartsRestApiConfig::RESOURCE_CART_ITEMS));
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}')]
    #[CoversApiRequestAttributes]
    public function testGivenAConfiguredBundleWhenPatchQuantityThenTheUpdatedCartIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchConfiguredBundle($cartUuid, $groupKey, static::BUNDLE_QUANTITY_UPDATED);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);

        // The cart id in the answer is what the arrange supplied; the quantity is what the PATCH
        // was for, and the write answers with the cart alone, so the cart has to be read back.
        $this->assertSame(
            static::BUNDLE_QUANTITY_UPDATED,
            $this->tester->readConfiguredBundleQuantity(
                $this->tester->getCartIncludingItems($cartUuid),
                CartsRestApiConfig::RESOURCE_CART_ITEMS,
            ),
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles')]
    public function testGivenATemplateWhenPostConfiguredBundleWithAStringifiedQuantityThenTheBundleIsAdded(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postConfiguredBundle(
            $cartUuid,
            array_merge(
                $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku),
                [static::ATTRIBUTE_QUANTITY => static::BUNDLE_QUANTITY_STRINGIFIED],
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            (int)static::BUNDLE_QUANTITY_STRINGIFIED,
            $this->tester->readConfiguredBundleQuantity($response, CartsRestApiConfig::RESOURCE_CART_ITEMS),
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}')]
    public function testGivenAConfiguredBundleWhenPatchWithAStringifiedQuantityThenTheQuantityIsUpdated(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchConfiguredBundleWithAttributes(
            $cartUuid,
            $groupKey,
            [static::ATTRIBUTE_QUANTITY => static::BUNDLE_QUANTITY_STRINGIFIED],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            (int)static::BUNDLE_QUANTITY_STRINGIFIED,
            $this->tester->readConfiguredBundleQuantity($this->tester->getCartIncludingItems($cartUuid), CartsRestApiConfig::RESOURCE_CART_ITEMS),
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/configured-bundles/{groupKey}')]
    public function testGivenAConfiguredBundleWhenDeleteThenItIsRemoved(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->deleteConfiguredBundle($cartUuid, $groupKey);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);

        // A delete that answered 204 and removed nothing would leave the bundle on the cart.
        $this->assertNotContains(
            $groupKey,
            $this->tester->readConfiguredBundleGroupKeys(
                $this->tester->getCartIncludingItems($cartUuid),
                CartsRestApiConfig::RESOURCE_CART_ITEMS,
            ),
        );
    }
}
