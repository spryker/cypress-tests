<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every payment operation against a configured payment method,
 * with only the payment service provider's transport stubbed.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('payments', 'payment-cancellations', 'payment-customers')]
class PaymentsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string RESPONSE_KEY_IS_SUCCESSFUL = 'isSuccessful';

    protected PaymentsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->tester->arrangePaymentMethod();
        $this->tester->stubPaymentServiceProviderResponse([static::RESPONSE_KEY_IS_SUCCESSFUL => true]);

        return new OpenApiExampleReplayContext();
    }
}
