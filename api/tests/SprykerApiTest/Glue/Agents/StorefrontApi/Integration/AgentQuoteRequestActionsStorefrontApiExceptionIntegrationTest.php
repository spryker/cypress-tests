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
 * Full-layer integration for the error surface of the three agent action resources: the firewall
 * denials, and the 422 each action answers when the quote request is in a status that action does
 * not allow.
 *
 * Unlike its storefront twin, an unknown reference is *also* a 422 here rather than a 404: the agent
 * module's error mapping carries no entry for the reader's "not exists" message, so the response
 * falls back to the generic 4507. That is the observed contract, so it is what the schema declares.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentQuoteRequestActionsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class AgentQuoteRequestActionsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_QUOTE_REQUEST_REFERENCE = 'unknown-quote-request-reference';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-cancel', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostAgentCancelThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->cancelAgentQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-cancel', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostAgentCancelThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->cancelAgentQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-cancel', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnAlreadyCanceledQuoteRequestWhenPostAgentCancelThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeCanceledQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->cancelAgentQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-revise', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostAgentReviseThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->reviseAgentQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-revise', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostAgentReviseThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->reviseAgentQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-revise', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnInProgressQuoteRequestWhenPostAgentReviseThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->reviseAgentQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-send-to-customer', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostAgentSendToCustomerThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->sendAgentQuoteRequestToCustomerByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-send-to-customer', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostAgentSendToCustomerThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->arrangeInvalidAccessToken();

        // Act
        $response = $this->tester->sendAgentQuoteRequestToCustomerByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-send-to-customer', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenADraftQuoteRequestWhenPostAgentSendToCustomerThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->sendAgentQuoteRequestToCustomer($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    protected function assertUnprocessableEntityForWrongQuoteRequestStatus(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            QuoteRequestAgentsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_WRONG_STATUS,
            QuoteRequestAgentsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_WRONG_STATUS,
        );
    }
}
