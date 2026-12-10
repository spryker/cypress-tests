<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\AgentAuthRestApi\AgentAuthRestApiConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the agent-customer-search resource. Despite the name the lookup is a
 * plain Propel prefix match over `spy_customer` — no search index is involved — so the whole read
 * path runs for real over SQLite.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentCustomerSearchStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentCustomerSearchStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_AGENT_CUSTOMER_SEARCH = '/agent-customer-search';

    protected const string QUERY_PARAMETER_TEMPLATE = '/agent-customer-search?q=%s';

    protected const string ATTRIBUTE_CUSTOMERS = 'customers';

    protected const string CUSTOMER_KEY_CUSTOMER_REFERENCE = 'customerReference';

    protected const int SINGLE_MATCH_COUNT = 1;

    protected const int FIRST_PAGE = 1;

    protected const int SINGLE_PAGE_COUNT = 1;

    protected const string QUERY_MATCHING_NOTHING = 'no-such-customer-query';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/agent-customer-search')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACustomerWithAllDeclaredRequiredAttributesWhenTheCollectionIsRequestedByEmailThenAllRequiredResponseAttributesAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::QUERY_PARAMETER_TEMPLATE, urlencode((string)$customerTransfer->getEmail())),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'customers[0].customerReference' => $customerTransfer->getCustomerReference(),
            'customers[0].email' => $customerTransfer->getEmail(),
            'customers[0].firstName' => $customerTransfer->getFirstName(),
            'customers[0].lastName' => $customerTransfer->getLastName(),
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::SINGLE_MATCH_COUNT,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE => static::FIRST_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE => static::SINGLE_PAGE_COUNT,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE => (new AgentAuthRestApiConfig())->getDefaultCustomerSearchPaginationLimit(),
        ]);
    }

    /**
     * The provider defaults an absent `q` to the empty string, so the unfiltered search is a
     * supported case rather than a rejected one, and the schema declares the parameter optional.
     */
    #[CoversApiOperation('GET', '/agent-customer-search')]
    public function testGivenTwoPersistedCustomersWhenTheCollectionIsRequestedWithoutAQueryThenBothAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $firstCustomerTransfer = $this->tester->haveCustomer();
        $secondCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_CUSTOMER_SEARCH);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $customers = $this->readResponseAttribute($this->decodeJsonApi($response), static::ATTRIBUTE_CUSTOMERS);
        $customersByReference = array_column($customers, null, static::CUSTOMER_KEY_CUSTOMER_REFERENCE);
        foreach ([$firstCustomerTransfer, $secondCustomerTransfer] as $customerTransfer) {
            $this->assertArrayHasKey(
                (string)$customerTransfer->getCustomerReference(),
                $customersByReference,
                'created customer missing from the unfiltered search',
            );
        }
    }

    #[CoversApiOperation('GET', '/agent-customer-search')]
    public function testGivenAQueryMatchingNoCustomerWhenGetAgentCustomerSearchThenTheCollectionIsEmpty(): void
    {
        // Arrange - a customer the query must not match, so an ignored `q` shows up as a hit
        // rather than as the empty collection an empty store would return anyway.
        $this->tester->arrangeAuthenticatedAgent();
        $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::QUERY_PARAMETER_TEMPLATE, static::QUERY_MATCHING_NOTHING),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getFirstResourceAttributes($response)[static::ATTRIBUTE_CUSTOMERS]);
    }

    /**
     * The agent resources carry their own `securityCode`, and a resource that does so without
     * requiring bearer auth answers the unauthenticated case with `401` and that code — not with
     * the `403` "Missing access token." every other secured storefront resource returns.
     */
    #[CoversApiOperation('GET', '/agent-customer-search', Response::HTTP_UNAUTHORIZED)]
    public function testGivenNoAccessTokenWhenGetAgentCustomerSearchThenItRespondsUnauthorized(): void
    {
        // Arrange
        // Intentionally no token — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_CUSTOMER_SEARCH);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            AgentAuthRestApiConfig::RESPONSE_CODE_AGENT_ONLY,
            AgentAuthRestApiConfig::RESPONSE_DETAIL_AGENT_ONLY,
        );
    }

    /**
     * The agent-only gate itself: a token the stack accepts, carrying `customer` rather than
     * `agent`, is authenticated and still refused. It is answered with the same `401` the
     * anonymous case gets rather than a `403`, because the securityCode branch precedes the
     * authenticated-but-denied one and these resources do not set `securityBearerAuthRequired`.
     */
    #[CoversApiOperation('GET', '/agent-customer-search', Response::HTTP_UNAUTHORIZED)]
    public function testGivenACustomerAccessTokenWhenGetAgentCustomerSearchThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_CUSTOMER_SEARCH);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNAUTHORIZED,
            AgentAuthRestApiConfig::RESPONSE_CODE_AGENT_ONLY,
            AgentAuthRestApiConfig::RESPONSE_DETAIL_AGENT_ONLY,
        );
    }

    #[CoversApiOperation('GET', '/agent-customer-search', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAgentCustomerSearchThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_CUSTOMER_SEARCH);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
