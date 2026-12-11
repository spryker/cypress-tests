<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AlternativeProducts\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use SprykerApiTest\Glue\AlternativeProducts\AlternativeProductsRestApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AlternativeProducts
 * @group RestApi
 * @group AbstractAlternativeProductsRestApiCest
 * Add your own group annotations below this line
 */
class AbstractAlternativeProductsRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\AlternativeProducts\RestApi\AbstractAlternativeProductsRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(AlternativeProductsRestApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\AlternativeProducts\RestApi\AbstractAlternativeProductsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(AbstractAlternativeProductsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestAbstractAlternativeProducts(AlternativeProductsRestApiTester $I): void
    {
        // Arrange
        $I->haveFullProduct();
        $productAbstractSku = $this->fixtures->getAlternativeProductConcreteTransfer()->getAbstractSku();
        $url = $I->buildAbstractAlternativeProductsUrl(
            $this->fixtures->getProductConcreteTransfer()->getSku(),
        );

        // Act
        $I->sendGET($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Response data contains resource collection')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfType(ProductsRestApiConfig::RESOURCE_ABSTRACT_PRODUCTS);

        $I->amSure('Resource collection has resource')
            ->whenI()
            ->seeResourceCollectionHasResourceWithId($productAbstractSku);

        $I->amSure('Resource has correct self-link')
            ->whenI()
            ->seeResourceByIdHasSelfLink($productAbstractSku, $I->buildProductAbstractUrl($productAbstractSku));
    }

    /**
     * @depends loadFixtures
     */
    public function requestAbstractAlternativeProductsByNotExistingProductConcreteSku(
        AlternativeProductsRestApiTester $I,
    ): void {
        // Act
        $I->sendGET($I->buildAbstractAlternativeProductsUrl('NotExistingSku'));

        // Assert
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }
}
