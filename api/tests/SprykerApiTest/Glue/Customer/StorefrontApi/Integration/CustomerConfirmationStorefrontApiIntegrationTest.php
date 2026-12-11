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
 * Full-layer integration for registration confirmation by key alone: the key comes from a customer
 * the real Zed registration created, so the endpoint is exercised against a key the stack itself
 * issued rather than a fabricated one.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerConfirmationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomerConfirmationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CUSTOMER_CONFIRMATION = '/customer-confirmation';

    protected const string RESOURCE_CUSTOMER_CONFIRMATION = 'customer-confirmation';

    protected const string REGISTRATION_KEY_BLANK = '';

    protected const int REGISTRATION_KEY_MAX_LENGTH = 150;

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/customer-confirmation')]
    public function testGivenAnUnconfirmedCustomerWhenItsRegistrationKeyIsPostedThenTheRegistrationIsConfirmed(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_CONFIRMATION,
            $this->encodeConfirmationBody((string)$customerTransfer->getRegistrationKey()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);

        // Confirmation stamps the registration date and burns the key, so a no-op that answered
        // 204 would leave both untouched.
        $confirmedCustomerTransfer = $this->tester->readPersistedCustomer($customerTransfer);
        $this->assertNotNull($confirmedCustomerTransfer->getRegistered());
        $this->assertNull($confirmedCustomerTransfer->getRegistrationKey());
    }

    #[CoversApiOperation('POST', '/customer-confirmation', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-confirmation', 'registrationKey', 'NotBlank')]
    public function testGivenABlankRegistrationKeyWhenItIsPostedThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_CONFIRMATION,
            $this->encodeConfirmationBody(static::REGISTRATION_KEY_BLANK),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::REGISTRATION_KEY);
    }

    #[CoversApiOperation('POST', '/customer-confirmation', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('customer-confirmation', 'registrationKey', Rule::LENGTH_MAX)]
    public function testGivenARegistrationKeyExceedingMaxLengthWhenItIsPostedThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_CONFIRMATION,
            $this->encodeConfirmationBody(str_repeat('a', static::REGISTRATION_KEY_MAX_LENGTH + 1)),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, CustomerTransfer::REGISTRATION_KEY);
    }

    protected function encodeConfirmationBody(string $registrationKey): string
    {
        return $this->tester->encodeJsonApiBody(
            static::RESOURCE_CUSTOMER_CONFIRMATION,
            [CustomerTransfer::REGISTRATION_KEY => $registrationKey],
        );
    }
}
