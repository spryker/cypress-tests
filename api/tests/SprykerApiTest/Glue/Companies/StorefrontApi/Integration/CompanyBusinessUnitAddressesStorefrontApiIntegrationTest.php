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
 * Full-layer integration for the company-business-unit-addresses resource: an address of the
 * authenticated company user's own company, read over the real stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyBusinessUnitAddressesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitAddressesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ADDRESS1 = 'address1';

    protected const string ATTRIBUTE_CITY = 'city';

    protected const string ATTRIBUTE_ISO2_CODE = 'iso2Code';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-business-unit-addresses/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAddressOfTheOwnCompanyWhenGetAddressByUuidThenItIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyUnitAddressTransfer = $this->tester->arrangeCompanyBusinessUnitAddress($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->companyBusinessUnitAddressUri((string)$companyUnitAddressTransfer->getUuid()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($companyUnitAddressTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame($companyUnitAddressTransfer->getAddress1(), $attributes[static::ATTRIBUTE_ADDRESS1]);
        $this->assertSame($companyUnitAddressTransfer->getCity(), $attributes[static::ATTRIBUTE_CITY]);
        $this->assertSame($companyUnitAddressTransfer->getIso2Code(), $attributes[static::ATTRIBUTE_ISO2_CODE]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ADDRESS1 => $companyUnitAddressTransfer->getAddress1(),
            'address2' => $companyUnitAddressTransfer->getAddress2(),
            'address3' => $companyUnitAddressTransfer->getAddress3(),
            static::ATTRIBUTE_CITY => $companyUnitAddressTransfer->getCity(),
            'zipCode' => $companyUnitAddressTransfer->getZipCode(),
            static::ATTRIBUTE_ISO2_CODE => $companyUnitAddressTransfer->getIso2Code(),
            'phone' => $companyUnitAddressTransfer->getPhone(),
            'comment' => $companyUnitAddressTransfer->getComment(),
        ]);
    }

    protected function companyBusinessUnitAddressUri(string $uuid): string
    {
        return '/company-business-unit-addresses/' . $uuid;
    }
}
