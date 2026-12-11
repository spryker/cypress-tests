<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the addresses resource: the real firewall and ownership voter guard
 * the request, and the real Zed customer facade reads and writes the address over SQLite.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group AddressesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AddressesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UPDATED_CITY = 'Hamburg';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACustomerWithAnAddressWhenGetTheCollectionThenTheAddressIsReturned(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->getCustomerAddresses($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame([$addressTransfer->getUuid()], array_column($data, static::JSON_API_KEY_ID));
        $this->assertResponseAttributes($response, [
            AddressTransfer::SALUTATION => $addressTransfer->getSalutation(),
            AddressTransfer::FIRST_NAME => $addressTransfer->getFirstName(),
            AddressTransfer::LAST_NAME => $addressTransfer->getLastName(),
            AddressTransfer::ADDRESS1 => $addressTransfer->getAddress1(),
            AddressTransfer::ADDRESS2 => $addressTransfer->getAddress2(),
            AddressTransfer::ADDRESS3 => $addressTransfer->getAddress3(),
            AddressTransfer::CITY => $addressTransfer->getCity(),
            AddressTransfer::ZIP_CODE => $addressTransfer->getZipCode(),
            AddressTransfer::ISO2_CODE => $addressTransfer->getIso2Code(),
            AddressTransfer::PHONE => $addressTransfer->getPhone(),
            AddressTransfer::COMPANY => $addressTransfer->getCompany(),
            AddressTransfer::COMMENT => $addressTransfer->getComment(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'customerReference',
            AddressTransfer::COUNTRY,
            AddressTransfer::IS_DEFAULT_BILLING,
            AddressTransfer::IS_DEFAULT_SHIPPING,
        ]);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedAddressWhenGetByUuidThenTheSerializedAddressIsReturned(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->getCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($addressTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $addressTransfer->getCity(),
            $data[static::JSON_API_KEY_ATTRIBUTES][AddressTransfer::CITY],
        );
        $this->assertResponseAttributes($response, [
            AddressTransfer::SALUTATION => $addressTransfer->getSalutation(),
            AddressTransfer::FIRST_NAME => $addressTransfer->getFirstName(),
            AddressTransfer::LAST_NAME => $addressTransfer->getLastName(),
            AddressTransfer::ADDRESS1 => $addressTransfer->getAddress1(),
            AddressTransfer::ADDRESS2 => $addressTransfer->getAddress2(),
            AddressTransfer::ADDRESS3 => $addressTransfer->getAddress3(),
            AddressTransfer::CITY => $addressTransfer->getCity(),
            AddressTransfer::ZIP_CODE => $addressTransfer->getZipCode(),
            AddressTransfer::ISO2_CODE => $addressTransfer->getIso2Code(),
            AddressTransfer::PHONE => $addressTransfer->getPhone(),
            AddressTransfer::COMPANY => $addressTransfer->getCompany(),
            AddressTransfer::COMMENT => $addressTransfer->getComment(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'customerReference',
            AddressTransfer::COUNTRY,
            AddressTransfer::IS_DEFAULT_BILLING,
            AddressTransfer::IS_DEFAULT_SHIPPING,
        ]);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAValidPayloadWhenPostAnAddressThenItIsCreated(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);
        $attributes = $this->tester->buildAddressAttributes();

        // Act
        $response = $this->tester->postCustomerAddress($customerTransfer, $attributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertNotNull($data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $attributes[AddressTransfer::CITY],
            $data[static::JSON_API_KEY_ATTRIBUTES][AddressTransfer::CITY],
        );
        $this->assertResponseAttributes($response, [
            AddressTransfer::SALUTATION => $attributes[AddressTransfer::SALUTATION],
            AddressTransfer::FIRST_NAME => $attributes[AddressTransfer::FIRST_NAME],
            AddressTransfer::LAST_NAME => $attributes[AddressTransfer::LAST_NAME],
            AddressTransfer::ADDRESS1 => $attributes[AddressTransfer::ADDRESS1],
            AddressTransfer::ADDRESS2 => $attributes[AddressTransfer::ADDRESS2],
            AddressTransfer::ADDRESS3 => $attributes[AddressTransfer::ADDRESS3],
            AddressTransfer::CITY => $attributes[AddressTransfer::CITY],
            AddressTransfer::ZIP_CODE => $attributes[AddressTransfer::ZIP_CODE],
            AddressTransfer::ISO2_CODE => $attributes[AddressTransfer::ISO2_CODE],
            AddressTransfer::PHONE => $attributes[AddressTransfer::PHONE],
            AddressTransfer::COMPANY => $attributes[AddressTransfer::COMPANY],
            AddressTransfer::COMMENT => $attributes[AddressTransfer::COMMENT],
            // The first address a customer creates becomes their default, whatever the payload asks.
            AddressTransfer::IS_DEFAULT_BILLING => true,
            AddressTransfer::IS_DEFAULT_SHIPPING => true,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'customerReference',
            AddressTransfer::COUNTRY,
        ]);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedAddressWhenItIsPatchedThenTheChangeIsPersisted(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->patchCustomerAddress(
            $customerTransfer,
            (string)$addressTransfer->getUuid(),
            [AddressTransfer::CITY => static::UPDATED_CITY],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(static::UPDATED_CITY, $data[static::JSON_API_KEY_ATTRIBUTES][AddressTransfer::CITY]);
        $this->assertResponseAttributes($response, [
            AddressTransfer::SALUTATION => $addressTransfer->getSalutation(),
            AddressTransfer::FIRST_NAME => $addressTransfer->getFirstName(),
            AddressTransfer::LAST_NAME => $addressTransfer->getLastName(),
            AddressTransfer::ADDRESS1 => $addressTransfer->getAddress1(),
            AddressTransfer::ADDRESS2 => $addressTransfer->getAddress2(),
            AddressTransfer::ADDRESS3 => $addressTransfer->getAddress3(),
            AddressTransfer::CITY => static::UPDATED_CITY,
            AddressTransfer::ZIP_CODE => $addressTransfer->getZipCode(),
            AddressTransfer::ISO2_CODE => $addressTransfer->getIso2Code(),
            AddressTransfer::PHONE => $addressTransfer->getPhone(),
            AddressTransfer::COMPANY => $addressTransfer->getCompany(),
            AddressTransfer::COMMENT => $addressTransfer->getComment(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'customerReference',
            AddressTransfer::COUNTRY,
            AddressTransfer::IS_DEFAULT_BILLING,
            AddressTransfer::IS_DEFAULT_SHIPPING,
        ]);

        // An endpoint that echoed the payload back without writing it would satisfy everything
        // above, so the new value has to survive a fresh read.
        $this->assertResponseAttributes(
            $this->tester->getCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid()),
            [AddressTransfer::CITY => static::UPDATED_CITY],
        );
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}')]
    #[CoversApiRequestAttributes]
    public function testGivenAPersistedAddressWhenEveryWritableFieldIsPatchedThenTheAddressHoldsTheNewValues(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);
        $attributes = $this->tester->buildAddressAttributes([
            AddressTransfer::IS_DEFAULT_SHIPPING => true,
            AddressTransfer::IS_DEFAULT_BILLING => true,
        ]);

        // Act
        $response = $this->tester->patchCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid(), $attributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, $attributes);

        // An endpoint that echoed the payload back without writing it would satisfy everything
        // above, so the new values have to survive a fresh read.
        $this->assertResponseAttributes(
            $this->tester->getCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid()),
            $attributes,
        );
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}/addresses/{uuid}')]
    public function testGivenAPersistedAddressWhenItIsDeletedThenItRespondsNoContent(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->deleteCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }
}
