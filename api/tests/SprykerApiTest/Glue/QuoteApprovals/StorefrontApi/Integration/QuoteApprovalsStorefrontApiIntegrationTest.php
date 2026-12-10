<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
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
 * @group QuoteApprovalsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteApprovalsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const int CART_AMOUNT = 80000;

    protected const string URI_TEMPLATE = '/carts/%s/quote-approvals';

    protected const string RESOURCE_TYPE = 'quote-approvals';

    protected const string UNKNOWN_CART_UUID = 'b2a6e2a4-0000-4000-8000-000000000000';

    protected const string META_CART_APPROVAL_STATUS = 'cartApprovalStatus';

    /**
     * @uses \Spryker\Shared\QuoteApproval\QuoteApprovalConfig::STATUS_WAITING
     */
    protected const string STATUS_WAITING = 'waiting';

    /**
     * @uses \Spryker\Shared\QuoteApproval\QuoteApprovalConfig::STATUS_APPROVED
     */
    protected const string STATUS_APPROVED = 'approved';

    protected const string ADDRESS_KEY_ID = 'id';

    protected const string ADDRESS_KEY_ID_COMPANY_BUSINESS_UNIT_ADDRESS = 'idCompanyBusinessUnitAddress';

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string MEDIA_TYPE_JSON = 'application/json';

    protected const string RESPONSE_CODE_MISSING_ACCESS_TOKEN = '002';

    protected QuoteApprovalsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('approverCompanyUserUuid', 'shipment.idShipmentMethod', 'payments[].paymentMethodName', 'payments[].paymentProviderName')]
    #[CoversApiRequestAttributes('billingAddress.salutation', 'billingAddress.firstName', 'billingAddress.lastName', 'billingAddress.address1', 'billingAddress.address2', 'billingAddress.address3', 'billingAddress.zipCode', 'billingAddress.city', 'billingAddress.iso2Code', 'billingAddress.company', 'billingAddress.phone', 'billingAddress.email')]
    #[CoversApiRequestAttributes('shippingAddress.salutation', 'shippingAddress.firstName', 'shippingAddress.lastName', 'shippingAddress.address1', 'shippingAddress.address2', 'shippingAddress.address3', 'shippingAddress.zipCode', 'shippingAddress.city', 'shippingAddress.iso2Code', 'shippingAddress.company', 'shippingAddress.phone', 'shippingAddress.email')]
    public function testGivenACartAboveTheRoleLimitWhenRequestingApprovalFromAnApproverThenItIsCreatedWaitingAndTheCartIsLocked(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT);
        $approverCompanyUserTransfer = $participants->getApprover();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                ['approverCompanyUserUuid' => $approverCompanyUserTransfer->getUuidOrFail()] + $this->tester->arrangeCheckoutDataAttributes(),
            ),
            [static::HEADER_CONTENT_TYPE => static::MEDIA_TYPE_JSON],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $reloadedQuoteTransfer = $this->tester->reloadQuote($quoteTransfer);
        $this->assertTrue($reloadedQuoteTransfer->getIsLocked());
        $this->assertSame(
            $reloadedQuoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail(),
            $this->getResourceId($response),
        );
        $this->assertResponseAttributes($response, [
            'quoteApprovalUuid' => $reloadedQuoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail(),
            'status' => static::STATUS_WAITING,
            'approverCompanyUserUuid' => $approverCompanyUserTransfer->getUuidOrFail(),
            'approverName' => sprintf(
                '%s %s',
                $approverCompanyUserTransfer->getCustomerOrFail()->getFirstName(),
                $approverCompanyUserTransfer->getCustomerOrFail()->getLastName(),
            ),
        ]);
        $this->assertResponseAttributesPresent($response, ['createdAt', 'updatedAt']);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals')]
    public function testGivenAnApprovalRequestWithCheckoutDataWhenTheApproverReadsThePersistedCartThenItIsApplicableForApproval(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                ['approverCompanyUserUuid' => $participants->getApprover()->getUuidOrFail()] + $this->tester->arrangeCheckoutDataAttributes(),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue($this->tester->isQuoteApplicableForApprovalProcess($this->tester->reloadQuote($quoteTransfer)));
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals')]
    #[CoversApiRequestAttributes('billingAddress.id', 'shippingAddress.id')]
    public function testGivenAStoredAddressOfTheBuyerWhenRequestingApprovalReferencingItByIdThenTheApprovalIsCreated(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $buyerCustomerTransfer = $participants->getBuyer()->getCustomerOrFail();
        $quoteTransfer = $this->tester->arrangePersistedCart($buyerCustomerTransfer, static::CART_AMOUNT);
        $addressTransfer = $this->tester->haveCustomerAddress([AddressTransfer::FK_CUSTOMER => $buyerCustomerTransfer->getIdCustomerOrFail()]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                ['approverCompanyUserUuid' => $participants->getApprover()->getUuidOrFail()]
                    + $this->tester->arrangeCheckoutDataAttributesReferencingAnAddress(static::ADDRESS_KEY_ID, $addressTransfer->getUuidOrFail()),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue($this->tester->reloadQuote($quoteTransfer)->getIsLocked());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals')]
    #[CoversApiRequestAttributes('billingAddress.idCompanyBusinessUnitAddress', 'shippingAddress.idCompanyBusinessUnitAddress')]
    public function testGivenAnAddressOfTheBusinessUnitWhenRequestingApprovalReferencingItThenTheApprovalIsCreated(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), static::CART_AMOUNT);
        $companyUnitAddressTransfer = $this->tester->arrangeAddressOfCompanyBusinessUnit($participants->getBuyer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                ['approverCompanyUserUuid' => $participants->getApprover()->getUuidOrFail()]
                    + $this->tester->arrangeCheckoutDataAttributesReferencingAnAddress(
                        static::ADDRESS_KEY_ID_COMPANY_BUSINESS_UNIT_ADDRESS,
                        $companyUnitAddressTransfer->getUuidOrFail(),
                    ),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue($this->tester->reloadQuote($quoteTransfer)->getIsLocked());
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACartWaitingForApprovalWhenReadingTheApprovalsThenAllRequiredResponseAttributesAreReturned(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);
        $quoteApprovalTransfer = $quoteTransfer->getQuoteApprovals()->offsetGet(0);
        $approverCustomerTransfer = $participants->getApprover()->getCustomerOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([$quoteApprovalTransfer->getUuidOrFail()], $this->getResourceIds($response));
        $this->assertResponseAttributes($response, [
            'quoteApprovalUuid' => $quoteApprovalTransfer->getUuidOrFail(),
            'status' => static::STATUS_WAITING,
            'approverCompanyUserUuid' => $participants->getApprover()->getUuidOrFail(),
            'approverName' => sprintf('%s %s', $approverCustomerTransfer->getFirstName(), $approverCustomerTransfer->getLastName()),
            'createdAt' => $quoteApprovalTransfer->getCreatedAt(),
            'updatedAt' => $quoteApprovalTransfer->getUpdatedAt(),
        ]);
        $this->assertSame(static::STATUS_WAITING, $this->getJsonApiMembers($response, 'meta')[static::META_CART_APPROVAL_STATUS]);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals')]
    public function testGivenAnApprovalApprovedByTheApproverWhenReadingTheApprovalsThenTheCartStatusIsApproved(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveApprovedCart($participants, grandTotal: static::CART_AMOUNT);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(static::STATUS_APPROVED, $this->getJsonApiMembers($response, 'meta')[static::META_CART_APPROVAL_STATUS]);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals')]
    public function testGivenACartNeverSentForApprovalWhenReadingTheApprovalsThenThereIsNoneAndNoCartStatus(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, $quoteTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->getResourceIds($response));
        $meta = $this->getJsonApiMembers($response, 'meta');
        $this->assertArrayHasKey(static::META_CART_APPROVAL_STATUS, $meta);
        $this->assertNull($meta[static::META_CART_APPROVAL_STATUS]);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '002')]
    public function testGivenNoAccessTokenWhenRequestingApprovalThenItIsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, ['approverCompanyUserUuid' => static::UNKNOWN_CART_UUID]),
        );

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_MISSING_ACCESS_TOKEN);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenRequestingApprovalThenItIsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, ['approverCompanyUserUuid' => static::UNKNOWN_CART_UUID]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals', Response::HTTP_FORBIDDEN, '002')]
    public function testGivenNoAccessTokenWhenReadingTheApprovalsThenItIsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_FORBIDDEN, static::RESPONSE_CODE_MISSING_ACCESS_TOKEN);
    }

    #[CoversApiOperation('GET', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenReadingTheApprovalsThenItIsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_TEMPLATE, static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
