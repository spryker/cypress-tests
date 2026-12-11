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
 * @group ConcreteProductAvailabilitiesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConcreteProductAvailabilitiesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONCRETE_PRODUCT_AVAILABILITIES = '/concrete-products/%s/concrete-product-availabilities';

    protected const string URI_CONCRETE_PRODUCT_AVAILABILITIES_WITHOUT_SKU = '/concrete-products/concrete-product-availabilities';

    protected const string UNKNOWN_CONCRETE_PRODUCT_SKU = 'no-such-concrete-product';

    protected const string ATTRIBUTE_CONCRETE_PRODUCT_SKU = 'concreteProductSku';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_AVAILABILITY = 'availability';

    protected const string ATTRIBUTE_IS_NEVER_OUT_OF_STOCK = 'isNeverOutOfStock';

    protected const int STOCKED_QUANTITY = 7;

    protected const int NO_QUANTITY = 0;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-availabilities')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAvailableProductWhenGetConcreteProductAvailabilitiesThenItRespondsWithTheStockedQuantity(): void
    {
        // Arrange
        $concreteProductSku = $this->tester->arrangeProductWithPublishedAvailability(
            Decimal::create(static::STOCKED_QUANTITY),
        )->getSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT_AVAILABILITIES, $concreteProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(static::URI_CONCRETE_PRODUCT_AVAILABILITIES, $concreteProductSku));

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];

        $this->assertSame($concreteProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($concreteProductSku, $attributes[static::ATTRIBUTE_CONCRETE_PRODUCT_SKU]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_QUANTITY => (string)static::STOCKED_QUANTITY,
            static::ATTRIBUTE_IS_NEVER_OUT_OF_STOCK => false,
            static::ATTRIBUTE_AVAILABILITY => true,
        ]);
    }

    /**
     * The other half of the provider's availability decision: a zero quantity on a product that is
     * not flagged never-out-of-stock is answered as unavailable rather than as not-found.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-availabilities')]
    public function testGivenAProductWithoutStockWhenGetConcreteProductAvailabilitiesThenItRespondsUnavailable(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();
        $storeTransfer = $this->tester->getLocator()->store()->facade()->getCurrentStore();

        $this->tester->haveProductInStockForStore($storeTransfer, [
            StockProductTransfer::SKU => $concreteProductSku,
            StockProductTransfer::QUANTITY => static::NO_QUANTITY,
            StockProductTransfer::IS_NEVER_OUT_OF_STOCK => false,
        ]);
        $this->tester->haveAvailabilityConcrete($concreteProductSku, $storeTransfer, static::NO_QUANTITY);

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT_AVAILABILITIES, $concreteProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame((string)static::NO_QUANTITY, $attributes[static::ATTRIBUTE_QUANTITY]);
        $this->assertFalse($attributes[static::ATTRIBUTE_IS_NEVER_OUT_OF_STOCK]);
        $this->assertFalse($attributes[static::ATTRIBUTE_AVAILABILITY]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-availabilities', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetConcreteProductAvailabilitiesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_AVAILABILITIES, static::UNKNOWN_CONCRETE_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductAvailabilitiesRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_AVAILABILITY_NOT_FOUND,
            ProductAvailabilitiesRestApiConfig::RESPONSE_DETAILS_CONCRETE_PRODUCT_AVAILABILITY_NOT_FOUND,
        );
    }

    /**
     * The SKU-less route exists only to keep answering the legacy 400, so the one request proves
     * both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/concrete-products/concrete-product-availabilities')]
    #[CoversApiOperation('GET', '/concrete-products/concrete-product-availabilities', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuInThePathWhenGetConcreteProductAvailabilitiesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONCRETE_PRODUCT_AVAILABILITIES_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }
}
