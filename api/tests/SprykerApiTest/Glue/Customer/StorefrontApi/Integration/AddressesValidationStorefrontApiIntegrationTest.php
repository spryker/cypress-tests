<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the addresses resource: every constraint the generated resource
 * declares, exercised against the operation whose validation group activates it.
 *
 * Constraints that are independent of one another are exercised together — one payload with every
 * length-bounded field overlong fires every `Length.max` rule at once — because a request rejected
 * for eleven reasons proves each of them exactly as well as eleven requests would. Rules that
 * cannot co-occur, or that would mask one another, keep their own test.
 *
 * The create group guards a full payload, so a blank field there is a `NotBlank` violation. The
 * update group carries `source => optional`, which makes each constraint fire only when the PATCH
 * body actually carries the field.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group AddressesValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AddressesValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string BLANK = '';

    protected const string UNKNOWN_SALUTATION = 'Sir';

    protected const int NAME_MAX_LENGTH = 100;

    protected const int TEXT_MAX_LENGTH = 255;

    protected const int ZIP_CODE_MAX_LENGTH = 15;

    protected const int ISO2_CODE_LENGTH = 2;

    protected const int CITY_MIN_LENGTH = 3;

    /**
     * An array rather than a stray scalar: the denormalizer coerces strings, integers and floats
     * into the property's declared bool before validation runs, so only a structured value survives
     * as far as the Type constraint. Only one flag is sent per test — the type mismatch is reported
     * for the first offending attribute alone, so a payload breaking both proves only the first.
     */
    protected const array NOT_A_BOOLEAN = [];

    protected CustomerApiIntegrationTester $tester;

    /**
     * @return array<string>
     */
    protected function requiredAttributes(): array
    {
        return [
            AddressTransfer::SALUTATION,
            AddressTransfer::FIRST_NAME,
            AddressTransfer::LAST_NAME,
            AddressTransfer::ADDRESS1,
            AddressTransfer::ADDRESS2,
            AddressTransfer::CITY,
            AddressTransfer::ZIP_CODE,
            AddressTransfer::ISO2_CODE,
        ];
    }

    /**
     * Each field one character over its own maximum, so a single request exercises every
     * `Length.max` the resource declares.
     *
     * @return array<string, string>
     */
    protected function overlongAttributes(): array
    {
        return [
            AddressTransfer::FIRST_NAME => str_repeat('a', static::NAME_MAX_LENGTH + 1),
            AddressTransfer::LAST_NAME => str_repeat('a', static::NAME_MAX_LENGTH + 1),
            AddressTransfer::ADDRESS1 => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::ADDRESS2 => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::ADDRESS3 => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::COMPANY => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::CITY => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::ZIP_CODE => str_repeat('1', static::ZIP_CODE_MAX_LENGTH + 1),
            AddressTransfer::ISO2_CODE => str_repeat('D', static::ISO2_CODE_LENGTH + 1),
            AddressTransfer::PHONE => str_repeat('1', static::TEXT_MAX_LENGTH + 1),
            AddressTransfer::COMMENT => str_repeat('a', static::TEXT_MAX_LENGTH + 1),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function tooShortAttributes(): array
    {
        return [
            AddressTransfer::CITY => str_repeat('a', static::CITY_MIN_LENGTH - 1),
            AddressTransfer::ISO2_CODE => str_repeat('D', static::ISO2_CODE_LENGTH - 1),
        ];
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'salutation', 'NotBlank')]
    #[CoversApiValidation('addresses', 'firstName', 'NotBlank')]
    #[CoversApiValidation('addresses', 'lastName', 'NotBlank')]
    #[CoversApiValidation('addresses', 'address1', 'NotBlank')]
    #[CoversApiValidation('addresses', 'address2', 'NotBlank')]
    #[CoversApiValidation('addresses', 'city', 'NotBlank')]
    #[CoversApiValidation('addresses', 'zipCode', 'NotBlank')]
    #[CoversApiValidation('addresses', 'iso2Code', 'NotBlank')]
    public function testGivenEveryRequiredFieldBlankWhenPostAnAddressThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->postAddress(array_fill_keys($this->requiredAttributes(), static::BLANK));

        // Assert
        $this->assertValidationFailedForAttributes($response, $this->requiredAttributes());
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'isDefaultShipping', 'NotNull')]
    #[CoversApiValidation('addresses', 'isDefaultBilling', 'NotNull')]
    public function testGivenTheDefaultFlagsAreNullWhenPostAnAddressThenBothAreRejected(): void
    {
        // Act
        $response = $this->postAddress([
            AddressTransfer::IS_DEFAULT_SHIPPING => null,
            AddressTransfer::IS_DEFAULT_BILLING => null,
        ]);

        // Assert
        $this->assertValidationFailedForAttributes($response, [
            AddressTransfer::IS_DEFAULT_SHIPPING,
            AddressTransfer::IS_DEFAULT_BILLING,
        ]);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'salutation', 'Choice')]
    public function testGivenASalutationOutsideTheChoicesWhenPostAnAddressThenItIsRejected(): void
    {
        // Act
        $response = $this->postAddress([AddressTransfer::SALUTATION => static::UNKNOWN_SALUTATION]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::SALUTATION);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'firstName', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'lastName', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address1', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address2', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address3', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'company', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'city', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'zipCode', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'iso2Code', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'phone', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'comment', Rule::LENGTH_MAX)]
    public function testGivenEveryBoundedFieldOverItsMaximumWhenPostAnAddressThenEachOneIsRejected(): void
    {
        // Arrange
        $overlongAttributes = $this->overlongAttributes();

        // Act
        $response = $this->postAddress($overlongAttributes);

        // Assert
        $this->assertValidationFailedForAttributes($response, array_keys($overlongAttributes));
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('addresses', 'iso2Code', Rule::LENGTH_MIN)]
    public function testGivenTheBoundedFieldsUnderTheirMinimumWhenPostAnAddressThenEachOneIsRejected(): void
    {
        // Arrange
        $tooShortAttributes = $this->tooShortAttributes();

        // Act
        $response = $this->postAddress($tooShortAttributes);

        // Assert
        $this->assertValidationFailedForAttributes($response, array_keys($tooShortAttributes));
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'isDefaultShipping', 'Type')]
    public function testGivenTheDefaultShippingFlagIsNotBooleanWhenPostAnAddressThenItIsRejected(): void
    {
        // Act
        $response = $this->postAddress([AddressTransfer::IS_DEFAULT_SHIPPING => static::NOT_A_BOOLEAN]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::IS_DEFAULT_SHIPPING);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'isDefaultBilling', 'Type')]
    public function testGivenTheDefaultBillingFlagIsNotBooleanWhenPostAnAddressThenItIsRejected(): void
    {
        // Act
        $response = $this->postAddress([AddressTransfer::IS_DEFAULT_BILLING => static::NOT_A_BOOLEAN]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::IS_DEFAULT_BILLING);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'salutation', 'NotBlank')]
    #[CoversApiValidation('addresses', 'firstName', 'NotBlank')]
    #[CoversApiValidation('addresses', 'lastName', 'NotBlank')]
    #[CoversApiValidation('addresses', 'address1', 'NotBlank')]
    #[CoversApiValidation('addresses', 'address2', 'NotBlank')]
    #[CoversApiValidation('addresses', 'city', 'NotBlank')]
    #[CoversApiValidation('addresses', 'zipCode', 'NotBlank')]
    #[CoversApiValidation('addresses', 'iso2Code', 'NotBlank')]
    public function testGivenEveryRequiredFieldBlankWhenAnAddressIsPatchedThenEachOneIsRejected(): void
    {
        // Act
        $response = $this->patchAddress(array_fill_keys($this->requiredAttributes(), static::BLANK));

        // Assert
        $this->assertValidationFailedForAttributes($response, $this->requiredAttributes());
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'salutation', 'Choice')]
    public function testGivenASalutationOutsideTheChoicesWhenAnAddressIsPatchedThenItIsRejected(): void
    {
        // Act
        $response = $this->patchAddress([AddressTransfer::SALUTATION => static::UNKNOWN_SALUTATION]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::SALUTATION);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'firstName', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'lastName', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address1', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address2', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'address3', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'company', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'city', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'zipCode', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'iso2Code', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'phone', Rule::LENGTH_MAX)]
    #[CoversApiValidation('addresses', 'comment', Rule::LENGTH_MAX)]
    public function testGivenEveryBoundedFieldOverItsMaximumWhenAnAddressIsPatchedThenEachOneIsRejected(): void
    {
        // Arrange
        $overlongAttributes = $this->overlongAttributes();

        // Act
        $response = $this->patchAddress($overlongAttributes);

        // Assert
        $this->assertValidationFailedForAttributes($response, array_keys($overlongAttributes));
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('addresses', 'iso2Code', Rule::LENGTH_MIN)]
    public function testGivenTheBoundedFieldsUnderTheirMinimumWhenAnAddressIsPatchedThenEachOneIsRejected(): void
    {
        // Arrange
        $tooShortAttributes = $this->tooShortAttributes();

        // Act
        $response = $this->patchAddress($tooShortAttributes);

        // Assert
        $this->assertValidationFailedForAttributes($response, array_keys($tooShortAttributes));
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'isDefaultShipping', 'Type')]
    public function testGivenTheDefaultShippingFlagIsNotBooleanWhenAnAddressIsPatchedThenItIsRejected(): void
    {
        // Act
        $response = $this->patchAddress([AddressTransfer::IS_DEFAULT_SHIPPING => static::NOT_A_BOOLEAN]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::IS_DEFAULT_SHIPPING);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('addresses', 'isDefaultBilling', 'Type')]
    public function testGivenTheDefaultBillingFlagIsNotBooleanWhenAnAddressIsPatchedThenItIsRejected(): void
    {
        // Act
        $response = $this->patchAddress([AddressTransfer::IS_DEFAULT_BILLING => static::NOT_A_BOOLEAN]);

        // Assert
        $this->assertValidationFailedForAttribute($response, AddressTransfer::IS_DEFAULT_BILLING);
    }

    /**
     * @param array<string, mixed> $override
     */
    protected function postAddress(array $override): Response
    {
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);

        return $this->tester->postCustomerAddress($customerTransfer, $this->tester->buildAddressAttributes($override));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchAddress(array $attributes): Response
    {
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        return $this->tester->patchCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid(), $attributes);
    }

    /**
     * @param array<string> $attributes
     */
    protected function assertValidationFailedForAttributes(Response $response, array $attributes): void
    {
        foreach ($attributes as $attribute) {
            $this->assertValidationFailedForAttribute($response, $attribute);
        }
    }
}
