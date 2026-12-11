<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\PriceProductVolumes\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ProductPricesRestApi\ProductPricesRestApiConfig;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use SprykerApiTest\Glue\PriceProductVolumes\PriceProductVolumesApiTester;
use SprykerApiTest\Glue\PriceProductVolumes\RestApi\Fixtures\PriceProductVolumesRestApiFixtures;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group PriceProductVolumes
 * @group RestApi
 * @group ProductAbstractPriceProductVolumesRestApiCest
 * Add your own group annotations below this line
 */
class ProductAbstractPriceProductVolumesRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\PriceProductVolumes\RestApi\Fixtures\PriceProductVolumesRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(PriceProductVolumesApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\Products\RestApi\Fixtures\ProductsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(PriceProductVolumesRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractPrices(PriceProductVolumesApiTester $I): void
    {
        // Act
        $I->sendGET($I->formatFullUrl(
            '{resourceAbstractProducts}/{productAbstractSku}/{resourceAbstractProductPrices}',
            [
                'resourceAbstractProducts' => ProductsRestApiConfig::RESOURCE_ABSTRACT_PRODUCTS,
                'resourceAbstractProductPrices' => ProductPricesRestApiConfig::RESOURCE_ABSTRACT_PRODUCT_PRICES,
                'productAbstractSku' => $this->fixtures->getProductConcreteTransfer()->getAbstractSku(),
            ],
        ));

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource is of type abstract-product-prices')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfTypeWithSizeOf(ProductPricesRestApiConfig::RESOURCE_ABSTRACT_PRODUCT_PRICES, 1);

        $I->amSure('Returned resource has correct id')
            ->whenI()
            ->seeResourceCollectionHasResourceWithId($this->fixtures->getProductConcreteTransfer()->getAbstractSku());

        $I->amSure('Returned resource has volume prices')
            ->whenI()
            ->seeResourceCollectionHasAttribute($this->fixtures::VOLUME_PRICE_ATTRIBUTE_JSON_PATH);

        $I->amSure('Returned volume prices are correct')
            ->whenI()
            ->seeVolumePricesEqualToExpectedValue($this->fixtures::VOLUME_PRICE_DATA);
    }
}
