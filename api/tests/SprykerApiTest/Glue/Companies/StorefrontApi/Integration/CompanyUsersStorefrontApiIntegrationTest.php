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
 * Full-layer integration for the company-users resource: the authenticated customer's own company
 * users, and the company users of its company, read over the real stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUsersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUsersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_USERS_MINE = '/company-users/mine';

    protected const string URI_COMPANY_USERS = '/company-users';

    protected const string ATTRIBUTE_IS_ACTIVE = 'isActive';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-users/mine')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenGetMyCompanyUsersThenItsCompanyUserIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame([$companyUserTransfer->getUuid()], array_column($data, static::JSON_API_KEY_ID));
        $this->assertTrue($data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_ACTIVE]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_IS_ACTIVE => true,
            'isDefault' => $companyUserTransfer->getIsDefault(),
        ]);
    }

    #[CoversApiOperation('GET', '/company-users/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPermittedCompanyUserWhenGetCompanyUserByUuidThenItIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantSeeCompanyUsersPermission();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyUserUri((string)$companyUserTransfer->getUuid()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($companyUserTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertTrue($data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_ACTIVE]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_IS_ACTIVE => true,
            'isDefault' => $companyUserTransfer->getIsDefault(),
        ]);
    }

    #[CoversApiOperation('GET', '/company-users')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPermittedCompanyUserWhenGetCompanyUserCollectionThenTheCompanysUsersAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantSeeCompanyUsersPermission();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_USERS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertContains($companyUserTransfer->getUuid(), array_column($data, static::JSON_API_KEY_ID));

        $memberSelector = sprintf('[%d].', (int)array_search($companyUserTransfer->getUuid(), array_column($data, static::JSON_API_KEY_ID), true));
        $this->assertResponseAttributes($response, [
            $memberSelector . static::ATTRIBUTE_IS_ACTIVE => $companyUserTransfer->getIsActive(),
            $memberSelector . 'isDefault' => $companyUserTransfer->getIsDefault(),
        ]);
    }

    protected function companyUserUri(string $uuid): string
    {
        return '/company-users/' . $uuid;
    }
}
