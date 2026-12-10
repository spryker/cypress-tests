<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every agent operation against an authenticated agent, an
 * in-progress quote request and a published company user, so the example reaches them instead of
 * stopping at an unknown reference. The token requests are sent with the agent's real credentials
 * and a real customer reference - of a customer without a company user, whose impersonation stores
 * the company permissions in Redis, which this lane runs without.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('agent-access-tokens', 'agent-customer-impersonation-access-tokens', 'agent-customer-search', 'agent-quote-requests', 'agent-quote-request-cancel', 'agent-quote-request-revise', 'agent-quote-request-send-to-customer')]
class AgentsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    /**
     * @uses \SprykerTest\Glue\AgentAuthRestApi\Helper\AgentDataHelper::AGENT_PASSWORD
     */
    protected const string AGENT_PASSWORD = '$SecureAgentP@ssw0rd123#';

    protected const string URI_AGENT_ACCESS_TOKENS = '/agent-access-tokens';

    protected const string URI_AGENT_CUSTOMER_IMPERSONATION_ACCESS_TOKENS = '/agent-customer-impersonation-access-tokens';

    protected const string URI_AGENT_QUOTE_REQUESTS = '/agent-quote-requests';

    protected const string ATTRIBUTE_USERNAME = 'username';

    protected const string ATTRIBUTE_PASSWORD = 'password';

    protected const string ATTRIBUTE_CUSTOMER_REFERENCE = 'customerReference';

    protected const string ATTRIBUTE_COMPANY_USER_UUID = 'companyUserUuid';

    protected AgentsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $userTransfer = $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer);

        return new OpenApiExampleReplayContext(
            uriVariables: ['quoteRequestReference' => $quoteRequestTransfer->getQuoteRequestReferenceOrFail()],
            bodyAttributeOverrides: match ($operation->uriTemplate) {
                static::URI_AGENT_ACCESS_TOKENS => [
                    static::ATTRIBUTE_USERNAME => $userTransfer->getUsernameOrFail(),
                    static::ATTRIBUTE_PASSWORD => static::AGENT_PASSWORD,
                ],
                static::URI_AGENT_CUSTOMER_IMPERSONATION_ACCESS_TOKENS => [
                    static::ATTRIBUTE_CUSTOMER_REFERENCE => $this->tester->haveCustomer()->getCustomerReferenceOrFail(),
                ],
                static::URI_AGENT_QUOTE_REQUESTS => [static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuidOrFail()],
                default => [],
            },
        );
    }
}
