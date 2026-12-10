<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AgentAuth\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\AgentAuthRestApi\AgentAuthRestApiConfig;
use SprykerApiTest\Glue\AgentAuth\AgentAuthRestApiTester;
use SprykerApiTest\Glue\AgentAuth\RestApi\Fixtures\AgentAccessTokensRestApiFixtures;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AgentAuth
 * @group RestApi
 * @group AgentAccessTokensRestApiCest
 * Add your own group annotations below this line
 */
class AgentAccessTokensRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\AgentAuth\RestApi\Fixtures\AgentAccessTokensRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(AgentAuthRestApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\AgentAuth\RestApi\Fixtures\AgentAccessTokensRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(AgentAccessTokensRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForExistingAgentUser(AgentAuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AgentAuthRestApiConfig::RESOURCE_AGENT_ACCESS_TOKENS, [
            'data' => [
                'type' => AgentAuthRestApiConfig::RESOURCE_AGENT_ACCESS_TOKENS,
                'attributes' => [
                    'username' => $this->fixtures->getUserTransfer()->getUsername(),
                    'password' => AgentAccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseHasAccessToken();
        $I->seeResponseHasRefreshToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForNonExistingAgentUser(AgentAuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AgentAuthRestApiConfig::RESOURCE_AGENT_ACCESS_TOKENS, [
            'data' => [
                'type' => AgentAuthRestApiConfig::RESOURCE_AGENT_ACCESS_TOKENS,
                'attributes' => [
                    'username' => 'NonExistingAgent',
                    'password' => AgentAccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
        $I->seeResponseDoesNotHaveAccessToken();
        $I->seeResponseDoesNotHaveRefreshToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }
}
