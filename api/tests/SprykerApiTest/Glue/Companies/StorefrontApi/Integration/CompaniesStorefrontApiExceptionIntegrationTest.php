<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CompaniesRestApi\CompaniesRestApiConfig;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the companies error surface: the firewall denials, the ownership 404
 * and the legacy 501 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompaniesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompaniesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_COMPANIES_MINE = '/companies/mine';

    protected const string URI_COMPANIES = '/companies';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/companies/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetMyCompanyThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no login — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/companies/mine', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetMyCompanyThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/companies/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnUnpublishedCompanyUserWhenGetMyCompanyThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUserWithoutStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES_MINE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompaniesRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED,
            CompaniesRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_SELECTED,
        );
    }

    #[CoversApiOperation('GET', '/companies/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCompanyByUuidThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/companies/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCompanyByUuidThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any company is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->companyUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/companies/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetCompanyByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompaniesRestApiConfig::RESPONSE_CODE_COMPANY_NOT_FOUND,
            CompaniesRestApiConfig::RESPONSE_DETAIL_COMPANY_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/companies/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenTheCompanyOfAnotherCompanyUserWhenGetCompanyByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->companyUri((string)$foreignCompanyUserTransfer->getCompanyOrFail()->getUuid()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompaniesRestApiConfig::RESPONSE_CODE_COMPANY_NOT_FOUND,
            CompaniesRestApiConfig::RESPONSE_DETAIL_COMPANY_NOT_FOUND,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 501 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/companies')]
    #[CoversApiOperation('GET', '/companies', status: Response::HTTP_NOT_IMPLEMENTED)]
    public function testGivenAnAuthenticatedCompanyUserWhenGetCompanyCollectionThenItRespondsNotImplemented(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NOT_IMPLEMENTED);
        $this->assertSame(
            CompaniesRestApiConfig::RESPONSE_DETAIL_RESOURCE_NOT_IMPLEMENTED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_DETAIL],
        );
    }

    #[CoversApiOperation('GET', '/companies', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCompanyCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/companies', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCompanyCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function companyUri(string $uuid): string
    {
        return '/companies/' . $uuid;
    }
}
