<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductLabelTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Products\Helper\ProductStorageDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

#[ReplaysOpenApiExamples('abstract-products', 'abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'bundled-products', 'concrete-products', 'concrete-product-availabilities', 'concrete-product-image-sets', 'concrete-product-prices', 'configurable-bundle-templates', 'product-labels', 'product-management-attributes', 'product-measurement-units', 'product-options', 'product-reviews', 'product-tax-sets', 'sales-units')]
/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ProductsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_PREFIX_ABSTRACT_PRODUCTS = '/abstract-products';

    protected const string VERB_POST = 'POST';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string UNKNOWN_CONTENT_KEY = 'no-such-content-key';

    protected const string UNKNOWN_PRODUCT_REVIEW_ID = '1';

    protected ProductsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $this->tester->stubSearchResult([]);

        if ($operation->verb === static::VERB_POST) {
            $this->tester->actingAsCustomer($this->tester->haveCustomer());
        }

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $productMeasurementUnitEntityTransfer = $this->tester->arrangePublishedProductMeasurementUnit();
        $productLabelTransfer = $this->tester->haveProductLabel([
            ProductLabelTransfer::IS_ACTIVE => true,
            ProductLabelTransfer::STORE_RELATION => $this->tester->buildAllStoresRelation()->toArray(),
        ]);
        $this->tester->publishProductStorage();

        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();
        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();

        return new OpenApiExampleReplayContext([
            'sku' => str_starts_with($operation->uriTemplate, static::URI_PREFIX_ABSTRACT_PRODUCTS) ? $abstractProductSku : $concreteProductSku,
            'abstractProductSku' => $abstractProductSku,
            'concreteProductSku' => $concreteProductSku,
            'idProductLabel' => (string)$productLabelTransfer->getIdProductLabelOrFail(),
            'idProductReview' => static::UNKNOWN_PRODUCT_REVIEW_ID,
            'code' => $productMeasurementUnitEntityTransfer->getCodeOrFail(),
            'attributeKey' => ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY,
            'uuid' => $this->tester->arrangePublishedConfigurableBundleTemplate()['uuid'],
            'cartId' => static::UNKNOWN_CART_UUID,
            'guestCartId' => static::UNKNOWN_CART_UUID,
            'id' => static::UNKNOWN_CONTENT_KEY,
        ]);
    }
}
