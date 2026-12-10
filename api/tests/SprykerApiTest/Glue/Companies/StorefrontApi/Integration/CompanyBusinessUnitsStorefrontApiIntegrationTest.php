<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-business-units resource: the business units an
 * authenticated company user is assigned to, read over the real stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyBusinessUnitsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_BUSINESS_UNITS_MINE = '/company-business-units/mine';

    protected const string ATTRIBUTE_NAME = 'name';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-business-units/mine')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedCompanyUserWhenGetMyBusinessUnitsThenItsBusinessUnitIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyBusinessUnitTransfer = $companyUserTransfer->getCompanyBusinessUnitOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_BUSINESS_UNITS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame(
            [$companyBusinessUnitTransfer->getUuid()],
            array_column($data, static::JSON_API_KEY_ID),
        );
        $this->assertSame(
            $companyBusinessUnitTransfer->getName(),
            $data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyBusinessUnitTransfer->getNameOrFail(),
            'email' => $companyBusinessUnitTransfer->getEmail(),
            'phone' => $companyBusinessUnitTransfer->getPhone(),
            'iban' => $companyBusinessUnitTransfer->getIban(),
            'bic' => $companyBusinessUnitTransfer->getBic(),
            'externalUrl' => $companyBusinessUnitTransfer->getExternalUrl(),
        ]);
    }

    #[CoversApiOperation('GET', '/company-business-units/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenABusinessUnitOfTheOwnCompanyWhenGetBusinessUnitByUuidThenItIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyBusinessUnitTransfer = $companyUserTransfer->getCompanyBusinessUnitOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->companyBusinessUnitUri((string)$companyBusinessUnitTransfer->getUuid()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($companyBusinessUnitTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $companyBusinessUnitTransfer->getName(),
            $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyBusinessUnitTransfer->getNameOrFail(),
            'email' => $companyBusinessUnitTransfer->getEmail(),
            'phone' => $companyBusinessUnitTransfer->getPhone(),
            'iban' => $companyBusinessUnitTransfer->getIban(),
            'bic' => $companyBusinessUnitTransfer->getBic(),
            'externalUrl' => $companyBusinessUnitTransfer->getExternalUrl(),
        ]);
    }

    protected function companyBusinessUnitUri(string $uuid): string
    {
        return '/company-business-units/' . $uuid;
    }
}
