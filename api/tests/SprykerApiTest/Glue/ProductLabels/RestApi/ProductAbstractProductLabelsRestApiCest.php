<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ProductLabels\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ProductLabelsRestApi\ProductLabelsRestApiConfig;
use SprykerApiTest\Glue\ProductLabels\ProductLabelsApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group ProductLabels
 * @group RestApi
 * @group ProductAbstractProductLabelsRestApiCest
 * Add your own group annotations below this line
 */
class ProductAbstractProductLabelsRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\ProductLabels\RestApi\ProductLabelsRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(ProductLabelsApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\ProductLabels\RestApi\ProductLabelsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(ProductLabelsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractWithProductLabelsRelationship(ProductLabelsApiTester $I): void
    {
        // Arrange
        $idProductLabel = $this->fixtures->getProductLabelTransfer()->getIdProductLabel();
        $url = $I->buildProductAbstractUrl(
            $this->fixtures->getProductConcreteTransferWithLabel()->getAbstractSku(),
            [
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
            ],
        );

        // Act
        $I->sendGET($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('The returned resource has product-labels relationship')
            ->whenI()
            ->seeSingleResourceHasRelationshipByTypeAndId(
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
                (string)$idProductLabel,
            );

        $I->amSure('The returned resource has product-labels include')
            ->whenI()
            ->seeIncludesContainsResourceByTypeAndId(
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
                (string)$idProductLabel,
            );

        $I->amSure('The include has correct self-link')
            ->whenI()
            ->seeIncludedResourceByTypeAndIdHasSelfLink(
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
                (string)$idProductLabel,
                $I->buildProductLabelUrl($idProductLabel),
            );
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractWithoutProductLabelsRelationship(ProductLabelsApiTester $I): void
    {
        // Arrange
        $url = $I->buildProductAbstractUrl(
            $this->fixtures->getProductConcreteTransfer()->getAbstractSku(),
            [
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
            ],
        );

        // Act
        $I->sendGET($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('The returned resource does not have product-labels includes')
            ->whenI()
            ->dontSeeIncludesContainResourceOfType(ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS);
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractWithProductLabelsRelationshipByPost(ProductLabelsApiTester $I): void
    {
        // Arrange
        $url = $I->buildProductAbstractUrl(
            $this->fixtures->getProductConcreteTransferWithLabel()->getAbstractSku(),
            [
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
            ],
        );

        // Act
        $I->sendPOST($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
        $I->seeResponseIsJson();
    }

    /**
     * @depends loadFixtures
     */
    public function requestProductAbstractWithProductLabelRelationshipByPatch(ProductLabelsApiTester $I): void
    {
        // Arrange
        $url = $I->buildProductAbstractUrl(
            $this->fixtures->getProductConcreteTransferWithLabel()->getAbstractSku(),
            [
                ProductLabelsRestApiConfig::RESOURCE_PRODUCT_LABELS,
            ],
        );

        // Act
        $I->sendPATCH($url);

        // Assert
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
        $I->seeResponseIsJson();
    }
}
