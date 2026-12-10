<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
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
 * @group QuoteApprovalCancelStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteApprovalCancelStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const int CART_AMOUNT = 80000;

    protected const string UNKNOWN_QUOTE_APPROVAL_UUID = 'c3d1e5f7-0000-4000-8000-000000000000';

    protected const string URI_TEMPLATE = '/carts/%s/quote-approvals/%s/cancel';

    protected const string UNKNOWN_CART_UUID = 'b2a6e2a4-0000-4000-8000-000000000000';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND
     */
    protected const string RESPONSE_CODE_CART_NOT_FOUND = '101';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED
     */
    protected const string RESPONSE_CODE_COMPANY_USER_NOT_SELECTED = '1403';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_QUOTE_APPROVAL_NOT_FOUND
     */
    protected const string RESPONSE_CODE_QUOTE_APPROVAL_NOT_FOUND = '5755';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_OWNER_REQUIRED
     */
    protected const string RESPONSE_CODE_CART_OWNER_REQUIRED = '5756';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_FOUND
     */
    protected const string RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_FOUND = 'Quote approval with given uuid not found in the cart.';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED
     */
    protected const string RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED = 'Only the requester of the approval can cancel it.';

    protected const string RESPONSE_CODE_MISSING_ACCESS_TOKEN = '002';

    protected QuoteApprovalsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel')]
    public function testGivenACartWaitingForApprovalWhenTheRequesterCancelsTheApprovalThenTheApprovalIsGoneAndTheCartIsUnlocked(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);
        $quoteApprovalUuid = $quoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($quoteTransfer->getUuidOrFail(), $quoteApprovalUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $reloadedQuoteTransfer = $this->tester->reloadQuote($quoteTransfer);
        $this->assertFalse((bool)$reloadedQuoteTransfer->getIsLocked());
        $this->assertCount(0, $reloadedQuoteTransfer->getQuoteApprovals());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_NOT_FOUND, '5755')]
    public function testGivenTheApprovalOfAnotherCartWhenCancellingItThroughThisCartThenItIsNotFoundAndNothingChanges(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $waitingQuoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);
        $otherQuoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT);
        $quoteApprovalUuid = $waitingQuoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($otherQuoteTransfer->getUuidOrFail(), $quoteApprovalUuid));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_QUOTE_APPROVAL_NOT_FOUND);
        $this->assertSame([static::RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_FOUND], $this->getErrorDetails($response));
        $reloadedQuoteTransfer = $this->tester->reloadQuote($waitingQuoteTransfer);
        $this->assertTrue($reloadedQuoteTransfer->getIsLocked());
        $this->assertCount(1, $reloadedQuoteTransfer->getQuoteApprovals());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_NOT_FOUND, '5755')]
    public function testGivenAnUnknownApprovalUuidWhenCancellingItThenItIsNotFoundAndTheCartStaysLocked(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($quoteTransfer->getUuidOrFail(), static::UNKNOWN_QUOTE_APPROVAL_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_QUOTE_APPROVAL_NOT_FOUND);
        $this->assertTrue($this->tester->reloadQuote($quoteTransfer)->getIsLocked());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_FORBIDDEN, '5756')]
    public function testGivenACartSharedWithTheCallerWhenCancellingItsApprovalThenOnlyTheRequesterMayCancelItAndNothingChanges(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);
        $quoteApprovalUuid = $quoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail();
        $this->tester->authenticateAsApprover($participants);

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($quoteTransfer->getUuidOrFail(), $quoteApprovalUuid));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_CART_OWNER_REQUIRED);
        $this->assertSame([static::RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED], $this->getErrorDetails($response));
        $reloadedQuoteTransfer = $this->tester->reloadQuote($quoteTransfer);
        $this->assertTrue($reloadedQuoteTransfer->getIsLocked());
        $this->assertCount(1, $reloadedQuoteTransfer->getQuoteApprovals());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenACartOfAnotherCompanyUserWhenCancellingAnApprovalThenTheCartIsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCartOfAnotherCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($quoteTransfer->getUuidOrFail(), static::UNKNOWN_QUOTE_APPROVAL_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_FORBIDDEN, '1403')]
    public function testGivenACustomerWithoutCompanyUserWhenCancellingAnApprovalThenItIsForbidden(): void
    {
        // Arrange
        $quoteTransfer = $this->tester->arrangePersistedCart($this->tester->arrangeAuthenticatedCustomer());

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri($quoteTransfer->getUuidOrFail(), static::UNKNOWN_QUOTE_APPROVAL_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_FORBIDDEN, '002')]
    public function testGivenNoAccessTokenWhenCancellingAnApprovalThenItIsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_QUOTE_APPROVAL_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_MISSING_ACCESS_TOKEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenCancellingAnApprovalThenItIsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('POST', $this->buildUri(static::UNKNOWN_CART_UUID, static::UNKNOWN_QUOTE_APPROVAL_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function buildUri(string $cartUuid, string $quoteApprovalUuid): string
    {
        return sprintf(static::URI_TEMPLATE, $cartUuid, $quoteApprovalUuid);
    }
}
