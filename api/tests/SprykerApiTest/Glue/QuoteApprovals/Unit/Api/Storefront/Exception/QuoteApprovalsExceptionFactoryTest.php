<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\Unit\Api\Storefront\Exception;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MessageTransfer;
use Generated\Shared\Transfer\QuoteApprovalResponseTransfer;
use Spryker\Glue\QuoteApprovalsRestApi\Api\Storefront\Exception\QuoteApprovalsExceptionFactory;
use Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteApprovals
 * @group Unit
 * @group Api
 * @group Storefront
 * @group Exception
 * @group QuoteApprovalsExceptionFactoryTest
 * Add your own group annotations below this line
 */
class QuoteApprovalsExceptionFactoryTest extends Unit
{
    protected const string UNKNOWN_MESSAGE = 'quote_approval.create.some_refusal_the_mapping_does_not_know';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL
     */
    protected const string RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL = '5754';

    /**
     * @uses \Spryker\Zed\QuoteApproval\Business\QuoteApproval\QuoteApprovalRequestValidator::GLOSSARY_KEY_CANT_SEND_FOR_APPROVE_EMPTY_QUOTE
     */
    protected const string GLOSSARY_KEY_CANT_SEND_FOR_APPROVE_EMPTY_QUOTE = 'quote_approval.create.cant_send_for_approve_empty_quote';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_CODE_CART_OWNER_REQUIRED
     */
    protected const string RESPONSE_CODE_CART_OWNER_REQUIRED = '5756';

    /**
     * @uses \Spryker\Zed\QuoteApproval\Business\QuoteApproval\QuoteApprovalRequestValidator::GLOSSARY_KEY_DO_NOT_HAVE_PERMISSION_TO_CANCEL_APPROVAL_REQUEST
     */
    protected const string GLOSSARY_KEY_DO_NOT_HAVE_PERMISSION_TO_CANCEL_APPROVAL_REQUEST = 'quote_approval.cancel.do_not_have_permission';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED
     */
    protected const string RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED = 'Only the requester of the approval can cancel it.';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_CART_OWNER_REQUIRED
     */
    protected const string RESPONSE_DETAIL_CART_OWNER_REQUIRED = 'Only the owner of the cart can send it for approval.';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_EMPTY_CART
     */
    protected const string RESPONSE_DETAIL_EMPTY_CART = 'An empty cart cannot be sent for approval.';

    /**
     * @uses \Spryker\Glue\QuoteApprovalsRestApi\QuoteApprovalsRestApiConfig::RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_CREATED
     */
    protected const string RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_CREATED = 'The approval of the cart could not be requested.';

    public function testGivenAMessageTheMappingDoesNotKnowWhenBuildingTheExceptionThenTheCartIsNotReadyWithTheMessageAsDetail(): void
    {
        // Arrange
        $quoteApprovalResponseTransfer = (new QuoteApprovalResponseTransfer())
            ->setIsSuccessful(false)
            ->addMessage((new MessageTransfer())->setValue(static::UNKNOWN_MESSAGE));

        // Act
        $exception = $this->createExceptionFactory()->createExceptionFromQuoteApprovalResponse($quoteApprovalResponseTransfer);

        // Assert
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getStatusCode());
        $this->assertSame(static::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL, $exception->getErrorCode());
        $this->assertSame(static::UNKNOWN_MESSAGE, $exception->getMessage());
    }

    public function testGivenZedsEmptyCartMessageWhenBuildingTheExceptionThenTheCartIsNotReadyBecauseItIsEmpty(): void
    {
        // Arrange
        $quoteApprovalResponseTransfer = (new QuoteApprovalResponseTransfer())
            ->setIsSuccessful(false)
            ->addMessage((new MessageTransfer())->setValue(static::GLOSSARY_KEY_CANT_SEND_FOR_APPROVE_EMPTY_QUOTE));

        // Act
        $exception = $this->createExceptionFactory()->createExceptionFromQuoteApprovalResponse($quoteApprovalResponseTransfer);

        // Assert
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getStatusCode());
        $this->assertSame(static::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL, $exception->getErrorCode());
        $this->assertSame(static::RESPONSE_DETAIL_EMPTY_CART, $exception->getMessage());
    }

    public function testGivenZedsCancelPermissionMessageWhenBuildingTheExceptionThenOnlyTheRequesterMayCancel(): void
    {
        // Arrange
        $quoteApprovalResponseTransfer = (new QuoteApprovalResponseTransfer())
            ->setIsSuccessful(false)
            ->addMessage((new MessageTransfer())->setValue(static::GLOSSARY_KEY_DO_NOT_HAVE_PERMISSION_TO_CANCEL_APPROVAL_REQUEST));

        // Act
        $exception = $this->createExceptionFactory()->createExceptionFromQuoteApprovalResponse($quoteApprovalResponseTransfer);

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $exception->getStatusCode());
        $this->assertSame(static::RESPONSE_CODE_CART_OWNER_REQUIRED, $exception->getErrorCode());
        $this->assertSame(static::RESPONSE_DETAIL_QUOTE_APPROVAL_CANCEL_NOT_PERMITTED, $exception->getMessage());
    }

    public function testGivenACartNotOwnedByTheCallerWhenBuildingTheExceptionThenOnlyTheOwnerMaySendIt(): void
    {
        // Act
        $exception = $this->createExceptionFactory()->createCartOwnerRequiredException();

        // Assert
        $this->assertSame(Response::HTTP_FORBIDDEN, $exception->getStatusCode());
        $this->assertSame(static::RESPONSE_CODE_CART_OWNER_REQUIRED, $exception->getErrorCode());
        $this->assertSame(static::RESPONSE_DETAIL_CART_OWNER_REQUIRED, $exception->getMessage());
    }

    public function testGivenASuccessWithoutTheApprovalWhenBuildingTheExceptionThenTheCartIsNotReadyAndTheApprovalWasNotCreated(): void
    {
        // Act
        $exception = $this->createExceptionFactory()->createQuoteApprovalNotCreatedException();

        // Assert
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $exception->getStatusCode());
        $this->assertSame(static::RESPONSE_CODE_CART_NOT_READY_FOR_APPROVAL, $exception->getErrorCode());
        $this->assertSame(static::RESPONSE_DETAIL_QUOTE_APPROVAL_NOT_CREATED, $exception->getMessage());
    }

    protected function createExceptionFactory(): QuoteApprovalsExceptionFactory
    {
        return new QuoteApprovalsExceptionFactory(new QuoteApprovalsRestApiConfig());
    }
}
