<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductBundleTransfer;
use Generated\Shared\Transfer\ProductForBundleTransfer;
use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductLabelTransfer;
use Generated\Shared\Transfer\ProductOptionGroupTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use Spryker\Shared\CustomerAccess\CustomerAccessConfig;
use SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `concrete-products` resource and every relationship it declares that this suite can arrange.
 * `concrete-products` reaches the included set without being a relationship of itself: the
 * `bundled-products` relationship resolves the member products.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ConcreteProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConcreteProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const int EXISTING_PRODUCT_REVIEW_ID = 42;

    protected const int REVIEW_RATING = 4;

    protected const string REVIEW_SUMMARY = 'Great camera';

    protected const string URI_CONCRETE_PRODUCTS = '/concrete-products';

    protected const string URI_CONCRETE_PRODUCT = '/concrete-products/%s';

    protected const string URI_CONCRETE_PRODUCT_WITH_INCLUDES = '/concrete-products/%s?include=%s';

    protected const string URI_CONCRETE_PRODUCT_WITH_QUERY = '/concrete-products/%s?%s';

    protected const string UNKNOWN_CONCRETE_PRODUCT_SKU = 'no-such-concrete-product';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_PRODUCT_ABSTRACT_SKU = 'productAbstractSku';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_DESCRIPTION = 'description';

    protected const string ATTRIBUTE_AVERAGE_RATING = 'averageRating';

    protected const string ATTRIBUTE_REVIEW_COUNT = 'reviewCount';

    protected const string ATTRIBUTE_ID_SALES_UNIT = 'idProductMeasurementSalesUnit';

    protected const string ATTRIBUTE_MEASUREMENT_UNIT_CODE = 'productMeasurementUnitCode';

    protected const string RELATIONSHIP_CONCRETE_PRODUCT_IMAGE_SETS = 'concrete-product-image-sets';

    protected const string RELATIONSHIP_ABSTRACT_PRODUCTS = 'abstract-products';

    protected const string RELATIONSHIP_CONCRETE_PRODUCT_AVAILABILITIES = 'concrete-product-availabilities';

    protected const string RELATIONSHIP_CONCRETE_PRODUCT_PRICES = 'concrete-product-prices';

    protected const string RELATIONSHIP_SALES_UNITS = 'sales-units';

    protected const string RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS = 'product-measurement-units';

    protected const string RELATIONSHIP_PRODUCT_LABELS = 'product-labels';

    protected const string RELATIONSHIP_PRODUCT_OPTIONS = 'product-options';

    protected const string RELATIONSHIP_PRODUCT_REVIEWS = 'product-reviews';

    protected const string RELATIONSHIP_BUNDLED_PRODUCTS = 'bundled-products';

    protected const int BUNDLED_PRODUCT_QUANTITY = 2;

    protected const int NO_REVIEW_COUNT = 0;

    protected const string DISCONTINUED_NOTE = 'Replaced by the next model.';

    protected ProductsApiIntegrationTester $tester;

    /**
     * The resource object's own `links.self` is demanded centrally by the envelope check. The
     * document-level one is not asserted here because this operation answers without it — the same
     * deviation the write operations show, and it is not this suite's to fix.
     */
    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedConcreteProductWhenGetConcreteProductThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedDiscontinuedConfigurableProduct();
        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();
        $localizedAttributesTransfer = $productConcreteTransfer->getLocalizedAttributes()->offsetGet(0);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT, $concreteProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($concreteProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($concreteProductSku, $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame($productConcreteTransfer->getAbstractSkuOrFail(), $attributes[static::ATTRIBUTE_PRODUCT_ABSTRACT_SKU]);
        $this->assertSame($localizedAttributesTransfer->getNameOrFail(), $attributes[static::ATTRIBUTE_NAME]);
        $this->assertSame($localizedAttributesTransfer->getDescription(), $attributes[static::ATTRIBUTE_DESCRIPTION]);
        $this->assertNull($attributes[static::ATTRIBUTE_AVERAGE_RATING]);
        $this->assertSame(static::NO_REVIEW_COUNT, $attributes[static::ATTRIBUTE_REVIEW_COUNT]);

        $this->assertConcreteProductShapeIsRecorded($response, $productConcreteTransfer);
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenADiscontinuedConcreteProductWithANoteWhenGetConcreteProductThenItRespondsWithTheNote(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedDiscontinuedProduct(static::DISCONTINUED_NOTE);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT, $productConcreteTransfer->getSkuOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            static::PRODUCT_SHAPE_ATTRIBUTE_IS_DISCONTINUED => true,
            static::PRODUCT_SHAPE_ATTRIBUTE_DISCONTINUED_NOTE => static::DISCONTINUED_NOTE,
        ]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenAnIncludedImageSetWhenGetConcreteProductThenItRespondsWithTheImageSet(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
        ]);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->requestConcreteProductWithIncludes(
            $productConcreteTransfer->getSkuOrFail(),
            [static::RELATIONSHIP_CONCRETE_PRODUCT_IMAGE_SETS],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$productConcreteTransfer->getSkuOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_CONCRETE_PRODUCT_IMAGE_SETS),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenAnIncludedAbstractProductWhenGetConcreteProductThenItRespondsWithTheAbstractProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        // Act
        $response = $this->requestConcreteProductWithIncludes(
            $productConcreteTransfer->getSkuOrFail(),
            [static::RELATIONSHIP_ABSTRACT_PRODUCTS],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$productConcreteTransfer->getAbstractSkuOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_ABSTRACT_PRODUCTS),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenIncludedAvailabilityAndPricesWhenGetConcreteProductThenItRespondsWithBoth(): void
    {
        // Arrange
        $this->tester->arrangeUnrestrictedContentTypeForAnonymousCustomer(CustomerAccessConfig::CONTENT_TYPE_PRICE);

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();

        $this->tester->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT => $concreteProductSku,
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);
        $this->tester->haveAvailabilityAbstract($productConcreteTransfer);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->requestConcreteProductWithIncludes($concreteProductSku, [
            static::RELATIONSHIP_CONCRETE_PRODUCT_AVAILABILITIES,
            static::RELATIONSHIP_CONCRETE_PRODUCT_PRICES,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$concreteProductSku],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_CONCRETE_PRODUCT_AVAILABILITIES),
        );
        $this->assertSame(
            [$concreteProductSku],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_CONCRETE_PRODUCT_PRICES),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenIncludedSalesAndMeasurementUnitsWhenGetConcreteProductThenItRespondsWithBoth(): void
    {
        // Arrange
        $productMeasurementUnitEntityTransfer = $this->tester->arrangePublishedProductMeasurementUnit();
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $salesUnitEntityTransfer = $this->tester->arrangePublishedSalesUnit(
            $productConcreteTransfer,
            $productMeasurementUnitEntityTransfer,
        );

        // Act
        $response = $this->requestConcreteProductWithIncludes($productConcreteTransfer->getSkuOrFail(), [
            static::RELATIONSHIP_SALES_UNITS,
            static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [(string)$salesUnitEntityTransfer->getIdProductMeasurementSalesUnitOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_SALES_UNITS),
        );
        $this->assertSame(
            [$productMeasurementUnitEntityTransfer->getCodeOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS),
        );
    }

    /**
     * Both relationships reach through to the abstract product behind the concrete one: the label is
     * assigned to the abstract product and the option group hangs off it.
     */
    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenAnIncludedProductLabelAndOptionWhenGetConcreteProductThenItRespondsWithBoth(): void
    {
        // Arrange
        $this->tester->arrangeUnrestrictedContentTypeForAnonymousCustomer(CustomerAccessConfig::CONTENT_TYPE_PRICE);

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();

        $productLabelTransfer = $this->tester->haveProductLabel([
            ProductLabelTransfer::IS_ACTIVE => true,
            ProductLabelTransfer::STORE_RELATION => $this->tester->buildAllStoresRelation()->toArray(),
        ]);
        $this->tester->haveProductLabelToAbstractProductRelation(
            $productLabelTransfer->getIdProductLabelOrFail(),
            $productConcreteTransfer->getFkProductAbstractOrFail(),
        );

        $productOptionValueTransfer = $this->tester->haveProductOptionValueForAbstractProduct(
            $abstractProductSku,
            $this->tester->getLocator()->store()->facade()->getCurrentStore(),
            [ProductOptionGroupTransfer::FK_TAX_SET => $this->tester->haveTaxSet()->getIdTaxSetOrFail()],
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->requestConcreteProductWithIncludes($productConcreteTransfer->getSkuOrFail(), [
            static::RELATIONSHIP_PRODUCT_LABELS,
            static::RELATIONSHIP_PRODUCT_OPTIONS,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [(string)$productLabelTransfer->getIdProductLabelOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_LABELS),
        );
        $this->assertSame(
            [$productOptionValueTransfer->getSkuOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_OPTIONS),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenAnIncludedProductReviewWhenGetConcreteProductThenItRespondsWithTheReview(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $this->tester->arrangeSearchWithSingleReview(static::EXISTING_PRODUCT_REVIEW_ID, static::REVIEW_RATING, static::REVIEW_SUMMARY);

        // Act
        $response = $this->requestConcreteProductWithIncludes(
            $productConcreteTransfer->getSkuOrFail(),
            [static::RELATIONSHIP_PRODUCT_REVIEWS],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [(string)static::EXISTING_PRODUCT_REVIEW_ID],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_REVIEWS),
        );
    }

    /**
     * Asking for the bundle members and the abstract product together, because the bundled-products
     * relationship resolves the member concrete products itself: the ids in each relationship block
     * are what distinguishes a resolved relationship from one that merely fired.
     */
    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    public function testGivenABundleWhenGetConcreteProductThenItRespondsWithItsBundledProductsAndAbstractProduct(): void
    {
        // Arrange
        $bundledProductConcreteTransfer = $this->tester->arrangePublishedProduct();
        $bundleProductConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->haveProductBundle($bundleProductConcreteTransfer, [
            ProductBundleTransfer::BUNDLED_PRODUCTS => [
                [
                    ProductForBundleTransfer::ID_PRODUCT_CONCRETE => $bundledProductConcreteTransfer->getIdProductConcreteOrFail(),
                    ProductForBundleTransfer::QUANTITY => static::BUNDLED_PRODUCT_QUANTITY,
                ],
            ],
        ]);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->requestConcreteProductWithIncludes($bundleProductConcreteTransfer->getSkuOrFail(), [
            static::RELATIONSHIP_BUNDLED_PRODUCTS,
            static::RELATIONSHIP_ABSTRACT_PRODUCTS,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $relationships = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS];

        $this->assertSame(
            [$bundledProductConcreteTransfer->getSkuOrFail()],
            $this->tester->relationshipIds($relationships, static::RELATIONSHIP_BUNDLED_PRODUCTS),
        );
        $this->assertSame(
            [$bundleProductConcreteTransfer->getAbstractSkuOrFail()],
            $this->tester->relationshipIds($relationships, static::RELATIONSHIP_ABSTRACT_PRODUCTS),
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}')]
    #[CoversApiIncludes('abstract-products', 'bundled-products', 'concrete-product-availabilities', 'concrete-product-image-sets', 'concrete-product-prices', 'product-labels', 'product-measurement-units', 'product-offers', 'product-options', 'product-reviews', 'sales-units')]
    public function testGivenAFullyRelatedProductWhenGetConcreteProductWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_CONCRETE_PRODUCT_INCLUDED_IDS];

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_PRODUCT_WITH_QUERY,
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getSkuOrFail(),
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetConcreteProductThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT, static::UNKNOWN_CONCRETE_PRODUCT_SKU));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_CONCRETE_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_CONCRETE_PRODUCT,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 400 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/concrete-products')]
    #[CoversApiOperation('GET', '/concrete-products', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuWhenGetConcreteProductCollectionThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONCRETE_PRODUCTS);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * @param array<string> $relationshipNames
     */
    protected function requestConcreteProductWithIncludes(string $concreteProductSku, array $relationshipNames): Response
    {
        return $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_PRODUCT_WITH_INCLUDES,
            $concreteProductSku,
            implode(',', $relationshipNames),
        ));
    }
}
