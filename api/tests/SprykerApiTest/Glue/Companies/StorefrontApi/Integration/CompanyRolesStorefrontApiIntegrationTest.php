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
 * Full-layer integration for the company-roles resource: the roles an authenticated company user
 * holds, and any role of its company by uuid, read over the real stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompanyRolesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyRolesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_COMPANY_ROLES_MINE = '/company-roles/mine';

    protected const string ATTRIBUTE_NAME = 'name';

    protected CompaniesApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/company-roles/mine')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenARoleAssignedToTheCompanyUserWhenGetMyRolesThenThatRoleIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyRoleTransfer = $this->tester->arrangeCompanyRole($companyUserTransfer);
        // Creating a company assigns its default role to every company user it gets, so the
        // assignment is replaced wholesale to make the expected collection exactly one role.
        $this->tester->assignCompanyRoles($companyUserTransfer, [$companyRoleTransfer]);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_COMPANY_ROLES_MINE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame([$companyRoleTransfer->getUuid()], array_column($data, static::JSON_API_KEY_ID));
        $this->assertSame(
            $companyRoleTransfer->getName(),
            $data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyRoleTransfer->getNameOrFail(),
            'isDefault' => $companyRoleTransfer->getIsDefault(),
        ]);
    }

    #[CoversApiOperation('GET', '/company-roles/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenARoleOfTheOwnCompanyWhenGetRoleByUuidThenItIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $companyRoleTransfer = $this->tester->arrangeCompanyRole($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->companyRoleUri((string)$companyRoleTransfer->getUuid()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($companyRoleTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $companyRoleTransfer->getName(),
            $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $companyRoleTransfer->getNameOrFail(),
            'isDefault' => $companyRoleTransfer->getIsDefault(),
        ]);
    }

    protected function companyRoleUri(string $uuid): string
    {
        return '/company-roles/' . $uuid;
    }
}
