<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\OrderPayments\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\OrderPayments\OrderPaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of the order-payment operation against an updater that handles
 * the payment.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group OrderPayments
 * @group StorefrontApi
 * @group Integration
 * @group OrderPaymentsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('order-payments')]
class OrderPaymentsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected OrderPaymentsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->tester->arrangeSuccessfulOrderPaymentUpdater();

        return new OpenApiExampleReplayContext();
    }
}
