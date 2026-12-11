<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1 );

namespace SprykerApiTest\Glue\Customer\StorefrontApi;

use SprykerApiTest\Glue\Customer\CustomerApiTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group CustomersCreateStorefrontApiTest
 * Add your own group annotations below this line
 */
class CustomersCreateStorefrontApiTest extends StorefrontApiTestCase
{
    protected CustomerApiTester $tester;

    protected const string STRONG_PASSWORD = '$%uXChange123!@#';

    protected const string WEAK_PASSWORD = 'weak';

    protected const string TOO_LONG_PASSWORD = 'Change!23456pqwertyuiopqwertyuiopqwertyuiopqwertyuiopqwertyuiopqwertyuioppqwertyuiopqwertyuiopqwertyuiopqwertyuiopqwertyuiopqwert';

    protected const string TOO_SHORT_PASSWORD = 'qwe';

    public function testGivenValidDataWhenCreatingCustomerThenCustomerIsCreated(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData([
            'email' => sprintf('test-%s@example.com', time()),
            'salutation' => 'Mr',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'gender' => 'Male',
            'password' => static::STRONG_PASSWORD,
            'confirmPassword' => static::STRONG_PASSWORD,
            'acceptedTerms' => true,
        ]);

        // Act
        $response = $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(201);
        $this->assertJsonContains(['data' => ['type' => 'customers']]);
        $this->assertJsonContains(['data' => ['attributes' => ['email' => $requestData['data']['attributes']['email']]]]);

        $responseData = $response->toArray();
        $this->assertArrayHasKey('id', $responseData['data']);
    }

    public function testGivenDuplicateEmailWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveConfirmedCustomer();

        $requestData = $this->buildCustomerRequestData([
            'email' => $customerTransfer->getEmail(),
        ]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['description' => 'customer.email.already.used']);
    }

    public function testGivenMissingEmailWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['email' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'email']]]);
    }

    public function testGivenMissingSalutationWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['salutation' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'salutation']]]);
    }

    public function testGivenMissingFirstNameWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['firstName' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'firstName']]]);
    }

    public function testGivenMissingLastNameWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['lastName' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'lastName']]]);
    }

    public function testGivenMissingGenderWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['gender' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'gender']]]);
    }

    public function testGivenMissingPasswordWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['password' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'password']]]);
    }

    public function testGivenMissingConfirmPasswordWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['confirmPassword' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'confirmPassword']]]);
    }

    public function testGivenWeakPasswordWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData([
            'password' => static::WEAK_PASSWORD,
            'confirmPassword' => static::WEAK_PASSWORD,
        ]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'password']]]);
    }

    public function testGivenPasswordMismatchWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData([
            'password' => static::STRONG_PASSWORD,
            'confirmPassword' => 'DifferentPassword123!@#',
        ]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'confirmPassword']]]);
    }

    public function testGivenPasswordTooLongWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData([
            'password' => static::TOO_LONG_PASSWORD,
            'confirmPassword' => static::TOO_LONG_PASSWORD,
        ]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'password']]]);
    }

    public function testGivenPasswordTooShortWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData([
            'password' => static::TOO_SHORT_PASSWORD,
            'confirmPassword' => static::TOO_SHORT_PASSWORD,
        ]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'password']]]);
    }

    public function testGivenInvalidSalutationWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['salutation' => 'xyz']);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'salutation']]]);
    }

    public function testGivenInvalidGenderWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['gender' => 'xyz']);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'gender']]]);
    }

    public function testGivenTermsNotAcceptedWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['acceptedTerms' => null]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'acceptedTerms']]]);
    }

    public function testGivenAcceptedTermsFalseWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = $this->buildCustomerRequestData(['acceptedTerms' => false]);

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['violations' => [['propertyPath' => 'acceptedTerms']]]);
    }

    public function testGivenAllFieldsEmptyWhenCreatingCustomerThenValidationErrorIsReturned(): void
    {
        // Arrange
        $requestData = ['data' => ['type' => 'customers', 'attributes' => []]];

        // Act
        $this->createClient()->request('POST', '/customers', ['json' => $requestData]);

        // Assert
        $this->assertResponseStatusCodeSame(422);
        $this->assertJsonContains(['title' => 'An error occurred']);
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    protected function buildCustomerRequestData(array $attributes): array
    {
        $defaults = [
            'email' => sprintf('test-%s@example.com', time()),
            'salutation' => 'Mr',
            'firstName' => 'John',
            'lastName' => 'Doe',
            'gender' => 'Male',
            'password' => static::STRONG_PASSWORD,
            'confirmPassword' => static::STRONG_PASSWORD,
            'acceptedTerms' => true,
        ];

        $mergedAttributes = array_filter(
            array_merge($defaults, $attributes),
            fn ($value) => $value !== null,
        );

        return [
            'data' => [
                'type' => 'customers',
                'attributes' => $mergedAttributes,
            ],
        ];
    }
}
