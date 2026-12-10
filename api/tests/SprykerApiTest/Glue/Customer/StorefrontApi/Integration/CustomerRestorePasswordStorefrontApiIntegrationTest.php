<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCustomerRestorePasswordAttributesTransfer;
use Orm\Zed\Customer\Persistence\SpyCustomerQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Zed\Customer\Business\CustomerFacade;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customer-restore-password resource: the restore key is the one the
 * real Zed customer facade issued, and the real facade applies the new password.
 *
 * The endpoint is public by design — it is reached with a key, not a token — and an unknown key is
 * answered with 422 rather than 404, so the endpoint cannot be used to probe which keys exist.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerRestorePasswordStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomerRestorePasswordStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_PASSWORD_MISMATCH = 'Value in field password should be identical to value in the confirmPassword field.';

    protected const string RESOURCE_CUSTOMER_RESTORE_PASSWORD = 'customer-restore-password';

    protected const string NEW_PASSWORD = 'NewP@ssw0rd123!';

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

    protected const string RESTORE_PASSWORD_KEY_BLANK = '';

    protected const string UNKNOWN_RESTORE_PASSWORD_KEY = 'unknown-restore-password-key';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}')]
    #[CoversApiRequestAttributes]
    public function testGivenAValidRestoreKeyWhenTheNewPasswordIsSubmittedThenItRespondsNoContent(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody($restorePasswordKey, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownRestoreKeyWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri(static::UNKNOWN_RESTORE_PASSWORD_KEY),
            $this->encodeRestoreBody(static::UNKNOWN_RESTORE_PASSWORD_KEY, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert — 422 rather than 404, so an unknown key is indistinguishable from a rejected one.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CustomersRestApiConfig::RESPONSE_CODE_RESTORE_PASSWORD_KEY_INVALID,
            CustomersRestApiConfig::RESPONSE_DETAILS_RESTORE_PASSWORD_KEY_INVALID,
        );
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAConfirmationThatDoesNotMatchWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody($restorePasswordKey, static::NEW_PASSWORD, static::NEW_PASSWORD . 'x'),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CustomersRestApiConfig::RESPONSE_CODE_PASSWORDS_DONT_MATCH,
            static::RESPONSE_DETAIL_PASSWORD_MISMATCH,
        );
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-restore-password', 'restorePasswordKey', 'NotBlank')]
    public function testGivenABlankRestoreKeyInTheBodyWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody(static::RESTORE_PASSWORD_KEY_BLANK, static::NEW_PASSWORD, static::NEW_PASSWORD),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerRestorePasswordAttributesTransfer::RESTORE_PASSWORD_KEY);
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-restore-password', 'password', 'NotBlank')]
    #[CoversApiValidation('customer-restore-password', 'confirmPassword', 'NotBlank')]
    public function testGivenABlankPasswordWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody($restorePasswordKey, static::PASSWORD_BLANK, static::PASSWORD_BLANK),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerRestorePasswordAttributesTransfer::PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-restore-password', 'password', Rule::LENGTH_MIN)]
    #[CoversApiValidation('customer-restore-password', 'confirmPassword', Rule::LENGTH_MIN)]
    public function testGivenAPasswordUnderTheMinimumLengthWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody($restorePasswordKey, static::PASSWORD_TOO_SHORT, static::PASSWORD_TOO_SHORT),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerRestorePasswordAttributesTransfer::PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-restore-password', 'password', Rule::LENGTH_MAX)]
    #[CoversApiValidation('customer-restore-password', 'confirmPassword', Rule::LENGTH_MAX)]
    public function testGivenAPasswordOverTheMaximumLengthWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();
        $overlongPassword = $this->buildOverlongPassword();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody($restorePasswordKey, $overlongPassword, $overlongPassword),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerRestorePasswordAttributesTransfer::PASSWORD);
    }

    #[CoversApiOperation('PATCH', '/customer-restore-password/{restorePasswordKey}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-restore-password', 'password', 'Regex')]
    public function testGivenAPasswordWithoutASpecialCharacterWhenTheNewPasswordIsSubmittedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $restorePasswordKey = $this->arrangeRestorePasswordKey();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            $this->restoreUri($restorePasswordKey),
            $this->encodeRestoreBody(
                $restorePasswordKey,
                static::PASSWORD_WITHOUT_SPECIAL_CHARACTER,
                static::PASSWORD_WITHOUT_SPECIAL_CHARACTER,
            ),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCustomerRestorePasswordAttributesTransfer::PASSWORD);
    }

    /**
     * Issues a restore key the way the stack itself does, so the test never fabricates one.
     */
    protected function arrangeRestorePasswordKey(): string
    {
        $customerTransfer = $this->tester->haveCustomer();

        (new CustomerFacade())->sendPasswordRestoreMail(
            (new CustomerTransfer())->setEmail($customerTransfer->getEmail()),
        );

        $customerEntity = SpyCustomerQuery::create()->findOneByEmail($customerTransfer->getEmail());

        return (string)$customerEntity?->getRestorePasswordKey();
    }

    protected function restoreUri(string $restorePasswordKey): string
    {
        return '/customer-restore-password/' . $restorePasswordKey;
    }

    protected function buildOverlongPassword(): string
    {
        return static::NEW_PASSWORD . str_repeat('a', static::PASSWORD_MAX_LENGTH + 1 - strlen(static::NEW_PASSWORD));
    }

    protected function encodeRestoreBody(string $restorePasswordKey, string $password, string $confirmPassword): string
    {
        return $this->tester->encodeJsonApiBody(static::RESOURCE_CUSTOMER_RESTORE_PASSWORD, [
            RestCustomerRestorePasswordAttributesTransfer::RESTORE_PASSWORD_KEY => $restorePasswordKey,
            RestCustomerRestorePasswordAttributesTransfer::PASSWORD => $password,
            RestCustomerRestorePasswordAttributesTransfer::CONFIRM_PASSWORD => $confirmPassword,
        ]);
    }
}
