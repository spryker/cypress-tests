<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use SprykerApiTest\Glue\Products\Helper\ProductStorageDataHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The abstract and concrete product shapes are answered by six operations between them — the two
 * reads by SKU, related products, both alternative-product reads and the content list — so the
 * required response attributes of each shape are asserted once, here, against the product
 * {@see \SprykerApiTest\Glue\Products\Helper\ProductStorageDataHelper::arrangePublishedProduct()} seeded.
 */
trait ProductShapeAssertionsTrait
{
    protected const string PRODUCT_SHAPE_ATTRIBUTE_NAME = 'name';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_DESCRIPTION = 'description';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_META_TITLE = 'metaTitle';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_META_KEYWORDS = 'metaKeywords';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_META_DESCRIPTION = 'metaDescription';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTES = 'attributes';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTE_NAMES = 'attributeNames';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTE_MAP = 'attributeMap';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_SUPER_ATTRIBUTES = 'superAttributes';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_SUPER_ATTRIBUTES_DEFINITION = 'superAttributesDefinition';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_REVIEW_COUNT = 'reviewCount';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_URL = 'url';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_PRODUCT_ABSTRACT_SKU = 'productAbstractSku';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_IS_DISCONTINUED = 'isDiscontinued';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_DISCONTINUED_NOTE = 'discontinuedNote';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE = 'productConfigurationInstance';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_DISPLAY_DATA = 'displayData';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_CONFIGURATION = 'configuration';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_CONFIGURATOR_KEY = 'configuratorKey';

    protected const string PRODUCT_SHAPE_ATTRIBUTE_IS_COMPLETE = 'isComplete';

    protected const int PRODUCT_SHAPE_NO_REVIEW_COUNT = 0;

    protected function assertAbstractProductShapeIsRecorded(
        Response $response,
        ProductConcreteTransfer $productConcreteTransfer,
        string $memberPath = '',
    ): void {
        $this->assertResponseAttributes($response, $this->buildSharedProductShapeExpectation($productConcreteTransfer, $memberPath) + [
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_SUPER_ATTRIBUTES => [
                ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY => [ProductStorageDataHelper::SUPER_ATTRIBUTE_VALUE],
            ],
        ]);
        // The url is minted from the product name, and the attribute map carries the variant tree.
        $this->assertResponseAttributesPresent($response, [
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_URL,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTE_MAP,
        ]);
    }

    protected function assertConcreteProductShapeIsRecorded(
        Response $response,
        ProductConcreteTransfer $productConcreteTransfer,
        string $memberPath = '',
    ): void {
        $this->assertResponseAttributes($response, $this->buildSharedProductShapeExpectation($productConcreteTransfer, $memberPath) + [
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_PRODUCT_ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_IS_DISCONTINUED => true,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_DISCONTINUED_NOTE => ProductStorageDataHelper::DISCONTINUED_NOTE,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => [
                static::PRODUCT_SHAPE_ATTRIBUTE_DISPLAY_DATA => ProductStorageDataHelper::DEFAULT_DISPLAY_DATA,
                static::PRODUCT_SHAPE_ATTRIBUTE_CONFIGURATION => ProductStorageDataHelper::DEFAULT_CONFIGURATION,
                static::PRODUCT_SHAPE_ATTRIBUTE_CONFIGURATOR_KEY => ProductStorageDataHelper::CONFIGURATOR_KEY,
                static::PRODUCT_SHAPE_ATTRIBUTE_IS_COMPLETE => true,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSharedProductShapeExpectation(
        ProductConcreteTransfer $productConcreteTransfer,
        string $memberPath,
    ): array {
        $localizedAttributesTransfer = $this->readProductShapeLocalizedAttributes($productConcreteTransfer);

        return [
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_NAME => $localizedAttributesTransfer->getNameOrFail(),
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_DESCRIPTION => $localizedAttributesTransfer->getDescription(),
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_META_TITLE => ProductStorageDataHelper::META_TITLE,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_META_KEYWORDS => ProductStorageDataHelper::META_KEYWORDS,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_META_DESCRIPTION => ProductStorageDataHelper::META_DESCRIPTION,
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTES => [
                ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY => ProductStorageDataHelper::SUPER_ATTRIBUTE_VALUE,
            ],
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_ATTRIBUTE_NAMES => [
                ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY => sprintf(
                    'product.attribute.%s',
                    ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY,
                ),
            ],
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_SUPER_ATTRIBUTES_DEFINITION => [
                ProductStorageDataHelper::SUPER_ATTRIBUTE_KEY,
            ],
            $memberPath . static::PRODUCT_SHAPE_ATTRIBUTE_REVIEW_COUNT => static::PRODUCT_SHAPE_NO_REVIEW_COUNT,
        ];
    }

    protected function readProductShapeLocalizedAttributes(
        ProductConcreteTransfer $productConcreteTransfer,
    ): LocalizedAttributesTransfer {
        return $productConcreteTransfer->getLocalizedAttributes()->offsetGet(0);
    }
}
