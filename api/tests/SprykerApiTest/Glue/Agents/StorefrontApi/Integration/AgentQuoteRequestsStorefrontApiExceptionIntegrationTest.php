<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\QuoteRequestAgentsRestApi\QuoteRequestAgentsRestApiConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the agent quote-request error surface. These resources carry no
 * `securityCode` of their own, so unlike the three AgentAuth resources they follow the usual split:
 * a missing token is a `403`, an invalid one a `401`.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentQuoteRequestsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class AgentQuoteRequestsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_COMPANY_USER_UUID = 'companyUserUuid';

    protected const string ATTRIBUTE_METADATA = 'metadata';

    protected const string METADATA_KEY_NOTE = 'note';

    protected const string METADATA_NOTE = 'Please deliver before noon';

    protected const string METADATA_KEY_DELIVERY_DATE = 'delivery_date';

    protected const string PAST_DELIVERY_DATE = '2000-01-01';

    protected const string UNKNOWN_QUOTE_REQUEST_REFERENCE = 'unknown-quote-request-reference';

    protected const string UNKNOWN_COMPANY_USER_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_AGENT_QUOTE_REQUESTS = '/agent-quote-requests';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/agent-quote-requests', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetQuoteRequestCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no token — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_QUOTE_REQUESTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/agent-quote-requests', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetQuoteRequestCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_QUOTE_REQUESTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildQuoteRequestUri(static::UNKNOWN_QUOTE_REQUEST_REFERENCE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act — the firewall rejects the token before any quote request is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->buildQuoteRequestUri(static::UNKNOWN_QUOTE_REQUEST_REFERENCE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildQuoteRequestUri(static::UNKNOWN_QUOTE_REQUEST_REFERENCE));

        // Assert
        $this->assertQuoteRequestNotFound($response);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->encodeCompanyUserUuidBody(static::UNKNOWN_COMPANY_USER_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->encodeCompanyUserUuidBody(static::UNKNOWN_COMPANY_USER_UUID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_NOT_FOUND, code: QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_FOUND)]
    public function testGivenAnUnknownCompanyUserUuidWhenPostQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->encodeCompanyUserUuidBody(static::UNKNOWN_COMPANY_USER_UUID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_FOUND,
            QuoteRequestAgentsRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_METADATA_DELIVERY_DATE_IS_INVALID)]
    public function testGivenAPastDeliveryDateWhenPostQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([
                static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuidOrFail(),
                static::ATTRIBUTE_METADATA => [static::METADATA_KEY_DELIVERY_DATE => static::PAST_DELIVERY_DATE],
            ]),
        );

        // Assert
        $this->assertDeliveryDateInvalid($response);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->patchQuoteRequestMetadata(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->patchQuoteRequestMetadata(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_NOT_FOUND, code: QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPatchQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->patchQuoteRequestMetadata(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertQuoteRequestNotFound($response);
    }

    /**
     * `in-progress` is the only status the agent may edit, so a quote request the customer still has
     * in `draft` is refused.
     */
    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_WRONG_STATUS)]
    public function testGivenADraftQuoteRequestWhenPatchItThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->patchQuoteRequestMetadata((string)$quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_WRONG_STATUS,
            QuoteRequestAgentsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_WRONG_STATUS,
        );
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_METADATA_DELIVERY_DATE_IS_INVALID)]
    public function testGivenAPastDeliveryDateWhenPatchQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestReference = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer)->getQuoteRequestReferenceOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->buildQuoteRequestUri($quoteRequestReference),
            $this->tester->encodeAgentQuoteRequestBody(
                [static::ATTRIBUTE_METADATA => [static::METADATA_KEY_DELIVERY_DATE => static::PAST_DELIVERY_DATE]],
                $quoteRequestReference,
            ),
        );

        // Assert
        $this->assertDeliveryDateInvalid($response);
    }

    protected function buildQuoteRequestUri(string $quoteRequestReference): string
    {
        return static::URI_AGENT_QUOTE_REQUESTS . '/' . $quoteRequestReference;
    }

    protected function patchQuoteRequestMetadata(string $quoteRequestReference): Response
    {
        return $this->tester->handleApiRequest(
            'PATCH',
            $this->buildQuoteRequestUri($quoteRequestReference),
            $this->tester->encodeAgentQuoteRequestBody(
                [static::ATTRIBUTE_METADATA => [static::METADATA_KEY_NOTE => static::METADATA_NOTE]],
                $quoteRequestReference,
            ),
        );
    }

    protected function encodeCompanyUserUuidBody(string $companyUserUuid): string
    {
        return $this->tester->encodeAgentQuoteRequestBody([static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserUuid]);
    }

    protected function assertDeliveryDateInvalid(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_METADATA_DELIVERY_DATE_IS_INVALID,
            QuoteRequestAgentsRestApiConfig::RESPONSE_DETAILS_METADATA_DELIVERY_DATE_IS_INVALID,
        );
    }

    protected function assertQuoteRequestNotFound(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND,
            QuoteRequestAgentsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_NOT_FOUND,
        );
    }
}
