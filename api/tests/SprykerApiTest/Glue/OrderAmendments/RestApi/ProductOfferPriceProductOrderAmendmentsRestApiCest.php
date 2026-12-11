<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\OrderAmendments\RestApi;

use Spryker\Glue\CartReorderRestApi\CartReorderRestApiConfig;
use SprykerApiTest\Glue\OrderAmendments\OrderAmendmentsApiTester;
use SprykerApiTest\Glue\OrderAmendments\RestApi\Fixtures\ProductOfferPriceOrderAmendmentRestApiFixtures;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group OrderAmendments
 * @group RestApi
 * @group ProductOfferPriceProductOrderAmendmentsRestApiCest
 * Add your own group annotations below this line
 */
class ProductOfferPriceProductOrderAmendmentsRestApiCest
{
    protected ProductOfferPriceOrderAmendmentRestApiFixtures $fixtures;

    public function loadFixtures(OrderAmendmentsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\OrderAmendments\RestApi\Fixtures\ProductOfferPriceOrderAmendmentRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(ProductOfferPriceOrderAmendmentRestApiFixtures::class);
        $this->fixtures = $fixtures;
    }

    public function requestCreateOrderAmendmentWithProductOfferPricesSavedFromTheOrder(OrderAmendmentsApiTester $I): void
    {
        // Arrange
        $I->authorizeCustomerToGlue($this->fixtures->getCustomerTransfer());

        $this->assertProductPricesBeforeOrderAmendment($I);

        $requestPayload = [
            'data' => [
                'type' => CartReorderRestApiConfig::RESOURCE_CART_REORDER,
                'attributes' => [
                    'orderReference' => $this->fixtures->getReadyForAmendmentOrderTransfer()->getOrderReferenceOrFail(),
                    'isAmendment' => true,
                ],
            ],
        ];

        // Act
        $I->sendPost($I->getCartReorderUrl(), $requestPayload);

        // Assert
        $I->assertSame(
            ProductOfferPriceOrderAmendmentRestApiFixtures::DEFAULT_UNIT_PRICE_AMOUNT,
            $I->grabDataFromResponseByJsonPath('$.included[?(@.attributes.sku=="' . $this->fixtures->getProductWithBiggerPrice()->getSku() . '")].attributes.calculations.unitPrice')[0],
        );

        $I->assertSame(
            ProductOfferPriceOrderAmendmentRestApiFixtures::LOWER_UNIT_PRICE_AMOUNT,
            $I->grabDataFromResponseByJsonPath('$.included[?(@.attributes.sku=="' . $this->fixtures->getProductWithLowerPrice()->getSku() . '")].attributes.calculations.unitPrice')[0],
        );
    }

    protected function assertProductPricesBeforeOrderAmendment(OrderAmendmentsApiTester $I): void
    {
        $I->sendGET($I->getProductOfferPricesUrl($this->fixtures->getProductOfferWithBiggerPrice()->getProductOfferReference()));

        $I->assertSame(
            ProductOfferPriceOrderAmendmentRestApiFixtures::BIGGER_UNIT_PRICE_AMOUNT,
            $I->getDataFromResponseByJsonPath('$.data[0].attributes.prices[0].grossAmount'),
        );

        $I->sendGET($I->getProductOfferPricesUrl($this->fixtures->getProductOfferWithLowerPrice()->getProductOfferReference()));

        $I->assertSame(
            ProductOfferPriceOrderAmendmentRestApiFixtures::LOWER_UNIT_PRICE_AMOUNT,
            $I->getDataFromResponseByJsonPath('$.data[0].attributes.prices[0].grossAmount'),
        );
    }
}
