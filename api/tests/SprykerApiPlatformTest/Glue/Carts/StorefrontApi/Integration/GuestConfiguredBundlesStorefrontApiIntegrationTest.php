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
 * Full-layer integration for the guest-configured-bundles resource. The guest half authenticates by
 * the anonymous-customer header rather than a token, and answers with the guest cart.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestConfiguredBundlesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestConfiguredBundlesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLE_QUANTITY_UPDATED = 2;

    /**
     * A whole number sent as a string, which every other integer attribute accepts as well.
     */
    protected const string BUNDLE_QUANTITY_STRINGIFIED = '1';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles')]
    #[CoversApiRequestAttributes]
    public function testGivenATemplateWhenPostGuestConfiguredBundleThenTheUpdatedGuestCartIsReturned(): void
    {
        // Arrange
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestConfiguredBundle(
            $cartUuid,
            $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
        $this->assertNotSame('', $this->tester->readConfiguredBundleGroupKey($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS));
        $this->assertSame($templateUuid, $this->tester->readConfiguredBundleTemplateUuid($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS));
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}')]
    #[CoversApiRequestAttributes]
    public function testGivenAGuestConfiguredBundleWhenPatchQuantityThenTheUpdatedGuestCartIsReturned(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchGuestConfiguredBundle(
            $cartUuid,
            $groupKey,
            static::BUNDLE_QUANTITY_UPDATED,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);

        // The cart id in the answer is what the arrange supplied; the quantity is what the PATCH
        // was for, and the write answers with the cart alone, so the cart has to be read back.
        $this->assertSame(
            static::BUNDLE_QUANTITY_UPDATED,
            $this->tester->readConfiguredBundleQuantity(
                $this->tester->getGuestCartIncludingItems($cartUuid),
                CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS,
            ),
        );
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles')]
    public function testGivenATemplateWhenPostGuestConfiguredBundleWithAStringifiedQuantityThenTheBundleIsAdded(): void
    {
        // Arrange
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestConfiguredBundle(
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
            $this->tester->readConfiguredBundleQuantity($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}')]
    public function testGivenAGuestConfiguredBundleWhenPatchWithAStringifiedQuantityThenTheQuantityIsUpdated(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchGuestConfiguredBundleWithAttributes(
            $cartUuid,
            $groupKey,
            [static::ATTRIBUTE_QUANTITY => static::BUNDLE_QUANTITY_STRINGIFIED],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            (int)static::BUNDLE_QUANTITY_STRINGIFIED,
            $this->tester->readConfiguredBundleQuantity($this->tester->getGuestCartIncludingItems($cartUuid), CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
        );
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}')]
    public function testGivenAGuestConfiguredBundleWhenDeleteThenItIsRemoved(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->deleteGuestConfiguredBundle($cartUuid, $groupKey);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);

        // A delete that answered 204 and removed nothing would leave the bundle on the cart.
        $this->assertNotContains(
            $groupKey,
            $this->tester->readConfiguredBundleGroupKeys(
                $this->tester->getGuestCartIncludingItems($cartUuid),
                CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS,
            ),
        );
    }
}
