<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customer-scoped confirmation route. Unlike `/customer-confirmation`
 * it answers with the confirmed customer, so the assertions reach into the returned attributes.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomersConfirmRegistrationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersConfirmRegistrationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_CUSTOMERS_CONFIRM_REGISTRATION = 'customers-confirm-registration';

    protected const string ATTRIBUTE_EMAIL = 'email';

    protected const string REGISTRATION_KEY_BLANK = '';

    protected const int REGISTRATION_KEY_MAX_LENGTH = 150;

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/customers/{customerReference}/confirm-registration')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnUnconfirmedCustomerWhenItsRegistrationIsConfirmedThenTheCustomerIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->confirmRegistrationUri((string)$customerTransfer->getCustomerReference()),
            $this->encodeConfirmRegistrationBody((string)$customerTransfer->getRegistrationKey()),
        );

        // Assert
        // 201, not the 200 the schema's openapiContext documents: the operation declares no
        // `status`, so API Platform's POST default stands. The documented value is wrong.
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($customerTransfer->getEmail(), $attributes[static::ATTRIBUTE_EMAIL]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_EMAIL => $customerTransfer->getEmail(),
            'firstName' => $customerTransfer->getFirstName(),
            'lastName' => $customerTransfer->getLastName(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'salutation',
            'gender',
            'dateOfBirth',
            'createdAt',
            'updatedAt',
        ]);
    }

    /**
     * A blank key trips both constraints the schema declares on it — `NotBlank` and the minimum
     * length of one — so one request is what actually proves both, rather than two identical ones.
     */
    #[CoversApiOperation('POST', '/customers/{customerReference}/confirm-registration', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers-confirm-registration', 'registrationKey', 'NotBlank')]
    #[CoversApiValidation('customers-confirm-registration', 'registrationKey', Rule::LENGTH_MIN)]
    public function testGivenABlankRegistrationKeyWhenTheRegistrationIsConfirmedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->confirmRegistrationUri((string)$customerTransfer->getCustomerReference()),
            $this->encodeConfirmRegistrationBody(static::REGISTRATION_KEY_BLANK),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::REGISTRATION_KEY);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/confirm-registration', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customers-confirm-registration', 'registrationKey', Rule::LENGTH_MAX)]
    public function testGivenARegistrationKeyExceedingMaxLengthWhenTheRegistrationIsConfirmedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            $this->confirmRegistrationUri((string)$customerTransfer->getCustomerReference()),
            $this->encodeConfirmRegistrationBody(str_repeat('a', static::REGISTRATION_KEY_MAX_LENGTH + 1)),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::REGISTRATION_KEY);
    }

    protected function confirmRegistrationUri(string $customerReference): string
    {
        return sprintf('/customers/%s/confirm-registration', $customerReference);
    }

    protected function encodeConfirmRegistrationBody(string $registrationKey): string
    {
        return $this->tester->encodeJsonApiBody(
            static::RESOURCE_CUSTOMERS_CONFIRM_REGISTRATION,
            [CustomerTransfer::REGISTRATION_KEY => $registrationKey],
        );
    }
}
