<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Generated\Shared\Transfer\UserTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Client\SecurityBlockerBackoffice\SecurityBlockerBackofficeConfig;
use Spryker\Glue\AgentAuthRestApi\AgentAuthRestApiConfig;
use Spryker\Glue\SecurityBlockerRestApi\SecurityBlockerRestApiConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the agent-access-tokens resource: the credentials belong to a Zed user
 * the real UserFacade created, and the token is minted by the real `agent_credentials` grant over
 * SQLite. Nothing on the token path is stubbed.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentAccessTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentAccessTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerTest\Glue\AgentAuthRestApi\Helper\AgentDataHelper::AGENT_PASSWORD
     */
    protected const string AGENT_PASSWORD = '$SecureAgentP@ssw0rd123#';

    protected const string ATTRIBUTE_TOKEN_TYPE = 'tokenType';

    protected const string ATTRIBUTE_REFRESH_TOKEN = 'refreshToken';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string UNKNOWN_USERNAME = 'no-such-agent@spryker.test';

    protected const string WRONG_PASSWORD = 'wrong-password';

    protected const string BLANK_VALUE = '';

    protected const string RESOURCE_TYPE_AGENT_ACCESS_TOKENS = 'agent-access-tokens';

    protected const string ATTRIBUTE_USERNAME = 'username';

    protected const string ATTRIBUTE_PASSWORD = 'password';

    protected const string FAILED_ATTEMPT_IP_PATTERN = '203.0.113.%d';

    protected const string OTHER_IP = '198.51.100.7';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/agent-access-tokens')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnActiveAgentWhenPostAgentAccessTokensThenItRespondsCreatedWithATokenPair(): void
    {
        // Arrange
        $userTransfer = $this->tester->arrangeAgent();

        // Act
        $response = $this->tester->postAgentAccessToken((string)$userTransfer->getUsername(), static::AGENT_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->getResourceAttributes($response);
        $this->assertNotEmpty($attributes['accessToken'] ?? null);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_REFRESH_TOKEN] ?? null);
        $this->assertSame(static::TOKEN_TYPE_BEARER, $attributes[static::ATTRIBUTE_TOKEN_TYPE] ?? null);
        $this->assertResponseAttributes($response, [
            'tokenType' => static::TOKEN_TYPE_BEARER,
        ]);
        $this->assertResponseAttributesPresent($response, ['accessToken', 'refreshToken', 'expiresIn']);
    }

    #[CoversApiOperation('POST', '/agent-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnUnknownUsernameWhenPostAgentAccessTokensThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->postAgentAccessToken(static::UNKNOWN_USERNAME, static::AGENT_PASSWORD);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            AgentAuthRestApiConfig::RESPONSE_CODE_INVALID_LOGIN,
            AgentAuthRestApiConfig::RESPONSE_DETAIL_INVALID_LOGIN,
        );
    }

    #[CoversApiOperation('POST', '/agent-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAWrongPasswordWhenPostAgentAccessTokensThenItRespondsUnauthorized(): void
    {
        // Arrange
        $userTransfer = $this->tester->arrangeAgent();

        // Act
        $response = $this->tester->postAgentAccessToken((string)$userTransfer->getUsername(), static::WRONG_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAUserWhoIsNotAnAgentWhenPostAgentAccessTokensThenItRespondsUnauthorized(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser([
            UserTransfer::PASSWORD => static::AGENT_PASSWORD,
            UserTransfer::IS_AGENT => false,
        ]);

        // Act
        $response = $this->tester->postAgentAccessToken((string)$userTransfer->getUsername(), static::AGENT_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenABlankUsernameWhenPostAgentAccessTokensThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->postAgentAccessToken(static::BLANK_VALUE, static::AGENT_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-access-tokens', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheAgentAccountLimitIsReachedWhenTheCorrectPasswordArrivesFromAnotherIpThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $username = (string)$this->tester->arrangeAgent()->getUsername();
        $this->exhaustAgentAccountLimitFromChangingIps($username);

        // Act
        $response = $this->postAgentAccessTokenFromIp(static::OTHER_IP, $username, static::AGENT_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_TOO_MANY_REQUESTS);
        $this->assertSame(SecurityBlockerRestApiConfig::ERROR_RESPONSE_CODE_ACCOUNT_BLOCKED, $this->decodeJsonApi($response)['errors'][0]['code'] ?? null);
    }

    protected function exhaustAgentAccountLimitFromChangingIps(string $username): void
    {
        $accountNumberOfAttempts = (new SecurityBlockerBackofficeConfig())
            ->getUserLoginRealmConfiguration()
            ->getAccountNumberOfAttemptsOrFail();

        for ($i = 0; $i < $accountNumberOfAttempts; $i++) {
            $this->assertRespondsWithStatus(
                $this->postAgentAccessTokenFromIp(sprintf(static::FAILED_ATTEMPT_IP_PATTERN, $i), $username, static::WRONG_PASSWORD),
                Response::HTTP_UNAUTHORIZED,
            );
        }
    }

    protected function postAgentAccessTokenFromIp(string $ip, string $username, string $password): Response
    {
        $request = Request::create(
            sprintf('%s/%s', rtrim(static::DEFAULT_BASE_URL, '/'), static::RESOURCE_TYPE_AGENT_ACCESS_TOKENS),
            Request::METHOD_POST,
            [],
            [],
            [],
            ['REMOTE_ADDR' => $ip],
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE_AGENT_ACCESS_TOKENS, [
                static::ATTRIBUTE_USERNAME => $username,
                static::ATTRIBUTE_PASSWORD => $password,
            ]),
        );
        $request->headers->set('Accept', static::DEFAULT_ACCEPT_HEADER);
        $request->headers->set('Content-Type', static::DEFAULT_CONTENT_TYPE_HEADER);

        return $this->getTestKernel()->handle($request);
    }
}
