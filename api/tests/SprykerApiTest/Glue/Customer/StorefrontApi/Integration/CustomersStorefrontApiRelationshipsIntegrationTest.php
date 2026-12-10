<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the relationships the customers resource declares: each include is
 * requested against a customer that owns one related resource, and the response has to link and
 * embed exactly that resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomersStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RELATIONSHIP_ADDRESSES = 'addresses';

    protected const string RELATIONSHIP_AVAILABILITY_NOTIFICATIONS = 'availability-notifications';

    protected const string RELATIONSHIP_WISHLISTS = 'wishlists';

    protected const array RELATIONSHIP_NAMES = [
        self::RELATIONSHIP_ADDRESSES,
        self::RELATIONSHIP_AVAILABILITY_NOTIFICATIONS,
        self::RELATIONSHIP_WISHLISTS,
    ];

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers')]
    #[CoversApiIncludes(self::RELATIONSHIP_ADDRESSES, self::RELATIONSHIP_AVAILABILITY_NOTIFICATIONS, self::RELATIONSHIP_WISHLISTS)]
    public function testGivenACustomerWithRelatedResourcesWhenGetTheCollectionWithEveryIncludeThenEachRelatedResourceIsIncludedAndLinked(): void
    {
        // Arrange
        [$customerTransfer, $relatedIds] = $this->arrangeCustomerWithRelatedResources();

        // Act
        $response = $this->tester->getCustomersIncluding(static::RELATIONSHIP_NAMES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$customerTransfer->getCustomerReference()],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
        foreach ($relatedIds as $relationshipName => $relatedId) {
            $this->assertIncludedRelationship($response, $relationshipName, [$relatedId]);
        }
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}')]
    #[CoversApiIncludes(self::RELATIONSHIP_ADDRESSES, self::RELATIONSHIP_AVAILABILITY_NOTIFICATIONS, self::RELATIONSHIP_WISHLISTS)]
    public function testGivenACustomerWithRelatedResourcesWhenGetItsProfileWithEveryIncludeThenEachRelatedResourceIsIncludedAndLinked(): void
    {
        // Arrange
        [$customerTransfer, $relatedIds] = $this->arrangeCustomerWithRelatedResources();

        // Act
        $response = $this->tester->getCustomerIncluding($customerTransfer, static::RELATIONSHIP_NAMES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $customerTransfer->getCustomerReference(),
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
        );
        foreach ($relatedIds as $relationshipName => $relatedId) {
            $this->assertIncludedRelationship($response, $relationshipName, [$relatedId]);
        }
    }

    /**
     * @return array{\Generated\Shared\Transfer\CustomerTransfer, array<string, string>}
     */
    protected function arrangeCustomerWithRelatedResources(): array
    {
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $subscriptionTransfer = $this->tester->haveAvailabilityNotificationSubscription(
            $this->tester->haveFullProduct(),
            $customerTransfer,
        );
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        $relatedIds = [
            static::RELATIONSHIP_ADDRESSES => $addressTransfer->getUuidOrFail(),
            static::RELATIONSHIP_AVAILABILITY_NOTIFICATIONS => $subscriptionTransfer->getSubscriptionKeyOrFail(),
            static::RELATIONSHIP_WISHLISTS => $wishlistTransfer->getUuidOrFail(),
        ];

        return [$customerTransfer, $relatedIds];
    }
}
