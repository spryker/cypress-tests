<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductImageSetTransfer;
use Generated\Shared\Transfer\ProductImageTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductImageSetsRestApi\ProductImageSetsRestApiConfig;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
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
 * @group AbstractProductImageSetsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AbstractProductImageSetsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_ABSTRACT_PRODUCT_IMAGE_SETS = '/abstract-products/%s/abstract-product-image-sets';

    protected const string URI_ABSTRACT_PRODUCT_IMAGE_SETS_WITHOUT_SKU = '/abstract-products/abstract-product-image-sets';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string ATTRIBUTE_ABSTRACT_PRODUCT_SKU = 'abstractProductSku';

    protected const string ATTRIBUTE_IMAGE_SETS = 'imageSets';

    protected const string ATTRIBUTE_IMAGES = 'images';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_EXTERNAL_URL_LARGE = 'externalUrlLarge';

    protected const string ATTRIBUTE_EXTERNAL_URL_SMALL = 'externalUrlSmall';

    protected const string IMAGE_SET_NAME = 'gallery';

    protected const string IMAGE_URL_LARGE = 'https://images.example.com/large.jpg';

    protected const string IMAGE_URL_SMALL = 'https://images.example.com/small.jpg';

    protected const int SINGLE_ELEMENT_COUNT = 1;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-image-sets')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnImageSetOnTheProductWhenGetAbstractProductImageSetsThenItRespondsWithTheImageSet(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();

        $this->tester->haveProductImageSet([
            ProductImageSetTransfer::ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
            ProductImageSetTransfer::NAME => static::IMAGE_SET_NAME,
        ], [
            ProductImageTransfer::EXTERNAL_URL_LARGE => static::IMAGE_URL_LARGE,
            ProductImageTransfer::EXTERNAL_URL_SMALL => static::IMAGE_URL_SMALL,
        ]);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_IMAGE_SETS, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(static::URI_ABSTRACT_PRODUCT_IMAGE_SETS, $abstractProductSku));

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];

        $this->assertSame($abstractProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($abstractProductSku, $attributes[static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU]);
        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $attributes[static::ATTRIBUTE_IMAGE_SETS]);

        $imageSet = $attributes[static::ATTRIBUTE_IMAGE_SETS][0];

        $this->assertSame(static::IMAGE_SET_NAME, $imageSet[static::ATTRIBUTE_NAME]);
        $this->assertCount(static::SINGLE_ELEMENT_COUNT, $imageSet[static::ATTRIBUTE_IMAGES]);
        $this->assertSame(static::IMAGE_URL_LARGE, $imageSet[static::ATTRIBUTE_IMAGES][0][static::ATTRIBUTE_EXTERNAL_URL_LARGE]);
        $this->assertSame(static::IMAGE_URL_SMALL, $imageSet[static::ATTRIBUTE_IMAGES][0][static::ATTRIBUTE_EXTERNAL_URL_SMALL]);
        // The set carries the image ids and alt texts as well, which the assertions above walk.
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_IMAGE_SETS]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-image-sets', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetAbstractProductImageSetsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_IMAGE_SETS, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductImageSetsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_IMAGE_SETS_NOT_FOUND,
            ProductImageSetsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_IMAGE_SETS_NOT_FOUND,
        );
    }

    /**
     * The SKU-less route exists only to keep answering the legacy 404, so the one request proves
     * both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-image-sets')]
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-image-sets', status: Response::HTTP_NOT_FOUND)]
    public function testGivenNoSkuInThePathWhenGetAbstractProductImageSetsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCT_IMAGE_SETS_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }
}
