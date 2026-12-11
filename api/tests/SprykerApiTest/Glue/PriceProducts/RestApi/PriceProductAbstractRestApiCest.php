<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\PriceProducts\RestApi;

use Codeception\Util\HttpCode;
use SprykerApiTest\Glue\PriceProducts\PriceProductsApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group PriceProducts
 * @group RestApi
 * @group PriceProductAbstractRestApiCest
 * Add your own group annotations below this line
 */
class PriceProductAbstractRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\PriceProducts\RestApi\PriceProductsRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(PriceProductsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\PriceProducts\RestApi\PriceProductsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(PriceProductsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestTheNonExistingProductAbstractPrices(PriceProductsApiTester $I): void
    {
        //act
        $I->sendGET('abstract-products/non-exist/abstract-product-prices');

        //assert
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractPricesWithoutId(PriceProductsApiTester $I): void
    {
        //act
        $I->sendGET('abstract-product-prices');

        //assert
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
    }

    /**
     * @depends loadFixtures
     */
    public function requestExistingProductAbstractPrices(PriceProductsApiTester $I): void
    {
        //act
        $I->sendGET(
            $I->formatUrl(
                'abstract-products/{ProductAbstractSku}/abstract-product-prices',
                [
                    'ProductAbstractSku' => $this->fixtures->getProductConcreteTransfer()->getAbstractSku(),
                ],
            ),
        );

        //assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource is of type abstract-product-prices')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfTypeWithSizeOf('abstract-product-prices', 1);

        $I->amSure('Returned resource has correct id')
            ->whenI()
            ->seeResourceCollectionHasResourceWithId($this->fixtures->getProductConcreteTransfer()->getAbstractSku());
    }
}
