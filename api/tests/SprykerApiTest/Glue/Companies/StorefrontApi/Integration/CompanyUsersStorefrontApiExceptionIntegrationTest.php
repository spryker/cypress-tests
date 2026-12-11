<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CompanyUsersRestApi\CompanyUsersRestApiConfig;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-users error surface: the firewall denials, the permission
 * gate and the 404 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUsersStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUsersStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_COMPANY_USERS_MINE = '/company-users/mine';

    protected const string URI_COMPANY_USERS = '/company-users';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-users/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetMyCompanyUsersThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-users/mine', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetMyCompanyUsersThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCompanyUserByUuidThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCompanyUserByUuidThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any company user is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnUnpublishedCompanyUserWhenGetCompanyUserByUuidThenItRespondsForbidden(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUserWithoutStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri((string)$companyUserTransfer->getUuid()));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompanyUsersRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED,
            CompanyUsersRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_SELECTED,
        );
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoSeeCompanyUsersPermissionWhenGetCompanyUserByUuidThenItRespondsForbidden(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantPermissionKeys([]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri((string)$companyUserTransfer->getUuid()));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompanyUsersRestApiConfig::RESPONSE_CODE_COMPANY_USER_HAS_NO_PERMISSION,
            CompanyUsersRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_HAS_NO_PERMISSION,
        );
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetCompanyUserByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantSeeCompanyUsersPermission();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyUsersRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_FOUND,
            CompanyUsersRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-users', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCompanyUserCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-users', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCompanyUserCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-users', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoSeeCompanyUsersPermissionWhenGetCompanyUserCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantPermissionKeys([]);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompanyUsersRestApiConfig::RESPONSE_CODE_COMPANY_USER_HAS_NO_PERMISSION,
            CompanyUsersRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_HAS_NO_PERMISSION,
        );
    }

    protected function companyUserUri(string $uuid): string
    {
        return '/company-users/' . $uuid;
    }
}
