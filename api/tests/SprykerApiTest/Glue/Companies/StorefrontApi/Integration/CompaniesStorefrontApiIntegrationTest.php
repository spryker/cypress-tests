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
 * Full-layer integration for the companies resource: the company an authenticated company user
 * belongs to, read over the real stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompaniesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompaniesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANIES_MINE = '/companies/mine';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_IS_ACTIVE = 'isActive';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/companies/mine')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedCompanyUserWhenGetMyCompanyThenItsCompanyIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANIES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        // BC: the legacy endpoint answered with a collection envelope holding the single company.
        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $companyTransfer = $companyUserTransfer->getCompanyOrFail();

        $this->assertCount(1, $data);
        $this->assertSame($companyTransfer->getUuid(), $data[0][static::JSON_API_KEY_ID]);
        $this->assertSame($companyTransfer->getName(), $data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME]);
        $this->assertTrue($data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_ACTIVE]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyTransfer->getNameOrFail(),
            static::ATTRIBUTE_IS_ACTIVE => true,
            'status' => $companyTransfer->getStatus(),
        ]);
    }

    #[CoversApiOperation('GET', '/companies/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTheCompanyOfTheAuthenticatedCompanyUserWhenGetCompanyByUuidThenItIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyTransfer = $companyUserTransfer->getCompanyOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUri((string)$companyTransfer->getUuid()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($companyTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame($companyTransfer->getName(), $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyTransfer->getNameOrFail(),
            static::ATTRIBUTE_IS_ACTIVE => $companyTransfer->getIsActive(),
            'status' => $companyTransfer->getStatus(),
        ]);
    }

    protected function companyUri(string $uuid): string
    {
        return '/companies/' . $uuid;
    }
}
