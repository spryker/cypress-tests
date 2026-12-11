<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Generated\Shared\Transfer\QuoteRequestTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the agent quote-request read and write surface: a real agent token, a
 * real company user resolved out of storage, and the real QuoteRequest facade over the in-process
 * Zed RPC. Unlike the storefront twin, the agent sees every quote request rather than only its own.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentQuoteRequestsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentQuoteRequestsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_COMPANY_USER_UUID = 'companyUserUuid';

    protected const string ATTRIBUTE_METADATA = 'metadata';

    protected const string METADATA_KEY_NOTE = 'note';

    protected const string METADATA_NOTE = 'Please deliver before noon';

    protected const string METADATA_KEY_DELIVERY_DATE = 'delivery_date';

    protected const string FAR_FUTURE_DELIVERY_DATE = '2099-03-01';

    protected const string ATTRIBUTE_IS_LATEST_VERSION_VISIBLE = 'isLatestVersionVisible';

    protected const string ATTRIBUTE_UNIT_PRICE_MAP = 'unitPriceMap';

    protected const int AGENT_UNIT_PRICE = 3500;

    protected const string URI_AGENT_QUOTE_REQUESTS = '/agent-quote-requests';

    protected const string ATTRIBUTE_STATUS = 'status';

    protected const string ATTRIBUTE_SHOWN_VERSION = 'shownVersion';

    protected const int QUOTE_REQUEST_COLLECTION_COUNT = 2;

    /**
     * Carries the microsecond precision `spy_quote_request.valid_until` stores, so the response
     * round-trips the fixture byte for byte rather than a reformatted copy of it.
     */
    protected const string VALID_UNTIL = '2099-12-31 23:59:59.000000';

    protected const string ATTRIBUTE_VALID_UNTIL = 'validUntil';

    /**
     * The format the resource documents as its example, which the rule has to accept next to the
     * storage format.
     */
    protected const string ISO_VALID_UNTIL = '2099-12-31T23:59:59+00:00';

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/agent-quote-requests/{quoteRequestReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAQuoteRequestWithAllDeclaredRequiredAttributesWhenTheEntityIsRequestedThenAllRequiredResponseAttributesAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest(
            $companyUserTransfer,
            [QuoteRequestTransfer::VALID_UNTIL => static::VALID_UNTIL],
        );
        $quoteRequestVersionTransfer = $quoteRequestTransfer->getLatestVersionOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_AGENT_QUOTE_REQUESTS . '/' . $quoteRequestTransfer->getQuoteRequestReference(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $quoteRequestTransfer->getQuoteRequestReference(),
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
        );
        $this->assertResponseAttributes($response, [
            'status' => QuoteRequestConfig::STATUS_DRAFT,
            'isLatestVersionVisible' => $quoteRequestTransfer->getIsLatestVersionVisible(),
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
            'shownVersion.version' => $quoteRequestVersionTransfer->getVersion(),
            'shownVersion.versionReference' => $quoteRequestVersionTransfer->getVersionReference(),
            'validUntil' => $quoteRequestTransfer->getValidUntil(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'shownVersion.cart',
            'shownVersion.metadata',
        ]);
    }

    #[CoversApiOperation('GET', '/agent-quote-requests')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedQuoteRequestsWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $firstQuoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest(
            $companyUserTransfer,
            [QuoteRequestTransfer::VALID_UNTIL => static::VALID_UNTIL],
        );
        $secondQuoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_AGENT_QUOTE_REQUESTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertCount(static::QUOTE_REQUEST_COLLECTION_COUNT, $data);

        $returnedReferences = array_column($data, static::JSON_API_KEY_ID);
        $this->assertContains($firstQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences);
        $this->assertContains($secondQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences);

        // The member the first arrange created, addressed by its index rather than assumed first.
        $memberSelector = sprintf('[%d].', (int)array_search($firstQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences, true));
        $firstVersionTransfer = $firstQuoteRequestTransfer->getLatestVersionOrFail();
        $this->assertResponseAttributes($response, [
            $memberSelector . 'status' => QuoteRequestConfig::STATUS_DRAFT,
            $memberSelector . 'isLatestVersionVisible' => $firstQuoteRequestTransfer->getIsLatestVersionVisible(),
            $memberSelector . 'customer.firstName' => $customerTransfer->getFirstName(),
            $memberSelector . 'customer.lastName' => $customerTransfer->getLastName(),
            $memberSelector . 'customer.email' => $customerTransfer->getEmail(),
            $memberSelector . 'shownVersion.version' => $firstVersionTransfer->getVersion(),
            $memberSelector . 'shownVersion.versionReference' => $firstVersionTransfer->getVersionReference(),
            $memberSelector . 'validUntil' => $firstQuoteRequestTransfer->getValidUntil(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            $memberSelector . 'createdAt',
            $memberSelector . 'versions',
            $memberSelector . 'shownVersion.cart',
            $memberSelector . 'shownVersion.metadata',
        ]);
    }

    /**
     * An agent-created quote request starts in `in-progress` with an empty cart — the agent builds
     * the offer up before sending it to the customer, so nothing is carried over from a cart the way
     * the storefront twin does it.
     */
    #[CoversApiOperation('POST', '/agent-quote-requests')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAPublishedCompanyUserWhenPostQuoteRequestThenItIsCreatedInProgress(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([
                static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuid(),
                static::ATTRIBUTE_VALID_UNTIL => static::VALID_UNTIL,
            ]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(QuoteRequestConfig::STATUS_IN_PROGRESS, $attributes[static::ATTRIBUTE_STATUS]);
        $this->assertResponseAttributes($response, [
            'status' => QuoteRequestConfig::STATUS_IN_PROGRESS,
            'validUntil' => static::VALID_UNTIL,
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'isLatestVersionVisible',
            'shownVersion.cart',
            'shownVersion.metadata',
            'shownVersion.version',
            'shownVersion.versionReference',
        ]);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests')]
    #[CoversApiRequestAttributes('validUntil')]
    public function testGivenAnIsoFormattedValidUntilWhenPostQuoteRequestThenItIsCreated(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([
                static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuid(),
                static::ATTRIBUTE_VALID_UNTIL => static::ISO_VALID_UNTIL,
            ]),
        );

        // Assert — presence only: the stored value comes back in the storage format.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_VALID_UNTIL]);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('validUntil', 'isLatestVersionVisible', 'metadata.note', 'metadata.delivery_date')]
    public function testGivenAnInProgressQuoteRequestWhenPatchItThenTheNewMetadataIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            static::URI_AGENT_QUOTE_REQUESTS . '/' . $quoteRequestTransfer->getQuoteRequestReference(),
            $this->tester->encodeAgentQuoteRequestBody(
                [
                    static::ATTRIBUTE_METADATA => $this->buildMetadata(),
                    static::ATTRIBUTE_VALID_UNTIL => static::VALID_UNTIL,
                    static::ATTRIBUTE_IS_LATEST_VERSION_VISIBLE => true,
                ],
                $quoteRequestTransfer->getQuoteRequestReference(),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($quoteRequestTransfer->getQuoteRequestReference(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            static::METADATA_NOTE,
            $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SHOWN_VERSION][static::ATTRIBUTE_METADATA][static::METADATA_KEY_NOTE],
        );
        $this->assertResponseAttributes($response, [
            'status' => QuoteRequestConfig::STATUS_IN_PROGRESS,
            'isLatestVersionVisible' => true,
            'shownVersion.metadata' => $this->buildMetadata(),
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'shownVersion.cart',
            'shownVersion.version',
            'shownVersion.versionReference',
        ]);
        $this->assertResponseAttributes($response, ['validUntil' => static::VALID_UNTIL]);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}')]
    #[CoversApiRequestAttributes('unitPriceMap')]
    public function testGivenAnInProgressQuoteRequestWithAnItemWhenPatchItWithAUnitPriceMapThenTheItemAnswersTheSentUnitPrice(): void
    {
        // Arrange
        $sku = $this->tester->arrangeSellableProduct()->getSkuOrFail();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequestForProduct($companyUserTransfer, $sku);
        $groupKey = $quoteRequestTransfer->getLatestVersionOrFail()->getQuoteOrFail()->getItems()->offsetGet(0)->getGroupKeyOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            static::URI_AGENT_QUOTE_REQUESTS . '/' . $quoteRequestTransfer->getQuoteRequestReference(),
            $this->tester->encodeAgentQuoteRequestBody(
                [static::ATTRIBUTE_UNIT_PRICE_MAP => [$groupKey => static::AGENT_UNIT_PRICE]],
                $quoteRequestTransfer->getQuoteRequestReference(),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'shownVersion.cart.items[0].sku' => $sku,
            'shownVersion.cart.items[0].unitPrice' => static::AGENT_UNIT_PRICE,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function buildMetadata(): array
    {
        return [
            static::METADATA_KEY_DELIVERY_DATE => static::FAR_FUTURE_DELIVERY_DATE,
            static::METADATA_KEY_NOTE => static::METADATA_NOTE,
        ];
    }
}
