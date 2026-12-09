<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\ConfigurableBundleCartsRestApi\ConfigurableBundleCartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the configured-bundles resource: the firewall denials, the bundle the cart
 * does not hold, and the quantity and template failures the processor answers before the cart is
 * touched.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group ConfiguredBundlesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class ConfiguredBundlesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO = 0;

    protected const int BUNDLE_QUANTITY_NEGATIVE = -1;

    protected const int BUNDLE_QUANTITY_ONE = 1;

    protected const int BUNDLE_QUANTITY_UPDATED = 2;

    protected const string UNKNOWN_BUNDLE_GROUP_KEY = 'unknown-configured-bundle-group-key';

    protected const string UNKNOWN_TEMPLATE_UUID = '99999999-8888-7777-6666-555555555555';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string SKU_UNKNOWN = 'sku-that-was-never-created';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostConfiguredBundleThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postConfiguredBundle(static::UNKNOWN_CART_UUID, $this->buildUnknownTemplateAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostConfiguredBundleThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postConfiguredBundle(static::UNKNOWN_CART_UUID, $this->buildUnknownTemplateAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND)]
    public function testGivenAnUnknownTemplateWhenPostConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postConfiguredBundle($cartUuid, $this->buildUnknownTemplateAttributes());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenAQuantityOfZeroWhenPostConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postConfiguredBundle(
            $cartUuid,
            $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku, static::BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO),
        );

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenANegativeQuantityWhenPostConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postConfiguredBundle(
            $cartUuid,
            $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku, static::BUNDLE_QUANTITY_NEGATIVE),
        );

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchConfiguredBundleThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->patchConfiguredBundle(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_BUNDLE_GROUP_KEY,
            static::BUNDLE_QUANTITY_ONE,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchConfiguredBundleThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->patchConfiguredBundle(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_BUNDLE_GROUP_KEY,
            static::BUNDLE_QUANTITY_ONE,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAGroupKeyTheCartDoesNotHoldWhenPatchConfiguredBundleThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchConfiguredBundle($cartUuid, static::UNKNOWN_BUNDLE_GROUP_KEY, static::BUNDLE_QUANTITY_UPDATED);

        // Assert
        $this->assertBadRequestForUnknownConfiguredBundle($response);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenAQuantityOfZeroWhenPatchConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchConfiguredBundle($cartUuid, $groupKey, static::BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO);

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenANegativeQuantityWhenPatchConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchConfiguredBundle($cartUuid, $groupKey, static::BUNDLE_QUANTITY_NEGATIVE);

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteConfiguredBundleThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteConfiguredBundle(static::UNKNOWN_CART_UUID, static::UNKNOWN_BUNDLE_GROUP_KEY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteConfiguredBundleThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteConfiguredBundle(static::UNKNOWN_CART_UUID, static::UNKNOWN_BUNDLE_GROUP_KEY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAGroupKeyTheCartDoesNotHoldWhenDeleteConfiguredBundleThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithConfiguredBundle();

        // Act
        $response = $this->tester->deleteConfiguredBundle($cartUuid, static::UNKNOWN_BUNDLE_GROUP_KEY);

        // Assert
        $this->assertBadRequestForUnknownConfiguredBundle($response);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownCartWhenDeleteConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->deleteConfiguredBundle(static::UNKNOWN_CART_UUID, static::UNKNOWN_BUNDLE_GROUP_KEY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_VALIDATION,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURED_BUNDLE_VALIDATION,
        );
    }

    /**
     * A payload naming a template that was never created — enough to reach the template lookup
     * without arranging one, which is all the auth and template-not-found cases need.
     *
     * @return array<string, mixed>
     */
    protected function buildUnknownTemplateAttributes(): array
    {
        return $this->tester->buildConfiguredBundleAttributes(
            static::UNKNOWN_TEMPLATE_UUID,
            static::UNKNOWN_TEMPLATE_UUID,
            static::SKU_UNKNOWN,
        );
    }

    protected function assertBadRequestForUnknownConfiguredBundle(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_NOT_FOUND,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURED_BUNDLE_NOT_FOUND,
        );
    }

    protected function assertUnprocessableEntityForWrongQuantity(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURED_BUNDLE_WRONG_QUANTITY,
        );
    }
}
