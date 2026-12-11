<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\QuoteApprovals\QuoteApprovalsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteApprovals
 * @group StorefrontApi
 * @group Integration
 * @group QuoteApprovalsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('quote-approvers', 'quote-approvals', 'quote-approval-cancel')]
class QuoteApprovalsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const int CART_AMOUNT = 80000;

    protected const int ROLE_LIMIT_AMOUNT = 50000;

    protected const string URI_VARIABLE_CART_UUID = 'cartUuid';

    protected const string URI_VARIABLE_QUOTE_APPROVAL_UUID = 'quoteApprovalUuid';

    protected const string URI_TEMPLATE_CANCEL = '/carts/{cartUuid}/quote-approvals/{quoteApprovalUuid}/cancel';

    protected QuoteApprovalsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        if ($operation->uriTemplate === static::URI_TEMPLATE_CANCEL) {
            return $this->createCancelReplayContext();
        }

        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());

        return new OpenApiExampleReplayContext(
            uriVariables: [static::URI_VARIABLE_CART_UUID => $quoteTransfer->getUuidOrFail()],
        );
    }

    protected function createCancelReplayContext(): OpenApiExampleReplayContext
    {
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT, buyerLimit: static::ROLE_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->haveCartWaitingForApproval($participants, grandTotal: static::CART_AMOUNT);

        return new OpenApiExampleReplayContext(
            uriVariables: [
                static::URI_VARIABLE_CART_UUID => $quoteTransfer->getUuidOrFail(),
                static::URI_VARIABLE_QUOTE_APPROVAL_UUID => $quoteTransfer->getQuoteApprovals()->offsetGet(0)->getUuidOrFail(),
            ],
        );
    }
}
