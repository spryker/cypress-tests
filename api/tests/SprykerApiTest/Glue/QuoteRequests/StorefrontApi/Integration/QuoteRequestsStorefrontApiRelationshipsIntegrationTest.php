<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The relationships a quote request renders on request: the requesting company user, its company,
 * business unit and customer, and the concrete product behind each item.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RELATIONSHIP_COMPANIES = 'companies';

    protected const string RELATIONSHIP_COMPANY_BUSINESS_UNITS = 'company-business-units';

    protected const string RELATIONSHIP_COMPANY_USERS = 'company-users';

    protected const string RELATIONSHIP_CUSTOMERS = 'customers';

    protected const string RELATIONSHIP_CONCRETE_PRODUCTS = 'concrete-products';

    protected const string INCLUDE_EVERY_RELATIONSHIP = 'companies,company-business-units,company-users,customers,concrete-products';

    protected const string INCLUDE_COMPANY_CUSTOMER_AND_PRODUCT_RELATIONSHIPS = 'companies,company-business-units,customers,concrete-products';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}')]
    #[CoversApiIncludes('companies', 'company-business-units', 'company-users', 'customers', 'concrete-products')]
    public function testGivenADraftQuoteRequestForAPublishedProductWhenGetByReferenceWithEveryIncludeThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $sku = $this->tester->arrangePublishedProduct()->getSkuOrFail();
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequestForProduct($companyUserTransfer, $sku);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf('/quote-requests/%s?include=%s', $quoteRequestTransfer->getQuoteRequestReference(), static::INCLUDE_EVERY_RELATIONSHIP),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANY_USERS, [$companyUserTransfer->getUuidOrFail()]);
        $this->assertCompanyCustomerAndProductRelationshipsAreIncluded($response, $companyUserTransfer, $sku);
    }

    #[CoversApiOperation('GET', '/quote-requests')]
    #[CoversApiIncludes('companies', 'company-business-units', 'customers', 'concrete-products')]
    public function testGivenADraftQuoteRequestForAPublishedProductWhenGetCollectionWithIncludesThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $sku = $this->tester->arrangePublishedProduct()->getSkuOrFail();
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->arrangeDraftQuoteRequestForProduct($companyUserTransfer, $sku);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests?include=' . static::INCLUDE_COMPANY_CUSTOMER_AND_PRODUCT_RELATIONSHIPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCompanyCustomerAndProductRelationshipsAreIncluded($response, $companyUserTransfer, $sku);
    }

    protected function assertCompanyCustomerAndProductRelationshipsAreIncluded(Response $response, CompanyUserTransfer $companyUserTransfer, string $sku): void
    {
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
        $this->assertIncludedRelationship(
            $response,
            static::RELATIONSHIP_COMPANY_BUSINESS_UNITS,
            [$companyUserTransfer->getCompanyBusinessUnitOrFail()->getUuidOrFail()],
        );
        $this->assertIncludedRelationship(
            $response,
            static::RELATIONSHIP_CUSTOMERS,
            [$companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail()],
        );
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONCRETE_PRODUCTS, [$sku]);
    }
}
