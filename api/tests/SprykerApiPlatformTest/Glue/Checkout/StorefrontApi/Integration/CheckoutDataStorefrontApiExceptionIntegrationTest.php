<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig;
use Spryker\Glue\ServicePointsRestApi\ServicePointsRestApiConfig;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\Helper\CheckoutDataHelper;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the error surface of the checkout-data resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutDataStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutDataStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ID_CART = 'idCart';

    protected const string ATTRIBUTE_PAYMENTS = 'payments';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string UNKNOWN_SERVICE_POINT_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string ITEM_GROUP_KEY = 'any-item-group-key';

    protected CheckoutApiIntegrationTester $tester;

    /**
     * The resource accepts either a bearer token or an anonymous customer identifier; with neither
     * header the access-denied subscriber answers 400 rather than the usual 403.
     */
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_BAD_REQUEST, code: CheckoutRestApiConfig::RESPONSE_CODE_USER_IS_NOT_SPECIFIED)]
    public function testGivenNoAuthenticationHeadersWhenPostCheckoutDataThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postCheckoutData([static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CheckoutRestApiConfig::RESPONSE_CODE_USER_IS_NOT_SPECIFIED,
            CheckoutRestApiConfig::RESPONSE_DETAILS_USER_IS_NOT_SPECIFIED,
        );
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCheckoutDataThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCheckoutData([static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The single-payment rule sets 400 on its error itself, so this is not a 422.
     */
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_FORBIDDEN, code: CheckoutRestApiConfig::RESPONSE_CODE_UNAUTHORIZED_CART_ACTION)]
    public function testGivenACartSharedReadOnlyWhenPostCheckoutDataThenItRespondsForbidden(): void
    {
        // Arrange
        $sharedCart = $this->tester->arrangeCartSharedReadOnlyWithAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->postCheckoutData([static::ATTRIBUTE_ID_CART => $sharedCart[CheckoutDataHelper::KEY_CART_UUID]]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CheckoutRestApiConfig::RESPONSE_CODE_UNAUTHORIZED_CART_ACTION,
            CheckoutRestApiConfig::RESPONSE_DETAILS_UNAUTHORIZED_CART_ACTION,
        );
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_BAD_REQUEST, code: CheckoutRestApiConfig::RESPONSE_CODE_MULTIPLE_PAYMENTS_NOT_ALLOWED)]
    public function testGivenTwoPaymentsWhenPostCheckoutDataThenItRespondsBadRequest(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();
        $attributes = $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer);
        $attributes[static::ATTRIBUTE_PAYMENTS] = array_merge($this->tester->buildPaymentAttributes(), $this->tester->buildPaymentAttributes());

        // Act
        $response = $this->tester->postCheckoutData($attributes);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CheckoutRestApiConfig::RESPONSE_CODE_MULTIPLE_PAYMENTS_NOT_ALLOWED,
            CheckoutRestApiConfig::RESPONSE_DETAILS_MULTIPLE_PAYMENTS_NOT_ALLOWED,
        );
    }

    /**
     * The service point exists nowhere, and without a pickup shipment method the shipment-type rule
     * stays silent, so the unavailability is the one error.
     */
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ServicePointsRestApiConfig::RESPONSE_CODE_SERVICE_POINT_IS_UNAVAILABLE)]
    public function testGivenAnUnknownServicePointWhenPostCheckoutDataThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutData(
            [static::ATTRIBUTE_ID_CART => $cartUuid]
            + $this->tester->buildServicePointAttributes([[static::UNKNOWN_SERVICE_POINT_UUID, [static::ITEM_GROUP_KEY]]]),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ServicePointsRestApiConfig::RESPONSE_CODE_SERVICE_POINT_IS_UNAVAILABLE,
            ServicePointsRestApiConfig::RESPONSE_DETAILS_SERVICE_POINT_IS_UNAVAILABLE,
        );
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: ServicePointsRestApiConfig::RESPONSE_CODE_SERVICE_POINT_ITEM_IS_DUPLICATED)]
    public function testGivenOneItemAssignedToTwoServicePointsWhenPostCheckoutDataThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [
            CheckoutDataHelper::KEY_CART_UUID => $cartUuid,
            CheckoutDataHelper::KEY_ITEM_GROUP_KEY => $itemGroupKey,
        ] = $this->tester->arrangeCheckoutReadyCartWithItemGroupKey();
        $servicePointUuid = $this->tester->arrangePublishedServicePointWithAddress()->getUuidOrFail();

        // Act
        $response = $this->tester->postCheckoutData(
            [static::ATTRIBUTE_ID_CART => $cartUuid]
            + $this->tester->buildServicePointAttributes([
                [$servicePointUuid, [$itemGroupKey]],
                [$servicePointUuid, [$itemGroupKey]],
            ]),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ServicePointsRestApiConfig::RESPONSE_CODE_SERVICE_POINT_ITEM_IS_DUPLICATED,
            ServicePointsRestApiConfig::RESPONSE_DETAILS_SERVICE_POINT_ITEM_IS_DUPLICATED,
        );
    }
}
