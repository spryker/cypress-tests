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
 * The type surface of the guest-configured-bundles `quantity`. A value that is not a whole number is refused
 * as a violation at `quantity`; a whole number of zero or less keeps its business code, which the
 * exception suite pins.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestConfiguredBundlesValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestConfiguredBundlesValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string BUNDLE_QUANTITY_NON_NUMERIC = 'not-a-number';

    protected const float BUNDLE_QUANTITY_FRACTIONAL = 1.5;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenANonNumericQuantityWhenPostGuestConfiguredBundleThenItIsRejected(): void
    {
        // Act - a type error on the declared integer, no longer the business code 4003.
        $response = $this->postGuestConfiguredBundle(static::BUNDLE_QUANTITY_NON_NUMERIC);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPostGuestConfiguredBundleThenItIsRejected(): void
    {
        // Act - rejected, not truncated to a whole bundle.
        $response = $this->postGuestConfiguredBundle(static::BUNDLE_QUANTITY_FRACTIONAL);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenANonNumericQuantityWhenPatchGuestConfiguredBundleThenItIsRejected(): void
    {
        // Act - a type error on the declared integer, no longer the business code 4003.
        $response = $this->patchGuestConfiguredBundle(static::BUNDLE_QUANTITY_NON_NUMERIC);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPatchGuestConfiguredBundleThenItIsRejected(): void
    {
        // Act - rejected, not truncated to a whole bundle.
        $response = $this->patchGuestConfiguredBundle(static::BUNDLE_QUANTITY_FRACTIONAL);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_QUANTITY);
    }

    protected function postGuestConfiguredBundle(string|float $quantity): Response
    {
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        return $this->tester->postGuestConfiguredBundle(
            $cartUuid,
            array_merge(
                $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku),
                [static::ATTRIBUTE_QUANTITY => $quantity],
            ),
        );
    }

    protected function patchGuestConfiguredBundle(string|float $quantity): Response
    {
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        return $this->tester->patchGuestConfiguredBundleWithAttributes($cartUuid, $groupKey, [static::ATTRIBUTE_QUANTITY => $quantity]);
    }
}
