<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CompanyRolesRestApi\CompanyRolesRestApiConfig;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-roles error surface: the firewall denials, the ownership
 * 404 and the legacy 501 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyRolesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyRolesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_COMPANY_ROLES_MINE = '/company-roles/mine';

    protected const string URI_COMPANY_ROLES = '/company-roles';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-roles/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetMyRolesThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-roles/mine', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetMyRolesThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-roles/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnUnpublishedCompanyUserWhenGetMyRolesThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUserWithoutStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES_MINE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompanyRolesRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED,
            CompanyRolesRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_SELECTED,
        );
    }

    #[CoversApiOperation('GET', '/company-roles/mine', status: Response::HTTP_NOT_FOUND)]
    public function testGivenACompanyUserWithoutAnyRoleWhenGetMyRolesThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        // Creating a company assigns its default role to every company user it gets, so the
        // role-less state has to be reached by taking that assignment away again.
        $this->tester->assignCompanyRoles($companyUserTransfer, []);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES_MINE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_CODE_COMPANY_ROLE_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_DETAIL_COMPANY_ROLE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetRoleByUuidThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyRoleUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetRoleByUuidThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any role is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->companyRoleUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetRoleByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyRoleUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_CODE_COMPANY_ROLE_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_DETAIL_COMPANY_ROLE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenARoleOfAnotherCompanyWhenGetRoleByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $foreignCompanyRoleTransfer = $this->tester->arrangeCompanyRole($foreignCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyRoleUri((string)$foreignCompanyRoleTransfer->getUuid()));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_CODE_COMPANY_ROLE_NOT_FOUND,
            CompanyRolesRestApiConfig::RESPONSE_DETAIL_COMPANY_ROLE_NOT_FOUND,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 501 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/company-roles')]
    #[CoversApiOperation('GET', '/company-roles', status: Response::HTTP_NOT_IMPLEMENTED)]
    public function testGivenAnAuthenticatedCompanyUserWhenGetRoleCollectionThenItRespondsNotImplemented(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NOT_IMPLEMENTED);
        $this->assertSame(
            CompanyRolesRestApiConfig::RESPONSE_DETAIL_RESOURCE_NOT_IMPLEMENTED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_DETAIL],
        );
    }

    #[CoversApiOperation('GET', '/company-roles', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetRoleCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-roles', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetRoleCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function companyRoleUri(string $uuid): string
    {
        return '/company-roles/' . $uuid;
    }
}
