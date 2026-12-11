<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Generated\Shared\Transfer\ReturnReasonSearchCollectionTransfer;
use Generated\Shared\Transfer\ReturnReasonSearchTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every servable operation of the order and return resources
 * against a customer who owns an order and a return of it.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrdersOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('orders', 'order-items', 'returns', 'return-reasons')]
class OrdersOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    /**
     * @uses \Spryker\Client\SalesReturnSearch\Plugin\Elasticsearch\ResultFormatter\ReturnReasonSearchResultFormatterPlugin::NAME
     */
    protected const string SEARCH_RESULT_RETURN_REASON_COLLECTION = 'ReturnReasonCollection';

    protected const string RETURN_REASON_NAME = 'Damaged on arrival';

    protected const int RETURN_REASON_COUNT = 1;

    protected OrdersApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $returnTransfer = $this->tester->arrangePersistedReturn($customerTransfer);
        $returnableItemTransfer = $this->tester->arrangeReturnableOrderItem($customerTransfer);
        $this->tester->stubSearchResult([
            static::SEARCH_RESULT_RETURN_REASON_COLLECTION => (new ReturnReasonSearchCollectionTransfer())
                ->addReturnReason((new ReturnReasonSearchTransfer())->setName(static::RETURN_REASON_NAME))
                ->setNbResults(static::RETURN_REASON_COUNT),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return new OpenApiExampleReplayContext(
            [
                'customerReference' => $customerTransfer->getCustomerReferenceOrFail(),
                'orderReference' => $saveOrderTransfer->getOrderReferenceOrFail(),
                'uuid' => $this->tester->arrangeFirstOrderItem($saveOrderTransfer)->getUuidOrFail(),
                'returnReference' => $returnTransfer->getReturnReferenceOrFail(),
            ],
            bodyAttributeOverrides: [
                'returnItems' => $this->tester->buildReturnRequestAttributes($returnableItemTransfer)['returnItems'],
            ],
        );
    }
}
