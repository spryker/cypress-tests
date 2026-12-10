<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\RestApi;

use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiTester;
use SprykerApiTest\Glue\QuoteRequests\RestApi\Fixtures\QuoteRequestsRestApiFixtures;

/**
 * What is left of the legacy end-to-end coverage after the StorefrontApiIntegration suite took it
 * over: only the revise flow, which the API Platform stack cannot serve yet.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group RestApi
 * @group QuoteRequestsRestApiCest
 *  Add your own group annotations below this line
 */
class QuoteRequestsRestApiCest
{
    /**
     * @var string
     */
    protected const METADATA = [
        'purchase_order_number' => 'PO-123456',
        'delivery_date' => '2046-05-20',
        'note' => 'Note for the request',
    ];

    protected QuoteRequestsRestApiFixtures $fixtures;

    public function loadFixtures(QuoteRequestsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\QuoteRequests\RestApi\Fixtures\QuoteRequestsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(QuoteRequestsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function testShouldNotReviseQuoteRequest(QuoteRequestsApiTester $I): void
    {
        // Arrange
        $I->authorizeCustomerToGlue($this->fixtures->getCustomerTransfer());

        $cartUuid = $this->createNewCartAndReturnCartUuid('cart5', $I);
        $this->addProductToCart($cartUuid, $this->fixtures->getProductConcreteTransfer1()->getSku(), 3, $I);

        $quoteRequestUuid = $this->createQuoteRequestAndReturnRequestUuid($cartUuid, $I);

        // Act
        $this->reviseQuoteRequest($quoteRequestUuid, $I);

        // Assert
        $I->seeResponseCodeIs(422);
        $I->assertEquals('Wrong Quote Request status for this operation.', $I->grabDataFromResponseByJsonPath('$.errors[0].detail')[0]);
    }

    protected function createNewCartAndReturnCartUuid(string $cartName, QuoteRequestsApiTester $I): string
    {
        $I->sendPOST('/carts', [
            'data' => [
                'type' => 'carts',
                'attributes' => [
                    'priceMode' => 'GROSS_MODE',
                    'currency' => 'EUR',
                    'store' => 'DE',
                    'name' => $cartName,
                ],
            ],
        ]);

        return $I->grabDataFromResponseByJsonPath('$.data.id')[0];
    }

    protected function addProductToCart(string $cartUuid, string $sku, int $quantity, QuoteRequestsApiTester $I): void
    {
        $I->sendPOST('/carts/' . $cartUuid . '/items', [
            'data' => [
                'type' => 'items',
                'attributes' => [
                    'sku' => $sku,
                    'quantity' => $quantity,
                ],
            ],
        ]);
    }

    protected function createQuoteRequestAndReturnRequestUuid(string $cartUuid, QuoteRequestsApiTester $I): string
    {
        $I->sendPOST('/quote-requests', [
            'data' => [
                'type' => 'quote-requests',
                'attributes' => [
                    'cartUuid' => $cartUuid,
                    'metadata' => static::METADATA,
                ],
            ],
        ]);

        return $I->grabDataFromResponseByJsonPath('$.data.id')[0];
    }

    protected function reviseQuoteRequest(string $quoteRequestUuid, QuoteRequestsApiTester $I): void
    {
        $I->sendPost('/quote-requests/' . $quoteRequestUuid . '/quote-request-revise', [
            'data' => [
                'type' => 'quote-request-revise',
                'attributes' => [],
            ],
        ]);
    }
}
