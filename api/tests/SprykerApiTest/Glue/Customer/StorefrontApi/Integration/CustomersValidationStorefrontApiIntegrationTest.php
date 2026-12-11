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
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the customers resource: every constraint the generated resource declares,
 * exercised against the operation whose validation group activates it.
 *
 * The create group guards a full payload, so a blank field there is a `NotBlank` violation. The
 * update group carries `source => optional` on every constraint, which makes each one fire only when
 * the PATCH body actually carries the field — so an update test always sends the field it wants
 * rejected and nothing else.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomersValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string VALID_PASSWORD = '$SecureP@ssw0rd123#';

    protected const string BLANK = '';

    protected const int NAME_MAX_LENGTH = 100;

    protected const int PHONE_MAX_LENGTH = 255;

    protected const int PASSWORD_MAX_LENGTH = 128;

    /**
     * Regex-valid and exactly one character under the 12 minimum, so only the length rule fires.
     */
    protected const string PASSWORD_TOO_SHORT = 'Ab1!cdefghi';

    /**
     * Long enough and otherwise valid, so only the character-class rule fires.
     */
    protected const string PASSWORD_WITHOUT_SPECIAL_CHARACTER = 'Abcdefghij12';

    protected const string MALFORMED_EMAIL = 'not-an-email';

    protected const string UNKNOWN_GENDER = 'Unknown';

    protected const string UNKNOWN_SALUTATION = 'Sir';

    protected const string MALFORMED_DATE_OF_BIRTH = 'not-a-date';

    protected const string ATTRIBUTE_CONFIRM_PASSWORD = 'confirmPassword';

    protected const string ATTRIBUTE_ACCEPTED_TERMS = 'acceptedTerms';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'email', 'NotBlank')]
    #[CoversApiValidation('customers', 'gender', 'NotBlank')]
    #[CoversApiValidation('customers', 'salutation', 'NotBlank')]
    #[CoversApiValidation('customers', 'firstName', 'NotBlank')]
    #[CoversApiValidation('customers', 'lastName', 'NotBlank')]
    #[CoversApiValidation('customers', 'password', 'NotBlank')]
    #[CoversApiValidation('customers', 'confirmPassword', 'NotBlank')]
    public function testGivenEveryRequiredFieldBlankWhenPostCustomerThenEachOneIsRejected(): void
    {
        // Arrange
        $requiredAttributes = [
            CustomerTransfer::EMAIL,
            CustomerTransfer::GENDER,
            CustomerTransfer::SALUTATION,
            CustomerTransfer::FIRST_NAME,
            CustomerTransfer::LAST_NAME,
            CustomerTransfer::PASSWORD,
            static::ATTRIBUTE_CONFIRM_PASSWORD,
        ];

        // Act
        $response = $this->postRegistration(array_fill_keys($requiredAttributes, static::BLANK));

        // Assert
        foreach ($requiredAttributes as $attribute) {
            $this->assertValidationFailedForAttribute($response, $attribute);
        }
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'acceptedTerms', 'IsTrue')]
    public function testGivenTheTermsFlagIsFalseWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([static::ATTRIBUTE_ACCEPTED_TERMS => false]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ACCEPTED_TERMS);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'email', 'Email')]
    public function testGivenAMalformedEmailWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([CustomerTransfer::EMAIL => static::MALFORMED_EMAIL]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::EMAIL);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'gender', 'Choice')]
    public function testGivenAGenderOutsideTheChoicesWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([CustomerTransfer::GENDER => static::UNKNOWN_GENDER]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::GENDER);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'salutation', 'Choice')]
    public function testGivenASalutationOutsideTheChoicesWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([CustomerTransfer::SALUTATION => static::UNKNOWN_SALUTATION]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::SALUTATION);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'firstName', Rule::LENGTH_MAX)]
    public function testGivenAFirstNameOverTheMaximumLengthWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([CustomerTransfer::FIRST_NAME => $this->overlongName()]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::FIRST_NAME);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'lastName', Rule::LENGTH_MAX)]
    public function testGivenALastNameOverTheMaximumLengthWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration([CustomerTransfer::LAST_NAME => $this->overlongName()]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::LAST_NAME);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', Rule::LENGTH_MIN)]
    #[CoversApiValidation('customers', 'confirmPassword', Rule::LENGTH_MIN)]
    public function testGivenAPasswordUnderTheMinimumLengthWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration($this->passwordPair(static::PASSWORD_TOO_SHORT));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CONFIRM_PASSWORD);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', Rule::LENGTH_MAX)]
    #[CoversApiValidation('customers', 'confirmPassword', Rule::LENGTH_MAX)]
    public function testGivenAPasswordOverTheMaximumLengthWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration($this->passwordPair($this->overlongPassword()));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CONFIRM_PASSWORD);
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', 'Regex')]
    public function testGivenAPasswordWithoutASpecialCharacterWhenPostCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->postRegistration($this->passwordPair(static::PASSWORD_WITHOUT_SPECIAL_CHARACTER));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'email', 'NotBlank')]
    #[CoversApiValidation('customers', 'gender', 'NotBlank')]
    #[CoversApiValidation('customers', 'salutation', 'NotBlank')]
    #[CoversApiValidation('customers', 'firstName', 'NotBlank')]
    #[CoversApiValidation('customers', 'lastName', 'NotBlank')]
    public function testGivenBlankProfileFieldsWhenPatchCustomerThenEachOneIsRejected(): void
    {
        // Arrange
        $guardedAttributes = [
            CustomerTransfer::EMAIL,
            CustomerTransfer::GENDER,
            CustomerTransfer::SALUTATION,
            CustomerTransfer::FIRST_NAME,
            CustomerTransfer::LAST_NAME,
        ];

        // Act
        $response = $this->patchProfile(array_fill_keys($guardedAttributes, static::BLANK));

        // Assert
        foreach ($guardedAttributes as $attribute) {
            $this->assertValidationFailedForAttribute($response, $attribute);
        }
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'email', 'Email')]
    public function testGivenAMalformedEmailWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::EMAIL => static::MALFORMED_EMAIL]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::EMAIL);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'gender', 'Choice')]
    public function testGivenAGenderOutsideTheChoicesWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::GENDER => static::UNKNOWN_GENDER]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::GENDER);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'salutation', 'Choice')]
    public function testGivenASalutationOutsideTheChoicesWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::SALUTATION => static::UNKNOWN_SALUTATION]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::SALUTATION);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'firstName', Rule::LENGTH_MAX)]
    public function testGivenAFirstNameOverTheMaximumLengthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::FIRST_NAME => $this->overlongName()]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::FIRST_NAME);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'lastName', Rule::LENGTH_MAX)]
    public function testGivenALastNameOverTheMaximumLengthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::LAST_NAME => $this->overlongName()]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::LAST_NAME);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'phone', Rule::LENGTH_MAX)]
    public function testGivenAPhoneNumberOverTheMaximumLengthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([
            CustomerTransfer::PHONE => str_repeat('1', static::PHONE_MAX_LENGTH + 1),
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PHONE);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'dateOfBirth', 'Date')]
    public function testGivenAMalformedDateOfBirthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile([CustomerTransfer::DATE_OF_BIRTH => static::MALFORMED_DATE_OF_BIRTH]);

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::DATE_OF_BIRTH);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', Rule::LENGTH_MIN)]
    #[CoversApiValidation('customers', 'confirmPassword', Rule::LENGTH_MIN)]
    public function testGivenAPasswordUnderTheMinimumLengthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile($this->passwordPair(static::PASSWORD_TOO_SHORT));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CONFIRM_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', Rule::LENGTH_MAX)]
    #[CoversApiValidation('customers', 'confirmPassword', Rule::LENGTH_MAX)]
    public function testGivenAPasswordOverTheMaximumLengthWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile($this->passwordPair($this->overlongPassword()));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CONFIRM_PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers', 'password', 'Regex')]
    public function testGivenAPasswordWithoutASpecialCharacterWhenPatchCustomerThenItIsRejected(): void
    {
        // Act
        $response = $this->patchProfile($this->passwordPair(static::PASSWORD_WITHOUT_SPECIAL_CHARACTER));

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::PASSWORD);
    }

    /**
     * @param array<string, mixed> $override
     */
    protected function postRegistration(array $override): Response
    {
        return $this->tester->postCustomerRegistration($override);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchProfile(array $attributes): Response
    {
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        return $this->tester->patchCustomer($customerTransfer, $attributes);
    }

    /**
     * Both halves carry the same value so the passwords-match check in the processor cannot be what
     * rejects the request — the constraint under test is.
     *
     * @return array<string, string>
     */
    protected function passwordPair(string $password): array
    {
        return [
            CustomerTransfer::PASSWORD => $password,
            static::ATTRIBUTE_CONFIRM_PASSWORD => $password,
        ];
    }

    protected function overlongName(): string
    {
        return str_repeat('a', static::NAME_MAX_LENGTH + 1);
    }

    protected function overlongPassword(): string
    {
        return static::VALID_PASSWORD . str_repeat(
            'a',
            static::PASSWORD_MAX_LENGTH + 1 - strlen(static::VALID_PASSWORD),
        );
    }
}
