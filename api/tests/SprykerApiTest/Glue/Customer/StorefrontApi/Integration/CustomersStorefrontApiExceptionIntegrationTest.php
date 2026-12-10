<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\Scenario;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Zed\Kernel\Locator;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customers resource error surface.
 *
 * A missing access token is answered with 403 and an invalid one with 401, the same split every
 * secured resource makes. On GET the resource additionally declares `securityGetStatusCode: 404`:
 * an authenticated customer asking for someone else's reference is answered with the provider's
 * not-found envelope, so the endpoint cannot be used to probe which customer references exist.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomersStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string VALID_FIRST_NAME = 'Thomas';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetTheCollectionThenItRespondsForbidden(): void
    {
        // Act — intentionally anonymous, so the real firewall runs.
        $response = $this->tester->getCustomers();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetTheCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCustomers();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetAProfileThenItRespondsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act — intentionally anonymous, so the real firewall runs.
        $response = $this->tester->getCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAProfileThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}', Response::HTTP_NOT_FOUND, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenGetThatProfileThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $foreignCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->getCustomer($foreignCustomerTransfer);

        // Assert — not 403, so the endpoint cannot be used to probe customer references.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_CODE_CUSTOMER_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_DETAILS_CUSTOMER_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnEmailAlreadyInUseWhenPostCustomerThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $existingCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->postCustomerRegistration([CustomerTransfer::EMAIL => $existingCustomerTransfer->getEmail()]);

        // Assert — the detail deliberately does not confirm that the address is taken.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            CustomersRestApiConfig::RESPONSE_CODE_CUSTOMER_ALREADY_EXISTS,
            CustomersRestApiConfig::RESPONSE_MESSAGE_CUSTOMER_ALREADY_EXISTS,
        );
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenAProfileIsPatchedThenItRespondsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act — intentionally anonymous, so the real firewall runs.
        $response = $this->tester->patchCustomer($customerTransfer, [CustomerTransfer::FIRST_NAME => static::VALID_FIRST_NAME]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAProfileIsPatchedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->patchCustomer($customerTransfer, [CustomerTransfer::FIRST_NAME => static::VALID_FIRST_NAME]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenThatProfileIsPatchedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $foreignCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->patchCustomer($foreignCustomerTransfer, [CustomerTransfer::FIRST_NAME => static::VALID_FIRST_NAME]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    /**
     * Reachable only once the account is gone while its token still is not: the ownership voter
     * compares the reference against the token and passes, and the lookup behind it then misses.
     */
    #[CoversApiOperation('PATCH', '/customers/{customerReference}', Response::HTTP_NOT_FOUND)]
    public function testGivenTheAccountWasRemovedWhenItsProfileIsPatchedThenItRespondsNotFound(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        Locator::getInstance()->customer()->facade()->deleteCustomer($customerTransfer);

        // Act
        $response = $this->tester->patchCustomer($customerTransfer, [CustomerTransfer::FIRST_NAME => static::VALID_FIRST_NAME]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_CODE_CUSTOMER_NOT_FOUND,
            CustomersRestApiConfig::RESPONSE_DETAILS_CUSTOMER_NOT_FOUND,
        );
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenAnAccountIsDeletedThenItRespondsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();

        // Act — intentionally anonymous, so the real firewall runs.
        $response = $this->tester->deleteCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAnAccountIsDeletedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->deleteCustomer($customerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('DELETE', '/customers/{customerReference}', Response::HTTP_FORBIDDEN, scenario: Scenario::FOREIGN_OWNER)]
    public function testGivenAForeignCustomerReferenceWhenThatAccountIsDeletedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $foreignCustomerTransfer = $this->tester->haveCustomer();

        // Act
        $response = $this->tester->deleteCustomer($foreignCustomerTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }
}
