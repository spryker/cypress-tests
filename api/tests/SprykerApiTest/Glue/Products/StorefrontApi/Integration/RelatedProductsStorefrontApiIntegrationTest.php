<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductLabelLocalizedAttributesTransfer;
use Generated\Shared\Transfer\ProductLabelTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use Spryker\Shared\ProductRelation\ProductRelationTypes;
use SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The related-products endpoint of the `abstract-products` resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group RelatedProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class RelatedProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const int SINGLE_ELEMENT_COUNT = 1;

    protected const string URI_RELATED_PRODUCTS = '/abstract-products/%s/related-products';

    protected const string URI_RELATED_PRODUCTS_WITH_QUERY = '/abstract-products/%s/related-products?%s';

    /**
     * The router matches this template with an empty `{abstractProductSku}` segment, which is why
     * the double slash is deliberate rather than a typo.
     */
    protected const string URI_RELATED_PRODUCTS_WITHOUT_SKU = '/abstract-products//related-products';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_REVIEW_COUNT = 'reviewCount';

    protected const string ATTRIBUTE_AVERAGE_RATING = 'averageRating';

    protected const string ATTRIBUTE_URL = 'url';

    protected const string ATTRIBUTE_ATTRIBUTE_MAP = 'attributeMap';

    protected const string ATTRIBUTE_MAP_KEY_PRODUCT_CONCRETE_IDS = 'product_concrete_ids';

    protected const string RELATIONSHIP_PRODUCT_LABELS = 'product-labels';

    protected const string PRODUCT_LABEL_NAME = 'Storefront API related label';

    protected const int NO_REVIEW_COUNT = 0;

    protected ProductsApiIntegrationTester $tester;

    /**
     * A product relation is materialised by the back-office rule engine rather than by a write on
     * the storefront, so an unrelated product is the arrangeable success case: the endpoint answers
     * 200 with an empty collection, which is the contract for a product that has no relations.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products')]
    public function testGivenAProductWithoutRelationsWhenGetRelatedProductsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_RELATED_PRODUCTS, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    /**
     * The non-empty branch: the provider hands the materialised relation's member ids to the
     * abstract-product provider, which serves them as full abstract-product elements.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenARelatedProductWhenGetRelatedProductsThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();

        $sourceProductConcreteTransfer = $this->tester->arrangePublishedProduct();
        $relatedProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->arrangeMaterialisedProductRelation(
            $sourceProductConcreteTransfer->getFkProductAbstractOrFail(),
            $relatedProductConcreteTransfer->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_RELATED_PRODUCTS,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_RELATED_PRODUCTS, $sourceProductConcreteTransfer->getAbstractSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $collection);

        $relatedAbstractProductSku = $relatedProductConcreteTransfer->getAbstractSkuOrFail();

        $this->assertSame($relatedAbstractProductSku, (string)$collection[0][static::JSON_API_KEY_ID]);

        $attributes = $collection[0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($relatedAbstractProductSku, $attributes[static::ATTRIBUTE_SKU]);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_NAME]);
        $this->assertSame(static::NO_REVIEW_COUNT, $attributes[static::ATTRIBUTE_REVIEW_COUNT]);
        $this->assertNull($attributes[static::ATTRIBUTE_AVERAGE_RATING]);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_URL]);

        $productConcreteIds = $attributes[static::ATTRIBUTE_ATTRIBUTE_MAP][static::ATTRIBUTE_MAP_KEY_PRODUCT_CONCRETE_IDS];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $productConcreteIds);
        $this->assertSame($relatedProductConcreteTransfer->getSkuOrFail(), (string)$productConcreteIds[0]);
        $this->assertAbstractProductShapeIsRecorded($response, $relatedProductConcreteTransfer);
    }

    /**
     * The include machinery on a sub-resource collection route, which resolves the relationship
     * against every element the parent provider returned rather than against a single item.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products')]
    public function testGivenAnIncludedProductLabelWhenGetRelatedProductsThenItRespondsWithACompoundDocument(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();

        $sourceProductConcreteTransfer = $this->tester->arrangePublishedProduct();
        $relatedProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $productLabelTransfer = $this->arrangeProductLabelOnAbstractProduct(
            $relatedProductConcreteTransfer->getFkProductAbstractOrFail(),
        );

        $this->tester->arrangeMaterialisedProductRelation(
            $sourceProductConcreteTransfer->getFkProductAbstractOrFail(),
            $relatedProductConcreteTransfer->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_RELATED_PRODUCTS,
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_RELATED_PRODUCTS, $sourceProductConcreteTransfer->getAbstractSkuOrFail())
                . '?include=' . static::RELATIONSHIP_PRODUCT_LABELS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $expectedProductLabelIds = [(string)$productLabelTransfer->getIdProductLabelOrFail()];
        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame(
            $expectedProductLabelIds,
            $this->tester->relationshipIds(
                $collection[0][static::JSON_API_KEY_RELATIONSHIPS],
                static::RELATIONSHIP_PRODUCT_LABELS,
            ),
        );
        $this->assertSame(
            $expectedProductLabelIds,
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_LABELS),
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenAFullyRelatedProductIsRelatedWhenGetRelatedProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $this->tester->registerProductRelationStorageEventSubscriber();

        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];
        $sourceProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->arrangeMaterialisedProductRelation(
            $sourceProductConcreteTransfer->getFkProductAbstractOrFail(),
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getFkProductAbstractOrFail(),
            ProductRelationTypes::TYPE_RELATED_PRODUCTS,
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_RELATED_PRODUCTS_WITH_QUERY,
            $sourceProductConcreteTransfer->getAbstractSkuOrFail(),
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptySkuSegmentWhenGetRelatedProductsThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RELATED_PRODUCTS_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/related-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetRelatedProductsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_RELATED_PRODUCTS, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    protected function arrangeProductLabelOnAbstractProduct(int $idProductAbstract): ProductLabelTransfer
    {
        $productLabelTransfer = $this->tester->haveProductLabel(
            [
                ProductLabelTransfer::IS_ACTIVE => true,
                // The dictionary publisher skips a label that is not assigned to the requesting store.
                ProductLabelTransfer::STORE_RELATION => $this->tester->buildAllStoresRelation()->toArray(),
            ],
            [ProductLabelLocalizedAttributesTransfer::NAME => static::PRODUCT_LABEL_NAME],
        );

        $this->tester->haveProductLabelToAbstractProductRelation(
            $productLabelTransfer->getIdProductLabelOrFail(),
            $idProductAbstract,
        );

        $this->tester->publishProductStorage();

        return $productLabelTransfer;
    }
}
