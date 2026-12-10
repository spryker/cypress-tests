<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the password-reset request: the real Zed customer stack decides
 * whether a restore mail goes out, and the endpoint answers the same either way — an unknown
 * address must not become an account-existence oracle.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerForgottenPasswordStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomerForgottenPasswordStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CUSTOMER_FORGOTTEN_PASSWORD = '/customer-forgotten-password';

    protected const string RESOURCE_CUSTOMER_FORGOTTEN_PASSWORD = 'customer-forgotten-password';

    protected const string EMAIL_BLANK = '';

    protected const string EMAIL_MALFORMED = 'not-an-email-address';

    protected const string EMAIL_WITHOUT_ACCOUNT_PATTERN = 'forgotten-password-limit-%s@example.com';

    protected const int PASSWORD_RESET_REQUEST_ATTEMPT_LIMIT = 3;

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/customer-forgotten-password')]
    public function testGivenARegisteredCustomerWhenAPasswordResetIsRequestedThenItIsAccepted(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_FORGOTTEN_PASSWORD,
            $this->encodeForgottenPasswordBody((string)$customerTransfer->getEmail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('POST', '/customer-forgotten-password', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-forgotten-password', 'email', 'NotBlank')]
    public function testGivenABlankEmailWhenAPasswordResetIsRequestedThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_FORGOTTEN_PASSWORD,
            $this->encodeForgottenPasswordBody(static::EMAIL_BLANK),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::EMAIL);
    }

    #[CoversApiOperation('POST', '/customer-forgotten-password', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-forgotten-password', 'email', 'Email')]
    public function testGivenAMalformedEmailWhenAPasswordResetIsRequestedThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_FORGOTTEN_PASSWORD,
            $this->encodeForgottenPasswordBody(static::EMAIL_MALFORMED),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::EMAIL);
    }

    #[CoversApiOperation('POST', '/customer-forgotten-password', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheLimitIsReachedForAnEmailWithoutAccountWhenAPasswordResetIsRequestedThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $email = sprintf(static::EMAIL_WITHOUT_ACCOUNT_PATTERN, uniqid());

        for ($i = 0; $i < static::PASSWORD_RESET_REQUEST_ATTEMPT_LIMIT; $i++) {
            $this->tester->handleApiRequest('POST', static::URI_CUSTOMER_FORGOTTEN_PASSWORD, $this->encodeForgottenPasswordBody($email));
        }

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_FORGOTTEN_PASSWORD,
            $this->encodeForgottenPasswordBody($email),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_TOO_MANY_REQUESTS);
    }

    protected function encodeForgottenPasswordBody(string $email): string
    {
        return $this->tester->encodeJsonApiBody(
            static::RESOURCE_CUSTOMER_FORGOTTEN_PASSWORD,
            [CustomerTransfer::EMAIL => $email],
        );
    }
}
