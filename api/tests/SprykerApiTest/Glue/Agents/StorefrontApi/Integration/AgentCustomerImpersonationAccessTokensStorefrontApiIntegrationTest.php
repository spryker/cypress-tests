<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\AgentAuthRestApi\AgentAuthRestApiConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the agent-customer-impersonation-access-tokens resource: an agent
 * authenticated with a real agent token exchanges it for a customer token through the real
 * `customer_impersonation` grant.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentCustomerImpersonationAccessTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentCustomerImpersonationAccessTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_IMPERSONATION_ACCESS_TOKENS = '/agent-customer-impersonation-access-tokens';

    protected const string RESOURCE_TYPE = 'agent-customer-impersonation-access-tokens';

    protected const string ATTRIBUTE_CUSTOMER_REFERENCE = 'customerReference';

    protected const string ATTRIBUTE_TOKEN_TYPE = 'tokenType';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string UNKNOWN_CUSTOMER_REFERENCE = 'no-such-customer-reference';

    protected const string BLANK_VALUE = '';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/agent-customer-impersonation-access-tokens')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedAgentWhenPostImpersonationTokenForACustomerThenItRespondsCreated(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_IMPERSONATION_ACCESS_TOKENS,
            $this->encodeCustomerReferenceBody((string)$customerTransfer->getCustomerReference()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->getResourceAttributes($response);
        $this->assertNotEmpty($attributes['accessToken'] ?? null);
        $this->assertSame(static::TOKEN_TYPE_BEARER, $attributes[static::ATTRIBUTE_TOKEN_TYPE] ?? null);
        $this->assertResponseAttributes($response, [
            'tokenType' => static::TOKEN_TYPE_BEARER,
        ]);
        $this->assertResponseAttributesPresent($response, ['accessToken', 'refreshToken', 'expiresIn']);
    }

    #[CoversApiOperation('POST', '/agent-customer-impersonation-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnUnknownCustomerReferenceWhenPostImpersonationTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_IMPERSONATION_ACCESS_TOKENS,
            $this->encodeCustomerReferenceBody(static::UNKNOWN_CUSTOMER_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            AgentAuthRestApiConfig::RESPONSE_CODE_FAILED_TO_IMPERSONATE_CUSTOMER,
            AgentAuthRestApiConfig::RESPONSE_DETAIL_FAILED_TO_IMPERSONATE_CUSTOMER,
        );
    }

    /**
     * The property carries no validation rule, so an empty reference is refused by the processor's
     * own guard rather than by the framework validator.
     */
    #[CoversApiOperation('POST', '/agent-customer-impersonation-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenABlankCustomerReferenceWhenPostImpersonationTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_IMPERSONATION_ACCESS_TOKENS,
            $this->encodeCustomerReferenceBody(static::BLANK_VALUE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The agent resources carry their own `securityCode`, so an unauthenticated request is answered
     * with `401` and that code rather than the `403` "Missing access token." every other secured
     * storefront resource returns.
     */
    #[CoversApiOperation('POST', '/agent-customer-impersonation-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenNoAccessTokenWhenPostImpersonationTokenThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_IMPERSONATION_ACCESS_TOKENS,
            $this->encodeCustomerReferenceBody(static::UNKNOWN_CUSTOMER_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            AgentAuthRestApiConfig::RESPONSE_CODE_AGENT_ONLY,
            AgentAuthRestApiConfig::RESPONSE_DETAIL_AGENT_ONLY,
        );
    }

    #[CoversApiOperation('POST', '/agent-customer-impersonation-access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostImpersonationTokenThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_IMPERSONATION_ACCESS_TOKENS,
            $this->encodeCustomerReferenceBody(static::UNKNOWN_CUSTOMER_REFERENCE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function encodeCustomerReferenceBody(string $customerReference): string
    {
        return $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
            static::ATTRIBUTE_CUSTOMER_REFERENCE => $customerReference,
        ]);
    }
}
