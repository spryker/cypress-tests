<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\LocalizedAttributesTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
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
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group AbstractProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AbstractProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const int EXISTING_PRODUCT_REVIEW_ID = 42;

    protected const int REVIEW_RATING = 4;

    protected const int SINGLE_ELEMENT_COUNT = 1;

    protected const string REVIEW_SUMMARY = 'Great camera';

    protected const string URI_ABSTRACT_PRODUCTS = '/abstract-products';

    protected const string URI_ABSTRACT_PRODUCT = '/abstract-products/%s';

    protected const string URI_ABSTRACT_PRODUCT_WITH_INCLUDES = '/abstract-products/%s?include=%s';

    protected const string URI_ABSTRACT_PRODUCT_WITH_QUERY = '/abstract-products/%s?%s';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_DESCRIPTION = 'description';

    protected const string ATTRIBUTE_URL = 'url';

    protected const string ATTRIBUTE_ATTRIBUTE_MAP = 'attributeMap';

    protected const string ATTRIBUTE_MERCHANT_REFERENCE = 'merchantReference';

    protected const string ATTRIBUTE_AVERAGE_RATING = 'averageRating';

    protected const string ATTRIBUTE_REVIEW_COUNT = 'reviewCount';

    protected const string ATTRIBUTE_MAP_KEY_PRODUCT_CONCRETE_IDS = 'product_concrete_ids';

    /**
     * @var array<string>
     */
    protected const array ABSTRACT_RELATIONSHIP_NAMES = [
        'abstract-product-availabilities',
        'abstract-product-image-sets',
        'abstract-product-prices',
        'product-tax-sets',
    ];

    /**
     * @var array<string>
     */
    protected const array CONCRETE_RELATIONSHIP_NAMES = [
        'concrete-products',
        'concrete-product-prices',
        'concrete-product-image-sets',
        'concrete-product-availabilities',
    ];

    protected const string RELATIONSHIP_PRODUCT_LABELS = 'product-labels';

    protected const string RELATIONSHIP_PRODUCT_REVIEWS = 'product-reviews';

    protected const string RELATIONSHIP_PRODUCT_OPTIONS = 'product-options';

    protected const string LOCALE_NAME_GERMAN = 'de_DE';

    protected const string ACCEPT_LANGUAGE_HEADER = 'Accept-Language';

    protected const string ACCEPT_LANGUAGE_GERMAN = 'de-DE';

    protected const string GERMAN_DESCRIPTION = 'Deutsche Produktbeschreibung.';

    protected const string DEFAULT_DESCRIPTION = 'The default localization of the description.';

    protected const string PRODUCT_NAME = 'Abstract product under test';

    protected const int CONCRETE_VARIANT_COUNT = 3;

    protected const int NO_REVIEW_COUNT = 0;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedAbstractProductWhenGetAbstractProductThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();
        $localizedAttributesTransfer = $productConcreteTransfer->getLocalizedAttributes()->offsetGet(0);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($abstractProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($abstractProductSku, $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame($localizedAttributesTransfer->getNameOrFail(), $attributes[static::ATTRIBUTE_NAME]);
        $this->assertSame($localizedAttributesTransfer->getDescription(), $attributes[static::ATTRIBUTE_DESCRIPTION]);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_URL]);
        $productConcreteIds = $attributes[static::ATTRIBUTE_ATTRIBUTE_MAP][static::ATTRIBUTE_MAP_KEY_PRODUCT_CONCRETE_IDS];

        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $productConcreteIds);
        $this->assertSame($productConcreteTransfer->getSkuOrFail(), (string)$productConcreteIds[0]);
        $this->assertNull($attributes[static::ATTRIBUTE_MERCHANT_REFERENCE]);
        $this->assertNull($attributes[static::ATTRIBUTE_AVERAGE_RATING]);
        $this->assertSame(static::NO_REVIEW_COUNT, $attributes[static::ATTRIBUTE_REVIEW_COUNT]);

        $this->assertAbstractProductShapeIsRecorded($response, $productConcreteTransfer);
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenIncludedRelationshipsWhenGetAbstractProductThenItRespondsWithACompoundDocument(): void
    {
        // Arrange
        $taxSetTransfer = $this->tester->haveTaxSetWithTaxRates();
        $productConcreteTransfer = $this->tester->arrangePublishedProduct([], [
            ProductAbstractTransfer::ID_TAX_SET => $taxSetTransfer->getIdTaxSetOrFail(),
        ]);
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        $this->tester->haveProductImageSet([ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $idProductAbstract]);
        $this->tester->havePriceProductAbstract($idProductAbstract);
        $this->tester->haveAvailabilityAbstract($productConcreteTransfer);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_INCLUDES,
            $productConcreteTransfer->getAbstractSkuOrFail(),
            implode(',', static::ABSTRACT_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $relationships = $document[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS];

        foreach (static::ABSTRACT_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertCount(
                static::SINGLE_ELEMENT_COUNT,
                $relationships[$relationshipName][static::JSON_API_KEY_DATA],
                $relationshipName,
            );
        }

        $this->assertSame(
            $this->tester->sortedIds(static::ABSTRACT_RELATIONSHIP_NAMES),
            $this->tester->sortedIds(array_column($document[static::JSON_API_KEY_INCLUDED], static::JSON_API_KEY_TYPE)),
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenAnIncludedProductLabelWhenGetAbstractProductThenItRespondsWithTheLabel(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $productLabelTransfer = $this->tester->haveProductLabel([
            ProductLabelTransfer::IS_ACTIVE => true,
            // The dictionary publisher skips a label that is not assigned to the requesting store.
            ProductLabelTransfer::STORE_RELATION => $this->tester->buildAllStoresRelation()->toArray(),
        ]);
        $this->tester->haveProductLabelToAbstractProductRelation(
            $productLabelTransfer->getIdProductLabelOrFail(),
            $productConcreteTransfer->getFkProductAbstractOrFail(),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_INCLUDES,
            $productConcreteTransfer->getAbstractSkuOrFail(),
            static::RELATIONSHIP_PRODUCT_LABELS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [(string)$productLabelTransfer->getIdProductLabelOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_LABELS),
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenAnIncludedProductReviewWhenGetAbstractProductThenItRespondsWithTheReview(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $this->tester->arrangeSearchWithSingleReview(static::EXISTING_PRODUCT_REVIEW_ID, static::REVIEW_RATING, static::REVIEW_SUMMARY);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_INCLUDES,
            $productConcreteTransfer->getAbstractSkuOrFail(),
            static::RELATIONSHIP_PRODUCT_REVIEWS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [(string)static::EXISTING_PRODUCT_REVIEW_ID],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_REVIEWS),
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenAnIncludedProductOptionWhenGetAbstractProductThenItRespondsWithTheOption(): void
    {
        // Arrange
        $this->tester->arrangeUnrestrictedContentTypeForAnonymousCustomer(CustomerAccessConfig::CONTENT_TYPE_PRICE);

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();

        $productOptionValueTransfer = $this->tester->haveProductOptionValueForAbstractProduct(
            $abstractProductSku,
            $this->tester->getLocator()->store()->facade()->getCurrentStore(),
            [ProductOptionGroupTransfer::FK_TAX_SET => $this->tester->haveTaxSet()->getIdTaxSetOrFail()],
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_INCLUDES,
            $abstractProductSku,
            static::RELATIONSHIP_PRODUCT_OPTIONS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$productOptionValueTransfer->getSkuOrFail()],
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_OPTIONS),
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenIncludedConcreteProductsWhenGetAbstractProductThenItRespondsWithTheirNestedResources(): void
    {
        // Arrange — every variant has to exist before the first publish, or the abstract's storage
        // row is written with the one concrete it had and the listener refuses to rewrite it.
        $this->tester->registerStorageEventSubscribers();

        $productConcreteTransfer = $this->tester->haveFullProduct();
        $concreteProductSkus = [$productConcreteTransfer->getSkuOrFail()];

        while (count($concreteProductSkus) < static::CONCRETE_VARIANT_COUNT) {
            $concreteProductSkus[] = $this->arrangeVariant($productConcreteTransfer)->getSkuOrFail();
        }

        foreach ($concreteProductSkus as $concreteProductSku) {
            $this->tester->havePriceProduct([
                PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
                PriceProductTransfer::SKU_PRODUCT => $concreteProductSku,
            ]);
            $this->tester->haveAvailabilityConcrete($concreteProductSku);
        }

        $this->tester->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
        ]);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_INCLUDES,
            $productConcreteTransfer->getAbstractSkuOrFail(),
            implode(',', static::CONCRETE_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);

        $this->assertCount(
            static::CONCRETE_VARIANT_COUNT,
            $document[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS]['concrete-products'][static::JSON_API_KEY_DATA],
        );
        $this->assertSame($this->tester->sortedIds($concreteProductSkus), $this->tester->includedIdsOfType($response, 'concrete-products'));

        foreach (static::CONCRETE_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertNotEmpty($this->tester->includedIdsOfType($response, $relationshipName), $relationshipName);
        }
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenAFullyRelatedProductWhenGetAbstractProductWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_WITH_QUERY,
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getAbstractSkuOrFail(),
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    /**
     * The `Accept-Language` header the OpenAPI document declares on every operation selects which
     * localization of the product the response carries.
     */
    #[CoversApiOperation('GET', '/abstract-products/{sku}')]
    public function testGivenAGermanAcceptLanguageWhenGetAbstractProductThenItRespondsWithTheGermanDescription(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct([], [
            ProductAbstractTransfer::LOCALIZED_ATTRIBUTES => $this->buildLocalizedAttributesPerStoreLocale(),
        ]);
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();

        // Act
        $germanResponse = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT, $abstractProductSku),
            null,
            [static::ACCEPT_LANGUAGE_HEADER => static::ACCEPT_LANGUAGE_GERMAN],
        );
        $defaultResponse = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($germanResponse, Response::HTTP_OK);
        $this->assertRespondsWithStatus($defaultResponse, Response::HTTP_OK);
        $this->assertSame(
            static::GERMAN_DESCRIPTION,
            $this->decodeJsonApi($germanResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_DESCRIPTION],
        );
        $this->assertSame(
            static::DEFAULT_DESCRIPTION,
            $this->decodeJsonApi($defaultResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_DESCRIPTION],
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{sku}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetAbstractProductThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT, static::UNKNOWN_ABSTRACT_PRODUCT_SKU));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 400 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/abstract-products')]
    #[CoversApiOperation('GET', '/abstract-products', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuWhenGetAbstractProductCollectionThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCTS);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    protected function arrangeVariant(ProductConcreteTransfer $productConcreteTransfer): ProductConcreteTransfer
    {
        return $this->tester->haveProductConcreteWithLocalizedAttributes([
            ProductConcreteTransfer::FK_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
            ProductConcreteTransfer::ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
            ProductConcreteTransfer::IS_ACTIVE => true,
        ]);
    }

    /**
     * One localization per locale the store carries, so a request can ask for either.
     *
     * @return array<array<string, mixed>>
     */
    protected function buildLocalizedAttributesPerStoreLocale(): array
    {
        $localeFacade = $this->tester->getLocator()->locale()->facade();
        $descriptionByLocaleName = [
            static::LOCALE_NAME_GERMAN => static::GERMAN_DESCRIPTION,
            $localeFacade->getCurrentLocale()->getLocaleNameOrFail() => static::DEFAULT_DESCRIPTION,
        ];

        $localizedAttributes = [];
        foreach ($descriptionByLocaleName as $localeName => $description) {
            $localizedAttributes[] = (new LocalizedAttributesTransfer())
                ->setLocale($localeFacade->getLocale($localeName))
                ->setName(static::PRODUCT_NAME)
                ->setDescription($description)
                ->setAttributes([])
                ->toArray();
        }

        return $localizedAttributes;
    }
}
