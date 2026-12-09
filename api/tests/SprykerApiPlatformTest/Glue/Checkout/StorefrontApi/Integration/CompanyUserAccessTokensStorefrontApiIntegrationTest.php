<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the company-user-access-tokens resource: an authenticated customer
 * exchanges one of their company users for a token scoped to it.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUserAccessTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUserAccessTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ID_COMPANY_USER = 'idCompanyUser';

    protected const string ATTRIBUTE_ACCESS_TOKEN = 'accessToken';

    protected const string ATTRIBUTE_TOKEN_TYPE = 'tokenType';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/company-user-access-tokens')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenACompanyUserOfTheAuthenticatedCustomerWhenPostCompanyUserAccessTokensThenATokenIsIssued(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeCompanyUserOfAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => $companyUserTransfer->getUuidOrFail(),
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_ACCESS_TOKEN]);
        $this->assertSame(static::TOKEN_TYPE_BEARER, $attributes[static::ATTRIBUTE_TOKEN_TYPE]);
        $this->assertResponseAttributes($response, [
            'tokenType' => static::TOKEN_TYPE_BEARER,
        ]);
        $this->assertResponseAttributesPresent($response, ['accessToken', 'refreshToken', 'expiresIn']);
    }
}
