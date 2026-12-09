<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the company-user-access-tokens resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CompanyUserAccessTokensValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CompanyUserAccessTokensValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ID_COMPANY_USER = 'idCompanyUser';

    protected const string COMPANY_USER_UUID_BLANK = '';

    protected const string COMPANY_USER_UUID_MALFORMED = 'not-a-uuid';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/company-user-access-tokens', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('company-user-access-tokens', 'idCompanyUser', 'NotBlank')]
    public function testGivenABlankCompanyUserIdentifierWhenPostCompanyUserAccessTokensThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => static::COMPANY_USER_UUID_BLANK,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ID_COMPANY_USER);
    }

    #[CoversApiOperation('POST', '/company-user-access-tokens', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('company-user-access-tokens', 'idCompanyUser', 'Uuid')]
    public function testGivenAMalformedCompanyUserIdentifierWhenPostCompanyUserAccessTokensThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCompanyUserAccessToken([
            static::ATTRIBUTE_ID_COMPANY_USER => static::COMPANY_USER_UUID_MALFORMED,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ID_COMPANY_USER);
    }
}
