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
 * Full-layer integration for JSON:API `?include=` rendering on the company-roles resource: the
 * company the role belongs to.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyRolesStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyRolesStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_ROLES_MINE = '/company-roles/mine';

    protected const string RELATIONSHIP_COMPANIES = 'companies';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-roles/mine')]
    #[CoversApiIncludes('companies')]
    public function testGivenARoleAssignedToTheCompanyUserWhenGetMyRolesWithCompaniesIncludeThenTheCompanyIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyRoleTransfer = $this->tester->arrangeCompanyRole($companyUserTransfer);
        $this->tester->assignCompanyRoles($companyUserTransfer, [$companyRoleTransfer]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withCompaniesInclude(static::URI_COMPANY_ROLES_MINE));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}')]
    #[CoversApiIncludes('companies')]
    public function testGivenARoleOfTheOwnCompanyWhenGetRoleByUuidWithCompaniesIncludeThenTheCompanyIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyRoleTransfer = $this->tester->arrangeCompanyRole($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withCompaniesInclude('/company-roles/' . $companyRoleTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_COMPANIES, [$companyUserTransfer->getCompanyOrFail()->getUuidOrFail()]);
    }

    protected function withCompaniesInclude(string $uri): string
    {
        return sprintf('%s?include=%s', $uri, static::RELATIONSHIP_COMPANIES);
    }
}
