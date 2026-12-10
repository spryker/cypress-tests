<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Generated\Shared\Transfer\QuoteTransfer;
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
 * @group QuoteApprovalsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteApprovalsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const int CART_AMOUNT = 80000;

    protected const string URI_TEMPLATE = '/carts/%s/quote-approvals';

    protected const string APPROVERS_URI_TEMPLATE = '/carts/%s/quote-approvers';

    protected const string RESOURCE_TYPE = 'quote-approvals';

    protected const string KEY_QUOTE = 'quote';

    protected const string KEY_QUOTE_BEFORE = 'quoteBefore';

    protected const string KEY_ATTRIBUTES = 'attributes';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND
     */
    protected const string RESPONSE_CODE_CART_NOT_FOUND = '101';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED
     */
    protected const string RESPONSE_CODE_COMPANY_USER_NOT_SELECTED = '1403';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_REQUEST_QUOTE_APPROVAL_PERMISSION_MISSING
     */
    protected const string RESPONSE_CODE_REQUEST_QUOTE_APPROVAL_PERMISSION_MISSING = '5751';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_APPROVER_NOT_ALLOWED
     */
    protected const string RESPONSE_CODE_APPROVER_NOT_ALLOWED = '5752';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_APPROVAL_ALREADY_REQUESTED
     */
    protected const string RESPONSE_CODE_APPROVAL_ALREADY_REQUESTED = '5753';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL
     */
    protected const string RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL = '5754';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_OWNER_REQUIRED
     */
    protected const string RESPONSE_CODE_CART_OWNER_REQUIRED = '5756';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_EMPTY_CART
     */
    protected const string RESPONSE_DETAIL_EMPTY_CART = 'An empty cart cannot be sent for approval.';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_CART_NOT_READY_FOR_APPROVAL
     */
    protected const string RESPONSE_DETAIL_CART_NOT_READY_FOR_APPROVAL = 'The cart cannot be sent for approval without a billing address, a payment and a shipment.';

    protected QuoteApprovalsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '5751')]
    public function testGivenABuyerWithoutTheRequestPermissionWhenRequestingApprovalThenItIsForbiddenAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeBuyerWithoutRequestPermission();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_REQUEST_QUOTE_APPROVAL_PERMISSION_MISSING);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '5752')]
    public function testGivenAnApproverOutsideTheApproverListWhenRequestingApprovalThenTheApproverIsRefusedAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeApproverOutsideTheApproverList();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_UNPROCESSABLE_ENTITY, static::RESPONSE_CODE_APPROVER_NOT_ALLOWED);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '5753')]
    public function testGivenACartAlreadyWaitingForApprovalWhenRequestingApprovalThenASecondRequestIsRefusedAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCartAlreadyWaitingForApproval();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_UNPROCESSABLE_ENTITY, static::RESPONSE_CODE_APPROVAL_ALREADY_REQUESTED);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '5754')]
    public function testGivenAnEmptyCartWhenRequestingApprovalThenTheCartIsNotReadyAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeEmptyCart();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_UNPROCESSABLE_ENTITY, static::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL);
        $this->assertSame([static::RESPONSE_DETAIL_EMPTY_CART], $this->getErrorDetails($response));
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '5754')]
    public function testGivenACartWithoutCheckoutDataWhenRequestingApprovalThenTheCartIsNotReadyAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCartWithoutCheckoutData();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_UNPROCESSABLE_ENTITY, static::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL);
        $this->assertSame([static::RESPONSE_DETAIL_CART_NOT_READY_FOR_APPROVAL], $this->getErrorDetails($response));
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '5756')]
    public function testGivenACartSharedWithTheCallerWhenRequestingApprovalThenOnlyTheOwnerMaySendItAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCartSharedWithTheCaller();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_CART_OWNER_REQUIRED);
    }

    public function testGivenACartSharedWithTheCallerAndAnApproverOutsideTheApproverListWhenRequestingApprovalThenOnlyTheOwnerMaySendItAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCartSharedWithTheCallerAndApproverOutsideTheApproverList();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_CART_OWNER_REQUIRED);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenACartOfAnotherCompanyUserWhenRequestingApprovalThenItIsNotFoundAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCartOfAnotherCompanyUser();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '1403')]
    public function testGivenACustomerWithoutCompanyUserWhenRequestingApprovalThenItIsForbiddenAndTheCartStaysAsItWas(): void
    {
        // Arrange
        $request = $this->arrangeCustomerWithoutCompanyUser();

        // Act
        $response = $this->requestApproval($request);

        // Assert
        $this->assertRefusedAndTheCartStaysAsItWas($response, $request, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvers', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenACartSharedWithTheCallerWhenListingApproversThenItIsNotFound(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangeCartSharedWithBuyer($participants);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::APPROVERS_URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals', Response::HTTP_NOT_FOUND, '101')]
    public function testGivenACartSharedWithTheCallerWhenReadingTheApprovalsThenItIsNotFound(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangeCartSharedWithBuyer($participants);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_NOT_FOUND, static::RESPONSE_CODE_CART_NOT_FOUND);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '1403')]
    public function testGivenACustomerWithoutCompanyUserWhenReadingTheApprovalsThenItIsForbidden(): void
    {
        // Arrange
        $quoteTransfer = $this->tester->arrangePersistedCart($this->tester->arrangeAuthenticatedCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_COMPANY_USER_NOT_SELECTED);
    }

    /**
     * @param array<string, mixed> $request
     */
    protected function requestApproval(array $request): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $request[static::KEY_QUOTE]->getUuidOrFail()),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $request[static::KEY_ATTRIBUTES]),
        );
    }

    /**
     * @param array<string, mixed> $request
     */
    protected function assertRefusedAndTheCartStaysAsItWas(Response $response, array $request, int $expectedStatus, string $expectedCode): void
    {
        $this->assertRespondsWithErrorCode($response, $expectedStatus, $expectedCode);

        $quoteTransferBefore = $request[static::KEY_QUOTE_BEFORE];
        $quoteTransferAfter = $this->tester->reloadQuote($request[static::KEY_QUOTE]);
        $this->assertSame((bool)$quoteTransferBefore->getIsLocked(), (bool)$quoteTransferAfter->getIsLocked());
        $this->assertCount($quoteTransferBefore->getQuoteApprovals()->count(), $quoteTransferAfter->getQuoteApprovals());
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeBuyerWithoutRequestPermission(): array
    {
        $participants = $this->tester->arrangeBuyerWithoutRequestPermissionAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT),
            $participants->getApprover()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeApproverOutsideTheApproverList(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT);
        $foreignCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();

        return $this->buildRequest($quoteTransfer, $foreignCompanyUserTransfer->getUuidOrFail());
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCartAlreadyWaitingForApproval(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT),
            $participants->getApprover()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeEmptyCart(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->arrangeEmptyPersistedCart($participants->getBuyer()->getCustomerOrFail()),
            $participants->getApprover()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCartWithoutCheckoutData(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequestWithAttributes(
            $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT),
            ['approverCompanyUserUuid' => $participants->getApprover()->getUuidOrFail()],
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCartSharedWithTheCaller(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->arrangeCartSharedWithBuyer($participants),
            $participants->getApprover()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCartSharedWithTheCallerAndApproverOutsideTheApproverList(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->arrangeCartSharedWithBuyer($participants),
            $this->tester->haveCompanyUserForNewCustomer()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCartOfAnotherCompanyUser(): array
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);

        return $this->buildRequest(
            $this->tester->arrangePersistedCartOfAnotherCompanyUser(),
            $participants->getApprover()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function arrangeCustomerWithoutCompanyUser(): array
    {
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        return $this->buildRequest(
            $this->tester->arrangePersistedCart($customerTransfer, static::CART_AMOUNT),
            $this->tester->haveCompanyUserForNewCustomer()->getUuidOrFail(),
        );
    }

    /**
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function buildRequest(QuoteTransfer $quoteTransfer, string $approverCompanyUserUuid): array
    {
        return $this->buildRequestWithAttributes(
            $quoteTransfer,
            ['approverCompanyUserUuid' => $approverCompanyUserUuid] + $this->tester->arrangeCheckoutDataAttributes(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array{quote: \Generated\Shared\Transfer\QuoteTransfer, quoteBefore: \Generated\Shared\Transfer\QuoteTransfer, attributes: array<string, mixed>}
     */
    protected function buildRequestWithAttributes(QuoteTransfer $quoteTransfer, array $attributes): array
    {
        return [
            static::KEY_QUOTE => $quoteTransfer,
            static::KEY_QUOTE_BEFORE => $this->tester->reloadQuote($quoteTransfer),
            static::KEY_ATTRIBUTES => $attributes,
        ];
    }
}
