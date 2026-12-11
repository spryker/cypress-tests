<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\StockProductTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\DecimalObject\Decimal;
use Spryker\Glue\ProductAvailabilitiesRestApi\ProductAvailabilitiesRestApiConfig;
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
 * @group AbstractProductAvailabilitiesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AbstractProductAvailabilitiesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_ABSTRACT_PRODUCT_AVAILABILITIES = '/abstract-products/%s/abstract-product-availabilities';

    protected const string URI_ABSTRACT_PRODUCT_AVAILABILITIES_WITHOUT_SKU = '/abstract-products/abstract-product-availabilities';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string ATTRIBUTE_ABSTRACT_PRODUCT_SKU = 'abstractProductSku';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_AVAILABILITY = 'availability';

    protected const int STOCKED_QUANTITY = 7;

    protected const int NO_QUANTITY = 0;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-availabilities')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAvailableProductWhenGetAbstractProductAvailabilitiesThenItRespondsWithTheStockedQuantity(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangeProductWithPublishedAvailability(Decimal::create(static::STOCKED_QUANTITY));
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_AVAILABILITIES, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(static::URI_ABSTRACT_PRODUCT_AVAILABILITIES, $abstractProductSku));

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];

        $this->assertSame($abstractProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($abstractProductSku, $attributes[static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_QUANTITY => (string)static::STOCKED_QUANTITY,
            static::ATTRIBUTE_AVAILABILITY => true,
        ]);
    }

    /**
     * The second branch of the provider's availability decision: a zero abstract quantity is still
     * available when one of the concretes is flagged never-out-of-stock.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-availabilities')]
    public function testGivenANeverOutOfStockProductWithoutQuantityWhenGetAbstractProductAvailabilitiesThenItRespondsAvailable(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $storeTransfer = $this->tester->getLocator()->store()->facade()->getCurrentStore();

        $this->tester->haveProductInStockForStore($storeTransfer, [
            StockProductTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
            StockProductTransfer::QUANTITY => static::NO_QUANTITY,
            StockProductTransfer::IS_NEVER_OUT_OF_STOCK => true,
        ]);
        $this->tester->haveAvailabilityConcrete($productConcreteTransfer->getSkuOrFail(), $storeTransfer, static::NO_QUANTITY);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_AVAILABILITIES, $productConcreteTransfer->getAbstractSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame((string)static::NO_QUANTITY, $attributes[static::ATTRIBUTE_QUANTITY]);
        $this->assertTrue($attributes[static::ATTRIBUTE_AVAILABILITY]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-availabilities', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetAbstractProductAvailabilitiesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_AVAILABILITIES, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductAvailabilitiesRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_AVAILABILITY_NOT_FOUND,
            ProductAvailabilitiesRestApiConfig::RESPONSE_DETAILS_ABSTRACT_PRODUCT_AVAILABILITY_NOT_FOUND,
        );
    }

    /**
     * The SKU-less route exists only to keep answering the legacy 400, so the one request proves
     * both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-availabilities')]
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-availabilities', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuInThePathWhenGetAbstractProductAvailabilitiesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCT_AVAILABILITIES_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }
}
