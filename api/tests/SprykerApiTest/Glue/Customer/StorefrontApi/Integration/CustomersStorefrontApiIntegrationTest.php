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
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customers resource: the real firewall authenticates the request
 * and the real Zed customer facade registers, reads, updates and anonymizes over SQLite.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \Spryker\Glue\CustomersRestApi\CustomersRestApiConfig::RESOURCE_CUSTOMERS
     */
    protected const string RESOURCE_CUSTOMERS = 'customers';

    protected const string URI_CUSTOMER_COLLECTION = '/customers';

    protected const string UPDATED_FIRST_NAME = 'Updated';

    protected const string UPDATED_LAST_NAME = 'Renamed';

    protected const string UPDATED_SALUTATION = 'Ms';

    protected const string UPDATED_GENDER = 'Female';

    protected const string UPDATED_DATE_OF_BIRTH = '1990-02-03';

    protected const string UPDATED_PHONE = '+49 40 7654321';

    /**
     * @uses \SprykerApiTest\Glue\Customer\Helper\CustomerFixtureHelper::VALID_PASSWORD
     */
    protected const string VALID_PASSWORD = '$SecureP@ssw0rd123#';

    protected const string ATTRIBUTE_CONFIRM_PASSWORD = 'confirmPassword';

    protected const string ATTRIBUTE_ACCEPTED_TERMS = 'acceptedTerms';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenGetTheCollectionThenItHoldsThatCustomerAlone(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomerWithFullProfile();

        // Act
        $response = $this->tester->getCustomers();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            [$customerTransfer->getCustomerReference()],
            array_column($data, static::JSON_API_KEY_ID),
        );
        $this->assertResponseAttributes($response, [
            CustomerTransfer::EMAIL => $customerTransfer->getEmail(),
            CustomerTransfer::FIRST_NAME => $customerTransfer->getFirstName(),
            CustomerTransfer::LAST_NAME => $customerTransfer->getLastName(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            CustomerTransfer::SALUTATION,
            CustomerTransfer::GENDER,
            CustomerTransfer::DATE_OF_BIRTH,
            CustomerTransfer::PHONE,
            CustomerTransfer::CREATED_AT,
            CustomerTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenGetItsOwnProfileThenTheSerializedProfileIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomerWithFullProfile();

        // Act
        $response = $this->tester->getCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($customerTransfer->getCustomerReference(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $customerTransfer->getEmail(),
            $data[static::JSON_API_KEY_ATTRIBUTES][CustomerTransfer::EMAIL],
        );
        $this->assertResponseAttributes($response, [
            CustomerTransfer::EMAIL => $customerTransfer->getEmail(),
            CustomerTransfer::FIRST_NAME => $customerTransfer->getFirstName(),
            CustomerTransfer::LAST_NAME => $customerTransfer->getLastName(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            CustomerTransfer::SALUTATION,
            CustomerTransfer::GENDER,
            CustomerTransfer::DATE_OF_BIRTH,
            CustomerTransfer::PHONE,
            CustomerTransfer::CREATED_AT,
            CustomerTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('POST', '/customers')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAValidRegistrationWhenPostCustomerThenTheAccountIsCreated(): void
    {
        // Arrange
        $attributes = $this->tester->buildRegistrationAttributes();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_COLLECTION,
            $this->tester->encodeJsonApiBody(static::RESOURCE_CUSTOMERS, $attributes),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertNotNull($data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $attributes[CustomerTransfer::EMAIL],
            $data[static::JSON_API_KEY_ATTRIBUTES][CustomerTransfer::EMAIL],
        );
        $this->assertResponseAttributes($response, [
            CustomerTransfer::EMAIL => $attributes[CustomerTransfer::EMAIL],
            CustomerTransfer::FIRST_NAME => $attributes[CustomerTransfer::FIRST_NAME],
            CustomerTransfer::LAST_NAME => $attributes[CustomerTransfer::LAST_NAME],
        ]);
        $this->assertResponseAttributesPresent($response, [
            CustomerTransfer::SALUTATION,
            CustomerTransfer::GENDER,
            CustomerTransfer::DATE_OF_BIRTH,
            CustomerTransfer::PHONE,
            CustomerTransfer::CREATED_AT,
            CustomerTransfer::UPDATED_AT,
        ]);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenItsOwnProfileIsPatchedThenTheChangeIsPersisted(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomerWithFullProfile();

        // Act
        $response = $this->tester->patchCustomer($customerTransfer, [CustomerTransfer::FIRST_NAME => static::UPDATED_FIRST_NAME]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            static::UPDATED_FIRST_NAME,
            $data[static::JSON_API_KEY_ATTRIBUTES][CustomerTransfer::FIRST_NAME],
        );
        $this->assertResponseAttributes($response, [
            CustomerTransfer::EMAIL => $customerTransfer->getEmail(),
            CustomerTransfer::FIRST_NAME => static::UPDATED_FIRST_NAME,
            CustomerTransfer::LAST_NAME => $customerTransfer->getLastName(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            CustomerTransfer::SALUTATION,
            CustomerTransfer::GENDER,
            CustomerTransfer::DATE_OF_BIRTH,
            CustomerTransfer::PHONE,
            CustomerTransfer::CREATED_AT,
            CustomerTransfer::UPDATED_AT,
        ]);

        // An endpoint that echoed the payload back without writing it would satisfy everything
        // above, so the new value has to survive a fresh read.
        $this->assertResponseAttributes($this->tester->getCustomer($customerTransfer), [
            CustomerTransfer::FIRST_NAME => static::UPDATED_FIRST_NAME,
        ]);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}')]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedCustomerWhenEveryWritableFieldIsPatchedThenTheProfileHoldsTheNewValues(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomerWithFullProfile();
        $updatedEmail = uniqid('updated', true) . '@spryker.local';
        $expectedProfile = [
            CustomerTransfer::SALUTATION => static::UPDATED_SALUTATION,
            CustomerTransfer::GENDER => static::UPDATED_GENDER,
            CustomerTransfer::FIRST_NAME => static::UPDATED_FIRST_NAME,
            CustomerTransfer::LAST_NAME => static::UPDATED_LAST_NAME,
            CustomerTransfer::DATE_OF_BIRTH => static::UPDATED_DATE_OF_BIRTH,
            CustomerTransfer::PHONE => static::UPDATED_PHONE,
        ];

        // Act
        $response = $this->tester->patchCustomer($customerTransfer, $expectedProfile + [
            CustomerTransfer::EMAIL => $updatedEmail,
            CustomerTransfer::PASSWORD => static::VALID_PASSWORD,
            static::ATTRIBUTE_CONFIRM_PASSWORD => static::VALID_PASSWORD,
            static::ATTRIBUTE_ACCEPTED_TERMS => true,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, $expectedProfile + [
            CustomerTransfer::EMAIL => $customerTransfer->getEmail(),
        ]);
        $this->assertSame([$updatedEmail], $this->tester->readEmailChangeVerificationRecipients());

        // An endpoint that echoed the payload back without writing it would satisfy everything
        // above, so the new values have to survive a fresh read.
        $this->assertResponseAttributes($this->tester->getCustomer($customerTransfer), $expectedProfile);
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}')]
    public function testGivenAnAuthenticatedCustomerWhenItsOwnAccountIsDeletedThenItIsAnonymized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomerWithFullProfile();

        // Act
        $response = $this->tester->deleteCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);

        // Anonymization is what the 204 stands for, and the profile read is where it shows: the
        // same request answered 200 with the full profile a moment ago. A delete that answered 204
        // and scrubbed nothing would still answer it.
        $this->assertRespondsWithStatus($this->tester->getCustomer($customerTransfer), Response::HTTP_NOT_FOUND);
    }
}
