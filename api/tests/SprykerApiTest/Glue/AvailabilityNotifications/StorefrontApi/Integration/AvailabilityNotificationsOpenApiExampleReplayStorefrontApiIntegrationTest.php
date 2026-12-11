<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AvailabilityNotifications\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\AvailabilityNotifications\AvailabilityNotificationsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every availability-notifications operation as the
 * customer who owns a subscription to a real product, so each read and the unsubscribe reach data.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AvailabilityNotifications
 * @group StorefrontApi
 * @group Integration
 * @group AvailabilityNotificationsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('availability-notifications')]
class AvailabilityNotificationsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_CUSTOMER_REFERENCE = 'customerReference';

    protected const string URI_VARIABLE_SUBSCRIPTION_KEY = 'subscriptionKey';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected AvailabilityNotificationsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $customerTransfer = $this->tester->haveCustomer();
        $productConcreteTransfer = $this->tester->arrangeProduct();
        $subscriptionTransfer = $this->tester->haveAvailabilityNotificationSubscription($productConcreteTransfer, $customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        return new OpenApiExampleReplayContext(
            [
                static::URI_VARIABLE_CUSTOMER_REFERENCE => $customerTransfer->getCustomerReferenceOrFail(),
                static::URI_VARIABLE_SUBSCRIPTION_KEY => $subscriptionTransfer->getSubscriptionKeyOrFail(),
            ],
            bodyAttributeOverrides: [static::ATTRIBUTE_SKU => $productConcreteTransfer->getSkuOrFail()],
        );
    }
}
