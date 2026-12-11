<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AvailabilityNotifications\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Scenario;
use Spryker\Glue\AvailabilityNotificationsRestApi\AvailabilityNotificationsRestApiConfig;
use SprykerApiTest\Glue\AvailabilityNotifications\AvailabilityNotificationsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the availability-notifications error and validation surface.
 *
 * Subscribing and unsubscribing are deliberately unauthenticated — a shopper subscribes by email
 * without an account — so those two operations have no 401/403 to assert. The two read surfaces do.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AvailabilityNotifications
 * @group StorefrontApi
 * @group Integration
 * @group AvailabilityNotificationsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class AvailabilityNotificationsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_SKU = 'sku-that-does-not-exist';

    protected const string UNKNOWN_SUBSCRIPTION_KEY = 'subscription-key-that-does-not-exist';

    protected const string BLANK = '';

    protected const string MALFORMED_EMAIL = 'not-an-email';

    protected AvailabilityNotificationsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/availability-notifications', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenSubscribingThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->postAvailabilityNotification(uniqid('subscriber', true) . '@spryker.local', static::UNKNOWN_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            AvailabilityNotificationsRestApiConfig::RESPONSE_CODE_PRODUCT_NOT_FOUND,
            AvailabilityNotificationsRestApiConfig::RESPONSE_DETAIL_PRODUCT_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/availability-notifications', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('availability-notifications', 'email', 'NotBlank')]
    #[CoversApiValidation('availability-notifications', 'sku', 'NotBlank')]
    public function testGivenABlankEmailAndSkuWhenSubscribingThenBothAreRejected(): void
    {
        // Act
        $response = $this->tester->postAvailabilityNotification(static::BLANK, static::BLANK);

        // Assert
        $this->assertValidationFailedForAttribute($response, 'email');
        $this->assertValidationFailedForAttribute($response, 'sku');
    }

    #[CoversApiOperation('POST', '/availability-notifications', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('availability-notifications', 'email', 'Email')]
    public function testGivenAMalformedEmailWhenSubscribingThenItIsRejected(): void
    {
        // Act
        $response = $this->tester->postAvailabilityNotification(static::MALFORMED_EMAIL, $this->tester->arrangeProduct()->getSku());

        // Assert
        $this->assertValidationFailedForAttribute($response, 'email');
    }

    #[CoversApiOperation('DELETE', '/availability-notifications/{subscriptionKey}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSubscriptionKeyWhenUnsubscribingThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->tester->subscriptionUri(static::UNKNOWN_SUBSCRIPTION_KEY));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            AvailabilityNotificationsRestApiConfig::RESPONSE_CODE_SUBSCRIPTION_DOES_NOT_EXIST,
            AvailabilityNotificationsRestApiConfig::RESPONSE_DETAIL_SUBSCRIPTION_DOES_NOT_EXIST,
        );
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/availability-notifications', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenGetTheCustomerCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        $foreignCustomerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->tester->customerCollectionUri($foreignCustomerTransfer));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/availability-notifications', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetTheCustomerCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->tester->customerCollectionUri($customerTransfer));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/my-availability-notifications', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetMyCollectionThenItRespondsForbidden(): void
    {
        // Act — intentionally anonymous, so the real firewall runs.
        $response = $this->tester->getMyAvailabilityNotifications();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/my-availability-notifications', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetMyCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getMyAvailabilityNotifications();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
