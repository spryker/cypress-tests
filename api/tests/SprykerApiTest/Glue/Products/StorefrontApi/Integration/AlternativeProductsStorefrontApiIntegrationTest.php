<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\PaginationSearchResultTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductReviewTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The two alternative-product endpoints of the `concrete-products` resource: a concrete product
 * declares alternatives by SKU, and the endpoint answers with the abstract or the concrete
 * products behind them.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group AlternativeProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AlternativeProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const string URI_ABSTRACT_ALTERNATIVE_PRODUCTS = '/concrete-products/%s/abstract-alternative-products';

    protected const string URI_CONCRETE_ALTERNATIVE_PRODUCTS = '/concrete-products/%s/concrete-alternative-products';

    protected const string URI_ABSTRACT_ALTERNATIVE_PRODUCTS_WITH_INCLUDES = '/concrete-products/%s/abstract-alternative-products?include=%s';

    protected const string URI_CONCRETE_ALTERNATIVE_PRODUCTS_WITH_INCLUDES = '/concrete-products/%s/concrete-alternative-products?include=%s';

    protected const string URI_ABSTRACT_ALTERNATIVE_PRODUCTS_WITH_QUERY = '/concrete-products/%s/abstract-alternative-products?%s';

    protected const string URI_CONCRETE_ALTERNATIVE_PRODUCTS_WITH_QUERY = '/concrete-products/%s/concrete-alternative-products?%s';

    protected const string UNKNOWN_CONCRETE_PRODUCT_SKU = 'no-such-concrete-product';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_PRODUCT_ABSTRACT_SKU = 'productAbstractSku';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_DESCRIPTION = 'description';

    /**
     * @var array<string>
     */
    protected const array INCLUDED_RELATIONSHIP_NAMES = [
        'abstract-product-image-sets',
        'abstract-product-availabilities',
        'abstract-product-prices',
    ];

    /**
     * @var array<string>
     */
    protected const array CONCRETE_INCLUDED_RELATIONSHIP_NAMES = [
        'concrete-product-image-sets',
        'concrete-product-availabilities',
        'concrete-product-prices',
    ];

    protected const string RESOURCE_PRODUCT_REVIEWS = 'product-reviews';

    /**
     * @uses \Spryker\Glue\ProductReviewsRestApi\Api\Storefront\Provider\ProductReviewsStorefrontProvider::PRODUCT_REVIEWS_KEY
     */
    protected const string SEARCH_RESULT_KEY_PRODUCT_REVIEWS = 'productReviews';

    /**
     * @uses \Spryker\Glue\ProductReviewsRestApi\Api\Storefront\Provider\ProductReviewsStorefrontProvider::PAGINATION_KEY
     */
    protected const string SEARCH_RESULT_KEY_PAGINATION = 'pagination';

    protected const int PRODUCT_REVIEW_ID = 42;

    protected const int PRODUCT_REVIEW_RATING = 4;

    protected const int SINGLE_ELEMENT_COUNT = 1;

    protected const int NO_ELEMENT_COUNT = 0;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAbstractAlternativeWhenGetAbstractAlternativeProductsThenItRespondsWithTheAlternative(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $alternativeProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(
            static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS,
            $productConcreteTransfer->getSkuOrFail(),
        ));

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $collection);
        $this->assertSame($alternativeProductConcreteTransfer->getAbstractSkuOrFail(), $collection[0][static::JSON_API_KEY_ID]);
        $this->assertSame(
            $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
            $collection[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SKU],
        );
        $this->assertAbstractProductShapeIsRecorded($response, $alternativeProductConcreteTransfer);
    }

    /**
     * A concrete product that declares no alternative is answered with an empty collection, not with
     * the not-found its unknown-SKU sibling answers.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products')]
    public function testGivenNoAlternativeWhenGetAbstractAlternativeProductsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCount(static::NO_ELEMENT_COUNT, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products')]
    public function testGivenIncludedRelationshipsWhenGetAbstractAlternativeProductsThenItRespondsWithACompoundDocument(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $alternativeProductConcreteTransfer = $this->tester->arrangePublishedProduct();
        $idAlternativeProductAbstract = $alternativeProductConcreteTransfer->getFkProductAbstractOrFail();

        $this->tester->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $idAlternativeProductAbstract,
        ]);
        $this->tester->havePriceProductAbstract($idAlternativeProductAbstract);
        $this->tester->haveAvailabilityAbstract($alternativeProductConcreteTransfer);
        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS_WITH_INCLUDES,
            $productConcreteTransfer->getSkuOrFail(),
            implode(',', static::INCLUDED_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $relationships = $document[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_RELATIONSHIPS];

        foreach (static::INCLUDED_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertCount(
                static::SINGLE_ELEMENT_COUNT,
                $relationships[$relationshipName][static::JSON_API_KEY_DATA],
                $relationshipName,
            );
        }

        $includedTypes = array_column($document[static::JSON_API_KEY_INCLUDED], static::JSON_API_KEY_TYPE);
        sort($includedTypes);

        $expectedTypes = static::INCLUDED_RELATIONSHIP_NAMES;
        sort($expectedTypes);

        $this->assertSame($expectedTypes, $includedTypes);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products')]
    public function testGivenAReviewedAbstractAlternativeWhenGetAbstractAlternativeProductsWithReviewsIncludeThenTheReviewIsLinked(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $alternativeProductConcreteTransfer = $this->tester->arrangePublishedProduct();
        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
        );
        $this->tester->publishProductStorage();
        $this->tester->stubSearchResult([
            static::SEARCH_RESULT_KEY_PRODUCT_REVIEWS => [
                (new ProductReviewTransfer())
                    ->setIdProductReview(static::PRODUCT_REVIEW_ID)
                    ->setRating(static::PRODUCT_REVIEW_RATING),
            ],
            static::SEARCH_RESULT_KEY_PAGINATION => (new PaginationSearchResultTransfer())
                ->setNumFound(static::SINGLE_ELEMENT_COUNT)
                ->setCurrentPage(static::SINGLE_ELEMENT_COUNT)
                ->setMaxPage(static::SINGLE_ELEMENT_COUNT)
                ->setCurrentItemsPerPage(static::SINGLE_ELEMENT_COUNT),
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS_WITH_INCLUDES, $productConcreteTransfer->getSkuOrFail(), static::RESOURCE_PRODUCT_REVIEWS),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $alternative = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];
        $this->assertSame(
            [(string)static::PRODUCT_REVIEW_ID],
            array_column($alternative[static::JSON_API_KEY_RELATIONSHIPS][static::RESOURCE_PRODUCT_REVIEWS][static::JSON_API_KEY_DATA] ?? [], static::JSON_API_KEY_ID),
        );
        $this->assertSame(
            [(string)static::PRODUCT_REVIEW_ID],
            array_column($this->findIncludedResources($response, static::RESOURCE_PRODUCT_REVIEWS), static::JSON_API_KEY_ID),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenAFullyRelatedAbstractAlternativeWhenGetAbstractAlternativeProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getAbstractSkuOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS_WITH_QUERY,
            $productConcreteTransfer->getSkuOrFail(),
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/abstract-alternative-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetAbstractAlternativeProductsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_ALTERNATIVE_PRODUCTS, static::UNKNOWN_CONCRETE_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_CONCRETE_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_CONCRETE_PRODUCT,
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-alternative-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConcreteAlternativeWhenGetConcreteAlternativeProductsThenItRespondsWithTheAlternative(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $alternativeProductConcreteTransfer = $this->tester->arrangePublishedDiscontinuedConfigurableProduct();
        $alternativeProductSku = $alternativeProductConcreteTransfer->getSkuOrFail();

        $this->tester->haveProductAlternative($productConcreteTransfer, $alternativeProductSku);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_ALTERNATIVE_PRODUCTS, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(
            static::URI_CONCRETE_ALTERNATIVE_PRODUCTS,
            $productConcreteTransfer->getSkuOrFail(),
        ));

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $collection);
        $this->assertSame($alternativeProductSku, $collection[0][static::JSON_API_KEY_ID]);

        $attributes = $collection[0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($alternativeProductSku, $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame(
            $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
            $attributes[static::ATTRIBUTE_PRODUCT_ABSTRACT_SKU],
        );
        $this->assertConcreteProductShapeIsRecorded($response, $alternativeProductConcreteTransfer);
    }

    /**
     * A concrete product that declares no alternative is answered with an empty collection, not with
     * the not-found its unknown-SKU sibling answers.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-alternative-products')]
    public function testGivenNoAlternativeWhenGetConcreteAlternativeProductsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_ALTERNATIVE_PRODUCTS, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCount(static::NO_ELEMENT_COUNT, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-alternative-products')]
    public function testGivenIncludedRelationshipsWhenGetConcreteAlternativeProductsThenItRespondsWithACompoundDocument(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $alternativeProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT => $alternativeProductConcreteTransfer->getIdProductConcreteOrFail(),
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $alternativeProductConcreteTransfer->getFkProductAbstractOrFail(),
        ]);
        $this->tester->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT => $alternativeProductConcreteTransfer->getSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $alternativeProductConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $alternativeProductConcreteTransfer->getIdProductConcreteOrFail(),
        ]);
        $this->tester->haveAvailabilityAbstract($alternativeProductConcreteTransfer);
        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $alternativeProductConcreteTransfer->getSkuOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_ALTERNATIVE_PRODUCTS_WITH_INCLUDES,
            $productConcreteTransfer->getSkuOrFail(),
            implode(',', static::CONCRETE_INCLUDED_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $relationships = $document[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_RELATIONSHIPS];

        foreach (static::CONCRETE_INCLUDED_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertCount(
                static::SINGLE_ELEMENT_COUNT,
                $relationships[$relationshipName][static::JSON_API_KEY_DATA],
                $relationshipName,
            );
        }

        $includedTypes = array_column($document[static::JSON_API_KEY_INCLUDED], static::JSON_API_KEY_TYPE);
        sort($includedTypes);

        $expectedTypes = static::CONCRETE_INCLUDED_RELATIONSHIP_NAMES;
        sort($expectedTypes);

        $this->assertSame($expectedTypes, $includedTypes);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-alternative-products')]
    #[CoversApiIncludes('abstract-products', 'bundled-products', 'concrete-product-availabilities', 'concrete-product-image-sets', 'concrete-product-prices', 'product-labels', 'product-measurement-units', 'product-offers', 'product-options', 'product-reviews', 'sales-units')]
    public function testGivenAFullyRelatedConcreteAlternativeWhenGetConcreteAlternativeProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_CONCRETE_PRODUCT_INCLUDED_IDS];
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductAlternative(
            $productConcreteTransfer,
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getSkuOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_ALTERNATIVE_PRODUCTS_WITH_QUERY,
            $productConcreteTransfer->getSkuOrFail(),
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-alternative-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetConcreteAlternativeProductsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_ALTERNATIVE_PRODUCTS, static::UNKNOWN_CONCRETE_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_CONCRETE_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_CONCRETE_PRODUCT,
        );
    }
}
