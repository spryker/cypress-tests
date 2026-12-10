<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\RelatedProducts\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use SprykerApiTest\Glue\RelatedProducts\RelatedProductsApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group RelatedProducts
 * @group RestApi
 * @group RelatedProductsRestApiCest
 * Add your own group annotations below this line
 */
class RelatedProductsRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\RelatedProducts\RestApi\RelatedProductsRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(RelatedProductsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\RelatedProducts\RestApi\RelatedProductsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(RelatedProductsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestRelatedProducts(RelatedProductsApiTester $I): void
    {
        // Arrange
        $productAbstractSku = $this->fixtures->getProductConcreteTransfer()->getAbstractSku();
        $url = $I->buildRelatedProductsUrl($this->fixtures->getAnotherProductConcreteTransfer()->getAbstractSku());

        // Act
        $I->sendGET($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Response data contains abstract-products resource collection')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfType(ProductsRestApiConfig::RESOURCE_ABSTRACT_PRODUCTS);

        $I->amSure('Resource collection has abstract-products resource')
            ->whenI()
            ->seeResourceCollectionHasResourceWithId($productAbstractSku);

        $I->amSure('Resource has correct self-link')
            ->whenI()
            ->seeResourceByIdHasSelfLink($productAbstractSku, $I->buildProductAbstractUrl($productAbstractSku));
    }
}
