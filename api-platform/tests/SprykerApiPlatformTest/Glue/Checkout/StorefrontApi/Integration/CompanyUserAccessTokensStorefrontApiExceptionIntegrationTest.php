<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the error surface of the company-user-access-tokens resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUserAccessTokensStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUserAccessTokensStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ID_COMPANY_USER = 'idCompanyUser';

    protected const string UNKNOWN_COMPANY_USER_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/company-user-access-tokens', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCompanyUserAccessTokensThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => static::UNKNOWN_COMPANY_USER_UUID,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/company-user-access-tokens', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCompanyUserAccessTokensThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => static::UNKNOWN_COMPANY_USER_UUID,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The resource declares 401 for a company user that "could not be authenticated", and a
     * well-formed uuid belonging to somebody else is the case that distinguishes that from a
     * missing or malformed one: it passes validation and is found, and must still be refused.
     */
    #[CoversApiOperation('POST', '/company-user-access-tokens', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenACompanyUserOfAnotherCustomerWhenPostCompanyUserAccessTokensThenItRespondsUnauthorized(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveUnpublishedCompanyUserForNewCustomer();
        $this->tester->arrangeCompanyUserOfAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => $otherCompanyUserTransfer->getUuidOrFail(),
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
