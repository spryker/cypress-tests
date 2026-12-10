<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductMeasurementUnitsRestApi\ProductMeasurementUnitsRestApiConfig;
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
 * @group ProductMeasurementUnitsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductMeasurementUnitsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_MEASUREMENT_UNITS = '/product-measurement-units';

    protected const string URI_PRODUCT_MEASUREMENT_UNIT = '/product-measurement-units/%s';

    protected const string UNKNOWN_MEASUREMENT_UNIT_CODE = 'NO-SUCH-UNIT';

    protected const string ATTRIBUTE_CODE = 'code';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_DEFAULT_PRECISION = 'defaultPrecision';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-measurement-units/{code}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedMeasurementUnitWhenGetProductMeasurementUnitThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $productMeasurementUnitEntityTransfer = $this->tester->arrangePublishedProductMeasurementUnit();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_MEASUREMENT_UNIT, $productMeasurementUnitEntityTransfer->getCodeOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productMeasurementUnitEntityTransfer->getCodeOrFail(), $attributes[static::ATTRIBUTE_CODE]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $productMeasurementUnitEntityTransfer->getName(),
            static::ATTRIBUTE_DEFAULT_PRECISION => $productMeasurementUnitEntityTransfer->getDefaultPrecisionOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/product-measurement-units/{code}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCodeWhenGetProductMeasurementUnitThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_MEASUREMENT_UNIT, static::UNKNOWN_MEASUREMENT_UNIT_CODE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_CODE_PRODUCT_MEASUREMENT_UNIT_NOT_FOUND,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_DETAIL_PRODUCT_MEASUREMENT_UNIT_NOT_FOUND,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 400 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/product-measurement-units')]
    #[CoversApiOperation('GET', '/product-measurement-units', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoCodeWhenGetProductMeasurementUnitCollectionThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_PRODUCT_MEASUREMENT_UNITS);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_CODE_PRODUCT_MEASUREMENT_UNIT_CODE_IS_NOT_SPECIFIED,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_DETAIL_MEASUREMENT_UNIT_CODE_IS_NOT_SPECIFIED,
        );
    }
}
