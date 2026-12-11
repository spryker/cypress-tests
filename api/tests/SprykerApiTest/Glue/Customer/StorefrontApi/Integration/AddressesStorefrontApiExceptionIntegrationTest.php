<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\Scenario;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the addresses resource error surface.
 *
 * Every operation is owner-scoped, so 403 is asserted against the case that matters — an
 * authenticated customer reaching for someone else's address book — rather than against a merely
 * missing token. A missing token is answered 403 as well and an invalid one 401, the same split
 * every secured resource makes.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group AddressesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class AddressesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_ADDRESS_UUID = '00000000-0000-0000-0000-000000000000';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenGetTheCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        $foreignCustomerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->getCustomerAddresses($foreignCustomerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetTheCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCustomerAddresses($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenGetAnAddressThenItRespondsForbidden(): void
    {
        // Arrange
        [$foreignCustomerTransfer, $foreignAddressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->getCustomerAddress($foreignCustomerTransfer, (string)$foreignAddressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAnAddressThenItRespondsUnauthorized(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenGetAnAddressThenItRespondsNotFound(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->getCustomerAddress($customerTransfer, static::UNKNOWN_ADDRESS_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_CODE_ADDRESS_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_DETAILS_ADDRESS_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenPostAnAddressThenItRespondsForbidden(): void
    {
        // Arrange
        $foreignCustomerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->postCustomerAddress($foreignCustomerTransfer, $this->tester->buildAddressAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/customers/{customerReference}/addresses', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostAnAddressThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCustomerAddress($customerTransfer, $this->tester->buildAddressAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenAnAddressIsPatchedThenItRespondsForbidden(): void
    {
        // Arrange
        [$foreignCustomerTransfer, $foreignAddressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->patchCustomerAddress($foreignCustomerTransfer, (string)$foreignAddressTransfer->getUuid(), [AddressTransfer::CITY => 'Hamburg']);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAnAddressIsPatchedThenItRespondsUnauthorized(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->patchCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid(), [AddressTransfer::CITY => 'Hamburg']);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenAnAddressIsPatchedThenItRespondsNotFound(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->patchCustomerAddress($customerTransfer, static::UNKNOWN_ADDRESS_UUID, [AddressTransfer::CITY => 'Hamburg']);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_CODE_ADDRESS_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_DETAILS_ADDRESS_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenAnAddressIsDeletedThenItRespondsForbidden(): void
    {
        // Arrange
        [$foreignCustomerTransfer, $foreignAddressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->deleteCustomerAddress($foreignCustomerTransfer, (string)$foreignAddressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAnAddressIsDeletedThenItRespondsUnauthorized(): void
    {
        // Arrange
        [$customerTransfer, $addressTransfer] = $this->tester->arrangeCustomerWithAddress();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCustomerAddress($customerTransfer, (string)$addressTransfer->getUuid());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}/addresses/{uuid}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenAnAddressIsDeletedThenItRespondsNotFound(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->deleteCustomerAddress($customerTransfer, static::UNKNOWN_ADDRESS_UUID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_CODE_ADDRESS_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_DETAILS_ADDRESS_NOT_FOUND,
        );
    }
}
