<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductBundleTransfer;
use Generated\Shared\Transfer\ProductForBundleTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductBundlesRestApi\ProductBundlesRestApiConfig;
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
 * @group BundledProductsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class BundledProductsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONCRETE_PRODUCT_BUNDLED_PRODUCTS = '/concrete-products/%s/bundled-products';

    protected const string URI_BUNDLED_PRODUCTS_WITHOUT_SKU = '/concrete-products/bundled-products';

    protected const string URI_CONCRETE_PRODUCT_BUNDLED_PRODUCTS_WITH_INCLUDE = '/concrete-products/%s/bundled-products?include=%s';

    protected const string RELATIONSHIP_CONCRETE_PRODUCTS = 'concrete-products';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const int BUNDLED_PRODUCT_QUANTITY = 2;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/bundled-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenABundleWithOneBundledProductWhenGetBundledProductsThenItRespondsWithThatProduct(): void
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
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(
                static::URI_CONCRETE_PRODUCT_BUNDLED_PRODUCTS,
                $bundleProductConcreteTransfer->getSkuOrFail(),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(1, $collection);

        $attributes = $collection[0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($bundledProductConcreteTransfer->getSkuOrFail(), $attributes[static::ATTRIBUTE_SKU]);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_QUANTITY => static::BUNDLED_PRODUCT_QUANTITY]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/bundled-products')]
    #[CoversApiIncludes('concrete-products')]
    public function testGivenABundleWithOneBundledProductWhenGetBundledProductsWithTheConcreteProductsIncludeThenTheBundledConcreteProductIsIncluded(): void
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
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_PRODUCT_BUNDLED_PRODUCTS_WITH_INCLUDE,
            $bundleProductConcreteTransfer->getSkuOrFail(),
            static::RELATIONSHIP_CONCRETE_PRODUCTS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CONCRETE_PRODUCTS, [$bundledProductConcreteTransfer->getSkuOrFail()]);
    }

    /**
     * The sku-less route has no success response at all — it exists only to keep answering the
     * legacy 400 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/concrete-products/bundled-products')]
    #[CoversApiOperation('GET', '/concrete-products/bundled-products', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoConcreteProductSkuWhenGetBundledProductsThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_BUNDLED_PRODUCTS_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductBundlesRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductBundlesRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }
}
