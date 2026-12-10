<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the company-business-units resource:
 * the company the business unit belongs to and the addresses assigned to it.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyBusinessUnitsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_BUSINESS_UNITS_MINE = '/company-business-units/mine';

    protected const string RELATIONSHIP_COMPANIES = 'companies';

    protected const string RELATIONSHIP_COMPANY_BUSINESS_UNIT_ADDRESSES = 'company-business-unit-addresses';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-business-units/mine')]
    #[CoversApiIncludes('companies', 'company-business-unit-addresses')]
    public function testGivenABusinessUnitWithAnAddressWhenGetMyBusinessUnitsWithIncludesThenTheCompanyAndTheAddressAreRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyUnitAddressTransfer = $this->tester->arrangeCompanyBusinessUnitAddressAssignedToBusinessUnit($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withIncludes(static::URI_COMPANY_BUSINESS_UNITS_MINE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANY_BUSINESS_UNIT_ADDRESSES, [$companyUnitAddressTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}')]
    #[CoversApiIncludes('companies', 'company-business-unit-addresses')]
    public function testGivenABusinessUnitWithAnAddressWhenGetBusinessUnitByUuidWithIncludesThenTheCompanyAndTheAddressAreRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyUnitAddressTransfer = $this->tester->arrangeCompanyBusinessUnitAddressAssignedToBusinessUnit($companyUserTransfer);
        $companyBusinessUnitUri = '/company-business-units/' . $companyUserTransfer->getCompanyBusinessUnitOrFail()->getUuidOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withIncludes($companyBusinessUnitUri));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANY_BUSINESS_UNIT_ADDRESSES, [$companyUnitAddressTransfer->getUuidOrFail()]);
    }

    protected function withIncludes(string $uri): string
    {
        return sprintf('%s?include=%s,%s', $uri, static::RELATIONSHIP_COMPANIES, static::RELATIONSHIP_COMPANY_BUSINESS_UNIT_ADDRESSES);
    }
}
