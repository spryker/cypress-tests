<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the three agent action resources — cancel, revise and send to
 * customer. Each is a single POST that moves the quote request between the statuses the real
 * QuoteRequest facade allows an agent to move it between.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentQuoteRequestActionsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentQuoteRequestActionsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_STATUS = 'status';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-cancel')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenADraftQuoteRequestWhenPostAgentCancelThenItIsCanceled(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->cancelAgentQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(QuoteRequestConfig::STATUS_CANCELED, $this->readStatus($response));
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_CANCELED]);
    }

    /**
     * The agent may revise from a wider set of statuses than the customer may — `draft` among them —
     * and the revision puts the quote request back on the agent's side as `in-progress`.
     */
    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-revise')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenADraftQuoteRequestWhenPostAgentReviseThenItIsInProgress(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->reviseAgentQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(QuoteRequestConfig::STATUS_IN_PROGRESS, $this->readStatus($response));
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_IN_PROGRESS]);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests/{quoteRequestReference}/agent-quote-request-send-to-customer')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnInProgressQuoteRequestWhenPostAgentSendToCustomerThenItIsReady(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequest($this->tester->haveCompanyUserForNewCustomer());

        // Act
        $response = $this->tester->sendAgentQuoteRequestToCustomer($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(QuoteRequestConfig::STATUS_READY, $this->readStatus($response));
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_READY]);
    }

    protected function readStatus(Response $response): string
    {
        return $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_STATUS];
    }
}
