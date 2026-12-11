<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CompanyBusinessUnitsRestApi\CompanyBusinessUnitsRestApiConfig;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-business-units error surface: the firewall denials, the
 * ownership 404 and the legacy 501 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyBusinessUnitsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_COMPANY_BUSINESS_UNITS_MINE = '/company-business-units/mine';

    protected const string URI_COMPANY_BUSINESS_UNITS = '/company-business-units';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-business-units/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetMyBusinessUnitsThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-business-units/mine', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetMyBusinessUnitsThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-business-units/mine', status: Response::HTTP_FORBIDDEN)]
    public function testGivenAnUnpublishedCompanyUserWhenGetMyBusinessUnitsThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUserWithoutStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS_MINE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_DETAIL_COMPANY_USER_NOT_SELECTED,
        );
    }

    #[CoversApiOperation('GET', '/company-business-units/mine', status: Response::HTTP_NOT_FOUND)]
    public function testGivenACompanyUserWithoutABusinessUnitWhenGetMyBusinessUnitsThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->detachCompanyBusinessUnit($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS_MINE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_CODE_COMPANY_BUSINESS_UNIT_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_DETAIL_COMPANY_BUSINESS_UNIT_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetBusinessUnitByUuidThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetBusinessUnitByUuidThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any business unit is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetBusinessUnitByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_CODE_COMPANY_BUSINESS_UNIT_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_DETAIL_COMPANY_BUSINESS_UNIT_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenABusinessUnitOfAnotherCompanyWhenGetBusinessUnitByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->companyBusinessUnitUri((string)$foreignCompanyUserTransfer->getCompanyBusinessUnitOrFail()->getUuid()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_CODE_COMPANY_BUSINESS_UNIT_NOT_FOUND,
            CompanyBusinessUnitsRestApiConfig::RESPONSE_DETAIL_COMPANY_BUSINESS_UNIT_NOT_FOUND,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 501 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/company-business-units')]
    #[CoversApiOperation('GET', '/company-business-units', status: Response::HTTP_NOT_IMPLEMENTED)]
    public function testGivenAnAuthenticatedCompanyUserWhenGetBusinessUnitCollectionThenItRespondsNotImplemented(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NOT_IMPLEMENTED);
        $this->assertSame(
            CompanyBusinessUnitsRestApiConfig::RESPONSE_DETAIL_RESOURCE_NOT_IMPLEMENTED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_DETAIL],
        );
    }

    #[CoversApiOperation('GET', '/company-business-units', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetBusinessUnitCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-business-units', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetBusinessUnitCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function companyBusinessUnitUri(string $uuid): string
    {
        return '/company-business-units/' . $uuid;
    }
}
