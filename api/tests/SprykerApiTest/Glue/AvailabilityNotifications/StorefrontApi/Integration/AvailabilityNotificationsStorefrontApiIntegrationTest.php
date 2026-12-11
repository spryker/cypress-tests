<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AvailabilityNotifications\StorefrontApi\Integration;

use Generated\Shared\Transfer\AvailabilityNotificationSubscriptionTransfer;
use Generated\Shared\Transfer\MailTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\AvailabilityNotifications\AvailabilityNotificationsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the availability-notifications resource: the real Zed subscription
 * facade writes the subscription over SQLite and the real firewall guards the two read surfaces.
 *
 * Subscribing mails the subscriber, so the suite enables the mail capture helper — the Glue lane
 * has no renderer to hand the real provider.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AvailabilityNotifications
 * @group StorefrontApi
 * @group Integration
 * @group AvailabilityNotificationsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AvailabilityNotificationsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \Spryker\Zed\AvailabilityNotification\Communication\Plugin\Mail\AvailabilityNotificationSubscriptionMailTypeBuilderPlugin::MAIL_TYPE
     */
    protected const string MAIL_TYPE_SUBSCRIPTION = 'AVAILABILITY_NOTIFICATION_SUBSCRIPTION_MAIL';

    protected AvailabilityNotificationsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/availability-notifications')]
    #[CoversApiRequestAttributes]
    public function testGivenAProductInStockWhenSubscribingThenItIsAcceptedWithoutABodyAndTheMailCarriesTheKey(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangeProduct();
        $email = uniqid('subscriber', true) . '@spryker.local';

        // Act
        $response = $this->tester->postAvailabilityNotification($email, $productConcreteTransfer->getSkuOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_ACCEPTED);
        $this->assertSame('', (string)$response->getContent());

        $mailSubscriptionTransfer = $this->getOnlySentSubscriptionMail()
            ->getAvailabilityNotificationSubscriptionMailDataOrFail()
            ->getAvailabilityNotificationSubscriptionOrFail();
        $this->assertSame($email, $mailSubscriptionTransfer->getEmail());
        $this->assertSame($productConcreteTransfer->getSkuOrFail(), $mailSubscriptionTransfer->getSku());
        $this->assertNotEmpty($mailSubscriptionTransfer->getSubscriptionKey());
    }

    #[CoversApiOperation('POST', '/availability-notifications')]
    public function testGivenAnExistingSubscriptionWhenSubscribingAgainThenItAnswersLikeANewSubscriptionWithoutASecondMail(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangeProduct();
        $email = uniqid('subscriber', true) . '@spryker.local';
        $firstResponse = $this->tester->postAvailabilityNotification($email, $productConcreteTransfer->getSkuOrFail());

        // Act
        $repeatedResponse = $this->tester->postAvailabilityNotification($email, $productConcreteTransfer->getSkuOrFail());

        // Assert
        $this->assertRespondsWithStatus($firstResponse, Response::HTTP_ACCEPTED);
        $this->assertRespondsWithStatus($repeatedResponse, Response::HTTP_ACCEPTED);
        $this->assertSame((string)$firstResponse->getContent(), (string)$repeatedResponse->getContent());
        $this->assertSame('', (string)$repeatedResponse->getContent());
        $this->assertCount(1, $this->findSentSubscriptionMails());
    }

    #[CoversApiOperation('POST', '/availability-notifications')]
    public function testGivenAnEmailSubscribedToOneProductWhenSubscribingToAnotherProductThenASecondMailCarriesItsOwnKey(): void
    {
        // Arrange
        $firstProductConcreteTransfer = $this->tester->arrangeProduct();
        $secondProductConcreteTransfer = $this->tester->arrangeProduct();
        $email = uniqid('subscriber', true) . '@spryker.local';
        $this->tester->postAvailabilityNotification($email, $firstProductConcreteTransfer->getSkuOrFail());

        // Act
        $response = $this->tester->postAvailabilityNotification($email, $secondProductConcreteTransfer->getSkuOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_ACCEPTED);

        $mailSubscriptionTransfers = array_map(
            static fn (MailTransfer $mailTransfer): AvailabilityNotificationSubscriptionTransfer => $mailTransfer
                ->getAvailabilityNotificationSubscriptionMailDataOrFail()
                ->getAvailabilityNotificationSubscriptionOrFail(),
            $this->findSentSubscriptionMails(),
        );
        $this->assertSame(
            [$firstProductConcreteTransfer->getSkuOrFail(), $secondProductConcreteTransfer->getSkuOrFail()],
            array_map(static fn (AvailabilityNotificationSubscriptionTransfer $subscriptionTransfer): string => $subscriptionTransfer->getSkuOrFail(), $mailSubscriptionTransfers),
        );
        $this->assertNotSame($mailSubscriptionTransfers[0]->getSubscriptionKeyOrFail(), $mailSubscriptionTransfers[1]->getSubscriptionKeyOrFail());
    }

    #[CoversApiOperation('DELETE', '/availability-notifications/{subscriptionKey}')]
    public function testGivenTheKeyFromTheSubscriptionMailWhenUnsubscribingThenItRespondsNoContent(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangeProduct();
        $this->tester->postAvailabilityNotification(uniqid('subscriber', true) . '@spryker.local', $productConcreteTransfer->getSkuOrFail());
        $subscriptionKey = $this->getSubscriptionKeyFromTheMail();

        // Act
        $response = $this->tester->handleApiRequest('DELETE', $this->tester->subscriptionUri($subscriptionKey));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('GET', '/my-availability-notifications')]
    public function testGivenACustomerSubscribedThroughTheApiWhenGetMyCollectionThenItListsTheKeyFromTheMail(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);
        $this->tester->postAvailabilityNotification($customerTransfer->getEmailOrFail(), $this->tester->arrangeProduct()->getSkuOrFail());
        $subscriptionKey = $this->getSubscriptionKeyFromTheMail();

        // Act
        $response = $this->tester->getMyAvailabilityNotifications();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$subscriptionKey],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
    }

    #[CoversApiOperation('DELETE', '/availability-notifications/{subscriptionKey}')]
    public function testGivenAnExistingSubscriptionWhenUnsubscribingThenItRespondsNoContent(): void
    {
        // Arrange
        $subscriptionTransfer = $this->tester->haveAvailabilityNotificationSubscription($this->tester->arrangeProduct());

        // Act
        $response = $this->tester->handleApiRequest(
            'DELETE',
            $this->tester->subscriptionUri((string)$subscriptionTransfer->getSubscriptionKey()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/availability-notifications')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACustomersSubscriptionWhenGetTheCustomerCollectionThenItIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $subscriptionTransfer = $this->tester->haveAvailabilityNotificationSubscription(
            $this->tester->arrangeProduct(),
            $customerTransfer,
        );
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->tester->customerCollectionUri($customerTransfer));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            [$subscriptionTransfer->getSubscriptionKey()],
            array_column($data, static::JSON_API_KEY_ID),
        );
        $this->assertResponseAttributes($response, [
            'sku' => $subscriptionTransfer->getSkuOrFail(),
            'email' => $subscriptionTransfer->getEmailOrFail(),
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => 1,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE => 1,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE => 1,
        ]);
        $this->assertResponseAttributesPresent($response, ['localeName', static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE]);
    }

    #[CoversApiOperation('GET', '/my-availability-notifications')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACustomersSubscriptionWhenGetMyCollectionThenItIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $subscriptionTransfer = $this->tester->haveAvailabilityNotificationSubscription(
            $this->tester->arrangeProduct(),
            $customerTransfer,
        );
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->getMyAvailabilityNotifications();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            [$subscriptionTransfer->getSubscriptionKey()],
            array_column($data, static::JSON_API_KEY_ID),
        );
        $this->assertResponseAttributes($response, [
            'sku' => $subscriptionTransfer->getSkuOrFail(),
            'email' => $subscriptionTransfer->getEmailOrFail(),
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => 1,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE => 1,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE => 1,
        ]);
        $this->assertResponseAttributesPresent($response, ['localeName', static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE]);
    }

    /**
     * @return array<\Generated\Shared\Transfer\MailTransfer>
     */
    protected function findSentSubscriptionMails(): array
    {
        return array_values(array_filter(
            $this->tester->getSentMails(),
            static fn (MailTransfer $mailTransfer): bool => $mailTransfer->getType() === static::MAIL_TYPE_SUBSCRIPTION,
        ));
    }

    protected function getOnlySentSubscriptionMail(): MailTransfer
    {
        $subscriptionMails = $this->findSentSubscriptionMails();
        $this->assertCount(1, $subscriptionMails);

        return $subscriptionMails[0];
    }

    protected function getSubscriptionKeyFromTheMail(): string
    {
        return $this->getOnlySentSubscriptionMail()
            ->getAvailabilityNotificationSubscriptionMailDataOrFail()
            ->getAvailabilityNotificationSubscriptionOrFail()
            ->getSubscriptionKeyOrFail();
    }
}
