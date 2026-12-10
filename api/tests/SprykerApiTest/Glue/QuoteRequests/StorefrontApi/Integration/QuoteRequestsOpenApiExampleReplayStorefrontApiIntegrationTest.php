<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every quote-request operation against an authenticated company
 * user owning a draft quote request and a persisted cart, so the example reaches the quote request
 * instead of stopping at an unknown reference.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('quote-requests', 'quote-request-cancel', 'quote-request-convert-to-quote', 'quote-request-revise', 'quote-request-send-to-user')]
class QuoteRequestsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string ATTRIBUTE_CART_UUID = 'cartUuid';

    protected QuoteRequestsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);
        $quoteTransfer = $this->tester->arrangePersistedCart($companyUserTransfer);

        return new OpenApiExampleReplayContext(
            uriVariables: ['quoteRequestReference' => $quoteRequestTransfer->getQuoteRequestReferenceOrFail()],
            bodyAttributeOverrides: [static::ATTRIBUTE_CART_UUID => $quoteTransfer->getUuidOrFail()],
        );
    }
}
