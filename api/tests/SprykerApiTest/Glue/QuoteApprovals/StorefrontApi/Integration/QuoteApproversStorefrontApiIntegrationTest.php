<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\QuoteApprovals\QuoteApprovalsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteApprovals
 * @group StorefrontApi
 * @group Integration
 * @group QuoteApproversStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteApproversStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const string URI_TEMPLATE = '/carts/%s/quote-approvers';

    protected const string UNKNOWN_CART_UUID = 'b2a6e2a4-0000-4000-8000-000000000000';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND
     */
    protected const string RESPONSE_CODE_CART_NOT_FOUND = '101';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED
     */
    protected const string RESPONSE_CODE_COMPANY_USER_NOT_SELECTED = '1403';

    protected const string RESPONSE_CODE_MISSING_ACCESS_TOKEN = '002';

    protected QuoteApprovalsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACompanyUserWithAnApproverInTheBusinessUnitWhenListingApproversThenAllRequiredResponseAttributesAreReturned(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());
        $approverCompanyUserTransfer = $participants->getApprover();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([$approverCompanyUserTransfer->getUuidOrFail()], $this->getResourceIds($response));
        $this->assertResponseAttributes($response, [
            'companyUserUuid' => $approverCompanyUserTransfer->getUuidOrFail(),
            'firstName' => $approverCompanyUserTransfer->getCustomerOrFail()->getFirstName(),
            'lastName' => $approverCompanyUserTransfer->getCustomerOrFail()->getLastName(),
            'companyBusinessUnitName' => $participants->getBuyer()->getCompanyBusinessUnitOrFail()->getName(),
        ]);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenACartOfAnotherCustomerWhenListingApproversThenItIsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $foreignQuoteTransfer = $this->tester->arrangePersistedCartOfAnotherCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $foreignQuoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenAnUnknownCartWhenListingApproversThenItIsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_FORBIDDEN, '1403')]
    public function testGivenACustomerWithoutCompanyUserWhenListingApproversThenItIsForbidden(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $quoteTransfer = $this->tester->arrangePersistedCart($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_FORBIDDEN, '002')]
    public function testGivenNoAccessTokenWhenListingApproversThenItIsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_MISSING_ACCESS_TOKEN);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenListingApproversThenItIsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
