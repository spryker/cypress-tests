<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Generated\Shared\Transfer\QuoteRequestTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the quote-requests read surface: real firewall, real company-user
 * identity resolved out of storage, real QuoteRequest facade over the in-process Zed RPC.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_STATUS = 'status';

    protected const string ATTRIBUTE_SHOWN_VERSION = 'shownVersion';

    protected const int QUOTE_REQUEST_COLLECTION_COUNT = 2;

    protected const string RESOURCE_COMPANY_USERS = 'company-users';

    /**
     * Carries the microsecond precision `spy_quote_request.valid_until` stores, so the response
     * round-trips the fixture byte for byte rather than a reformatted copy of it.
     */
    protected const string VALID_UNTIL = '2099-12-31 23:59:59.000000';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedQuoteRequestWhenGetByReferenceThenTheSerializedQuoteRequestIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest(
            $companyUserTransfer,
            [QuoteRequestTransfer::VALID_UNTIL => static::VALID_UNTIL],
        );
        $quoteRequestVersionTransfer = $quoteRequestTransfer->getLatestVersionOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests/' . $quoteRequestTransfer->getQuoteRequestReference());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($quoteRequestTransfer->getQuoteRequestReference(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(QuoteRequestConfig::STATUS_DRAFT, $attributes[static::ATTRIBUTE_STATUS]);
        $this->assertArrayHasKey(static::ATTRIBUTE_SHOWN_VERSION, $attributes);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_DRAFT,
            'isLatestVersionVisible' => $quoteRequestTransfer->getIsLatestVersionVisible(),
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
            'customer.customerReference' => $customerTransfer->getCustomerReference(),
            'customer.idCompanyUser' => $companyUserTransfer->getIdCompanyUser(),
            'customer.idCompany' => $companyUserTransfer->getFkCompany(),
            'customer.idCompanyBusinessUnit' => $companyUserTransfer->getFkCompanyBusinessUnit(),
            'shownVersion.version' => $quoteRequestVersionTransfer->getVersion(),
            'shownVersion.versionReference' => $quoteRequestVersionTransfer->getVersionReference(),
            'validUntil' => $quoteRequestTransfer->getValidUntil(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'shownVersion.cart',
            'shownVersion.createdAt',
            'shownVersion.metadata',
        ]);
    }

    #[CoversApiOperation('GET', '/quote-requests')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedQuoteRequestsWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $firstQuoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest(
            $companyUserTransfer,
            [QuoteRequestTransfer::VALID_UNTIL => static::VALID_UNTIL],
        );
        $secondQuoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertCount(static::QUOTE_REQUEST_COLLECTION_COUNT, $data);

        $returnedReferences = array_column($data, static::JSON_API_KEY_ID);
        $this->assertContains($firstQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences);
        $this->assertContains($secondQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences);

        $memberSelector = sprintf('[%d].', (int)array_search($firstQuoteRequestTransfer->getQuoteRequestReference(), $returnedReferences, true));
        $firstVersionTransfer = $firstQuoteRequestTransfer->getLatestVersionOrFail();
        $this->assertResponseAttributes($response, [
            $memberSelector . static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_DRAFT,
            $memberSelector . 'isLatestVersionVisible' => $firstQuoteRequestTransfer->getIsLatestVersionVisible(),
            $memberSelector . 'customer.firstName' => $customerTransfer->getFirstName(),
            $memberSelector . 'customer.lastName' => $customerTransfer->getLastName(),
            $memberSelector . 'customer.email' => $customerTransfer->getEmail(),
            $memberSelector . 'customer.customerReference' => $customerTransfer->getCustomerReference(),
            $memberSelector . 'customer.idCompanyUser' => $companyUserTransfer->getIdCompanyUser(),
            $memberSelector . 'customer.idCompany' => $companyUserTransfer->getFkCompany(),
            $memberSelector . 'customer.idCompanyBusinessUnit' => $companyUserTransfer->getFkCompanyBusinessUnit(),
            $memberSelector . 'shownVersion.version' => $firstVersionTransfer->getVersion(),
            $memberSelector . 'shownVersion.versionReference' => $firstVersionTransfer->getVersionReference(),
            $memberSelector . 'validUntil' => $firstQuoteRequestTransfer->getValidUntil(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            $memberSelector . 'createdAt',
            $memberSelector . 'versions',
            $memberSelector . 'shownVersion.cart',
            $memberSelector . 'shownVersion.createdAt',
            $memberSelector . 'shownVersion.metadata',
        ]);
    }

    #[CoversApiOperation('GET', '/quote-requests')]
    public function testGivenACompanyUserWithoutQuoteRequestsWhenGetCollectionThenTheCollectionIsEmpty(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/quote-requests')]
    public function testGivenAQuoteRequestWhenGetCollectionWithCompanyUsersIncludeThenItIsLinkedToItsCompanyUser(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests?include=' . static::RESOURCE_COMPANY_USERS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $quoteRequest = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];
        $this->assertSame($quoteRequestTransfer->getQuoteRequestReference(), $quoteRequest[static::JSON_API_KEY_ID]);
        $this->assertSame(
            [$companyUserTransfer->getUuidOrFail()],
            array_column($quoteRequest[static::JSON_API_KEY_RELATIONSHIPS][static::RESOURCE_COMPANY_USERS][static::JSON_API_KEY_DATA] ?? [], static::JSON_API_KEY_ID),
        );
        $this->assertSame(
            [$companyUserTransfer->getUuidOrFail()],
            array_column($this->findIncludedResources($response, static::RESOURCE_COMPANY_USERS), static::JSON_API_KEY_ID),
        );
    }
}
