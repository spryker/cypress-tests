<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the company-users resource: the
 * company, the business unit, the company roles and the customer of each company user.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUsersStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUsersStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_USERS = '/company-users';

    protected const string URI_COMPANY_USERS_MINE = '/company-users/mine';

    protected const string RELATIONSHIP_COMPANIES = 'companies';

    protected const string RELATIONSHIP_COMPANY_BUSINESS_UNITS = 'company-business-units';

    protected const string RELATIONSHIP_COMPANY_ROLES = 'company-roles';

    protected const string RELATIONSHIP_CUSTOMERS = 'customers';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-users/mine')]
    #[CoversApiIncludes('companies', 'company-business-units', 'company-roles', 'customers')]
    public function testGivenACompanyUserWithARoleWhenGetMyCompanyUsersWithIncludesThenItsCompanyBusinessUnitRoleAndCustomerAreRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        [$companyUserTransfer, $companyRoleUuid] = $this->arrangeAuthenticatedCompanyUserWithOneRole();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withIncludes(static::URI_COMPANY_USERS_MINE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCompanyUserRelationshipsAreIncluded($response, $companyUserTransfer, $companyRoleUuid);
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}')]
    #[CoversApiIncludes('companies', 'company-business-units', 'company-roles', 'customers')]
    public function testGivenAPermittedCompanyUserWithARoleWhenGetCompanyUserByUuidWithIncludesThenItsCompanyBusinessUnitRoleAndCustomerAreRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        [$companyUserTransfer, $companyRoleUuid] = $this->arrangeAuthenticatedCompanyUserWithOneRole();
        $this->tester->grantSeeCompanyUsersPermission();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withIncludes(static::URI_COMPANY_USERS . '/' . $companyUserTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCompanyUserRelationshipsAreIncluded($response, $companyUserTransfer, $companyRoleUuid);
    }

    #[CoversApiOperation('GET', '/company-users')]
    #[CoversApiIncludes('companies', 'company-business-units', 'company-roles', 'customers')]
    public function testGivenAPermittedCompanyUserWithARoleWhenGetCompanyUserCollectionWithIncludesThenItsCompanyBusinessUnitRoleAndCustomerAreRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        [$companyUserTransfer, $companyRoleUuid] = $this->arrangeAuthenticatedCompanyUserWithOneRole();
        $this->tester->grantSeeCompanyUsersPermission();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withIncludes(static::URI_COMPANY_USERS));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCompanyUserRelationshipsAreIncluded($response, $companyUserTransfer, $companyRoleUuid);
    }

    /**
     * @return array{\Generated\Shared\Transfer\CompanyUserTransfer, string}
     */
    protected function arrangeAuthenticatedCompanyUserWithOneRole(): array
    {
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyRoleTransfer = $this->tester->arrangeCompanyRole($companyUserTransfer);
        $this->tester->assignCompanyRoles($companyUserTransfer, [$companyRoleTransfer]);

        return [$companyUserTransfer, $companyRoleTransfer->getUuidOrFail()];
    }

    protected function assertCompanyUserRelationshipsAreIncluded(Response $response, CompanyUserTransfer $companyUserTransfer, string $companyRoleUuid): void
    {
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANY_BUSINESS_UNITS, [$companyUserTransfer->getCompanyBusinessUnitOrFail()->getUuidOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANY_ROLES, [$companyRoleUuid]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CUSTOMERS, [$companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail()]);
    }

    protected function withIncludes(string $uri): string
    {
        return sprintf(
            '%s?include=%s,%s,%s,%s',
            $uri,
            static::RELATIONSHIP_COMPANIES,
            static::RELATIONSHIP_COMPANY_BUSINESS_UNITS,
            static::RELATIONSHIP_COMPANY_ROLES,
            static::RELATIONSHIP_CUSTOMERS,
        );
    }
}
