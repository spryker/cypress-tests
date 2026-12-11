<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CompanyBusinessUnitAddressesRestApi\CompanyBusinessUnitAddressesRestApiConfig;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-business-unit-addresses error surface: the firewall
 * denials, the ownership 404 and the legacy 501 are produced by the real stack, no stubbed error
 * responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyBusinessUnitAddressesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitAddressesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string URI_COMPANY_BUSINESS_UNIT_ADDRESSES = '/company-business-unit-addresses';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-business-unit-addresses/{uuid}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetAddressByUuidThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitAddressUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-business-unit-addresses/{uuid}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAddressByUuidThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any address is looked up.
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitAddressUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/company-business-unit-addresses/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetAddressByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyBusinessUnitAddressUri(static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyBusinessUnitAddressesRestApiConfig::RESPONSE_CODE_COMPANY_BUSINESS_UNIT_ADDRESS_NOT_FOUND,
            CompanyBusinessUnitAddressesRestApiConfig::RESPONSE_DETAIL_COMPANY_BUSINESS_UNIT_ADDRESS_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/company-business-unit-addresses/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnAddressOfAnotherCompanyWhenGetAddressByUuidThenItRespondsNotFound(): void
    {
        // Arrange
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $foreignAddressTransfer = $this->tester->arrangeCompanyBusinessUnitAddress($foreignCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->companyBusinessUnitAddressUri((string)$foreignAddressTransfer->getUuid()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CompanyBusinessUnitAddressesRestApiConfig::RESPONSE_CODE_COMPANY_BUSINESS_UNIT_ADDRESS_NOT_FOUND,
            CompanyBusinessUnitAddressesRestApiConfig::RESPONSE_DETAIL_COMPANY_BUSINESS_UNIT_ADDRESS_NOT_FOUND,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 501 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/company-business-unit-addresses')]
    #[CoversApiOperation('GET', '/company-business-unit-addresses', status: Response::HTTP_NOT_IMPLEMENTED)]
    public function testGivenAnAuthenticatedCompanyUserWhenGetAddressCollectionThenItRespondsNotImplemented(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNIT_ADDRESSES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NOT_IMPLEMENTED);
        $this->assertSame(
            CompanyBusinessUnitAddressesRestApiConfig::RESPONSE_DETAIL_RESOURCE_NOT_IMPLEMENTED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_DETAIL],
        );
    }

    #[CoversApiOperation('GET', '/company-business-unit-addresses', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetAddressCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNIT_ADDRESSES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/company-business-unit-addresses', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAddressCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNIT_ADDRESSES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function companyBusinessUnitAddressUri(string $uuid): string
    {
        return '/company-business-unit-addresses/' . $uuid;
    }
}
