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
 * The error surface of the guest-configured-bundles resource. With no firewall on the guest half,
 * the missing anonymous-customer header takes the place of the token denials.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestConfiguredBundlesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class GuestConfiguredBundlesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO = 0;

    protected const int BUNDLE_QUANTITY_NEGATIVE = -1;

    protected const int BUNDLE_QUANTITY_UPDATED = 2;

    protected const string UNKNOWN_BUNDLE_GROUP_KEY = 'unknown-configured-bundle-group-key';

    protected const string UNKNOWN_TEMPLATE_UUID = '99999999-8888-7777-6666-555555555555';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string SKU_UNKNOWN = 'sku-that-was-never-created';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY
     */
    protected const string RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY = '109';

    /**
     * @uses \Spryker\Glue\CartsRestApi\CartsRestApiConfig::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY
     */
    protected const string EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY = 'Anonymous customer unique id is empty.';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenPostGuestConfiguredBundleThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postGuestConfiguredBundleWithoutAnonymousCustomer(
            static::UNKNOWN_CART_UUID,
            $this->buildUnknownTemplateAttributes(),
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND)]
    public function testGivenAnUnknownTemplateWhenPostGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestConfiguredBundle(
            $cartUuid,
            $this->buildUnknownTemplateAttributes(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenAQuantityOfZeroWhenPostGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestConfiguredBundle(
            $cartUuid,
            $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku, static::BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO),
        );

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-configured-bundles', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenANegativeQuantityWhenPostGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestConfiguredBundle(
            $cartUuid,
            $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku, static::BUNDLE_QUANTITY_NEGATIVE),
        );

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAGroupKeyTheGuestCartDoesNotHoldWhenPatchGuestConfiguredBundleThenItRespondsBadRequest(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchGuestConfiguredBundle(
            $cartUuid,
            static::UNKNOWN_BUNDLE_GROUP_KEY,
            static::BUNDLE_QUANTITY_UPDATED,
        );

        // Assert
        $this->assertBadRequestForUnknownConfiguredBundle($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenAQuantityOfZeroWhenPatchGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchGuestConfiguredBundle(
            $cartUuid,
            $groupKey,
            static::BUNDLE_QUANTITY_NOT_GREATER_THAN_ZERO,
        );

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_WRONG_QUANTITY)]
    public function testGivenANegativeQuantityWhenPatchGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithConfiguredBundle();

        // Act
        $response = $this->tester->patchGuestConfiguredBundle($cartUuid, $groupKey, static::BUNDLE_QUANTITY_NEGATIVE);

        // Assert
        $this->assertUnprocessableEntityForWrongQuantity($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAnonymousCustomerHeaderWhenDeleteGuestConfiguredBundleThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->deleteGuestConfiguredBundleWithoutAnonymousCustomer(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_BUNDLE_GROUP_KEY,
        );

        // Assert
        $this->assertBadRequestForEmptyAnonymousCustomerUniqueId($response);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{cartId}/guest-configured-bundles/{groupKey}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownGuestCartWhenDeleteGuestConfiguredBundleThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->deleteGuestConfiguredBundle(
            static::UNKNOWN_CART_UUID,
            static::UNKNOWN_BUNDLE_GROUP_KEY,
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_CODE_CONFIGURED_BUNDLE_VALIDATION,
            ConfigurableBundleCartsRestApiConfig::RESPONSE_DETAILS_CONFIGURED_BUNDLE_VALIDATION,
        );
    }

    /**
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

    protected function assertBadRequestForEmptyAnonymousCustomerUniqueId(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
            static::EXCEPTION_MESSAGE_ANONYMOUS_CUSTOMER_UNIQUE_ID_EMPTY,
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
