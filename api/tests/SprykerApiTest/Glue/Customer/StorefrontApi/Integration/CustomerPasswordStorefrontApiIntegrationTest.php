<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCustomerPasswordAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Zed\Customer\CustomerConfig;
use Spryker\Zed\Kernel\ClassResolver\Config\BundleConfigResolver;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customer-password resource: the real firewall authenticates the
 * request and the real Zed customer facade verifies the current password and applies the new one.
 *
 * A password change for someone else's customer reference is answered with 403 rather than 404 —
 * a 404 would turn the endpoint into a customer-reference enumeration oracle — so no test here
 * expects a not-found response.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerPasswordStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomerPasswordStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_NEW_PASSWORD_MISMATCH = 'Value in field newPassword should be identical to value in the confirmPassword field.';

    protected const string RESOURCE_CUSTOMER_PASSWORD = 'customer-password';

    /**
     * What `customer.databuilder.xml` seeds; any other value fails the current-password check first.
     */
    protected const string CURRENT_PASSWORD = 'testPassword1_';

    protected const string NEW_PASSWORD = 'NewP@ssw0rd123!';

    protected const string WRONG_CURRENT_PASSWORD = 'NotTheCurrentP@ss1!';

    /**
     * Regex-valid and exactly one character under the 12 minimum, so only the length rule fires.
     */
    protected const string PASSWORD_TOO_SHORT = 'Ab1!cdefghi';

    /**
     * Long enough and otherwise valid, so only the character-class rule fires.
     */
    protected const string PASSWORD_WITHOUT_SPECIAL_CHARACTER = 'Abcdefghij12';

    protected const int PASSWORD_MAX_LENGTH = 128;

    protected const string PASSWORD_BLANK = '';

    protected const string FOREIGN_CUSTOMER_REFERENCE = 'foreign-customer-reference';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}')]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedCustomerWhenItsOwnPasswordIsChangedThenItRespondsNoContent(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_BAD_REQUEST)]
    public function testGivenAWrongCurrentPasswordWhenThePasswordIsChangedThenItRespondsBadRequest(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::WRONG_CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CustomersRestApiConfig::RESPONSE_CODE_INVALID_PASSWORD,
            CustomersRestApiConfig::RESPONSE_DETAILS_INVALID_PASSWORD,
        );
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheAttemptLimitIsReachedWhenThePasswordIsChangedThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $this->reachPasswordChangeAttemptLimit($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_TOO_MANY_REQUESTS,
            CustomersRestApiConfig::RESPONSE_CODE_CUSTOMER_PASSWORD_CHANGE_LIMIT_EXCEEDED,
            CustomersRestApiConfig::RESPONSE_MESSAGE_CUSTOMER_PASSWORD_CHANGE_LIMIT_EXCEEDED,
        );
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAConfirmationThatDoesNotMatchWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD . 'x'),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CustomersRestApiConfig::RESPONSE_CODE_PASSWORDS_DONT_MATCH,
            static::RESPONSE_DETAIL_NEW_PASSWORD_MISMATCH,
        );
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-password', 'password', 'NotBlank')]
    public function testGivenABlankCurrentPasswordWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::PASSWORD_BLANK, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerPasswordAttributesTransfer::PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-password', 'newPassword', 'NotBlank')]
    #[CoversApiValidation('customer-password', 'confirmPassword', 'NotBlank')]
    public function testGivenABlankNewPasswordWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::PASSWORD_BLANK, static::PASSWORD_BLANK),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerPasswordAttributesTransfer::NEW_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-password', 'newPassword', Rule::LENGTH_MIN)]
    #[CoversApiValidation('customer-password', 'confirmPassword', Rule::LENGTH_MIN)]
    public function testGivenANewPasswordUnderTheMinimumLengthWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::PASSWORD_TOO_SHORT, static::PASSWORD_TOO_SHORT),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerPasswordAttributesTransfer::NEW_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-password', 'newPassword', Rule::LENGTH_MAX)]
    #[CoversApiValidation('customer-password', 'confirmPassword', Rule::LENGTH_MAX)]
    public function testGivenANewPasswordOverTheMaximumLengthWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $overlongPassword = $this->buildOverlongPassword();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, $overlongPassword, $overlongPassword),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerPasswordAttributesTransfer::NEW_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-password', 'newPassword', 'Regex')]
    public function testGivenANewPasswordWithoutASpecialCharacterWhenThePasswordIsChangedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(
                static::CURRENT_PASSWORD,
                static::PASSWORD_WITHOUT_SPECIAL_CHARACTER,
                static::PASSWORD_WITHOUT_SPECIAL_CHARACTER,
            ),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerPasswordAttributesTransfer::NEW_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenThePasswordIsChangedThenItRespondsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenThePasswordIsChangedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->passwordUri($customerTransfer),
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/customer-password/{customerReference}', Response::HTTP_FORBIDDEN)]
    public function testGivenAForeignCustomerReferenceWhenThePasswordIsChangedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/customer-password/' . static::FOREIGN_CUSTOMER_REFERENCE,
            $this->encodePasswordBody(static::CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert — 403 rather than 404, so the endpoint cannot be used to probe customer references.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            CustomersRestApiConfig::RESPONSE_CODE_CUSTOMER_UNAUTHORIZED,
            CustomersRestApiConfig::RESPONSE_DETAILS_CUSTOMER_UNAUTHORIZED,
        );
    }

    protected function reachPasswordChangeAttemptLimit(CustomerTransfer $customerTransfer): void
    {
        $passwordChangeAttemptLimit = $this->getCustomerConfig()->getPasswordChangeAttemptLimit();

        for ($attempt = 0; $attempt < $passwordChangeAttemptLimit; $attempt++) {
            $this->tester->handleApiRequest(
                'PATCH',
                $this->passwordUri($customerTransfer),
                $this->encodePasswordBody(static::WRONG_CURRENT_PASSWORD, static::NEW_PASSWORD, static::NEW_PASSWORD),
            );
        }
    }

    protected function getCustomerConfig(): CustomerConfig
    {
        // The limit is project configuration, so the project's config class answers it when there is one.
        /** @var \Spryker\Zed\Customer\CustomerConfig $customerConfig */
        $customerConfig = (new BundleConfigResolver())->resolve(CustomerConfig::class);

        return $customerConfig;
    }

    protected function passwordUri(CustomerTransfer $customerTransfer): string
    {
        return '/customer-password/' . $customerTransfer->getCustomerReference();
    }

    protected function buildOverlongPassword(): string
    {
        return static::NEW_PASSWORD . str_repeat('a', static::PASSWORD_MAX_LENGTH + 1 - strlen(static::NEW_PASSWORD));
    }

    protected function encodePasswordBody(string $password, string $newPassword, string $confirmPassword): string
    {
        return $this->tester->encodeJsonApiBody(static::RESOURCE_CUSTOMER_PASSWORD, [
            RestCustomerPasswordAttributesTransfer::PASSWORD => $password,
            RestCustomerPasswordAttributesTransfer::NEW_PASSWORD => $newPassword,
            RestCustomerPasswordAttributesTransfer::CONFIRM_PASSWORD => $confirmPassword,
        ]);
    }
}
