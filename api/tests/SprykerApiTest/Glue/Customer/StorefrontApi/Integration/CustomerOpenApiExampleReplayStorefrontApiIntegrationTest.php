<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every customer-side operation as a customer who owns an
 * address, so the owner-guarded operations reach the provider and processor behind the firewall.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('customers', 'addresses', 'customer-access', 'customer-confirmation', 'customer-forgotten-password', 'customer-password', 'customer-restore-password', 'customers-confirm-registration', 'multi-factor-auth-trigger', 'multi-factor-auth-type-activate', 'multi-factor-auth-type-deactivate', 'multi-factor-auth-type-verify', 'multi-factor-auth-types')]
class CustomerOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_CUSTOMER_REFERENCE = 'customerReference';

    protected const string URI_VARIABLE_ADDRESS_UUID = 'uuid';

    protected const string URI_VARIABLE_RESTORE_PASSWORD_KEY = 'restorePasswordKey';

    protected const string UNKNOWN_RESTORE_PASSWORD_KEY = 'unknown-restore-password-key';

    protected CustomerApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        return new OpenApiExampleReplayContext([
            static::URI_VARIABLE_CUSTOMER_REFERENCE => $customerTransfer->getCustomerReferenceOrFail(),
            static::URI_VARIABLE_ADDRESS_UUID => $addressTransfer->getUuidOrFail(),
            static::URI_VARIABLE_RESTORE_PASSWORD_KEY => static::UNKNOWN_RESTORE_PASSWORD_KEY,
        ]);
    }
}
