<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\SpyProductMeasurementSalesUnitEntityTransfer;
use Generated\Shared\Transfer\SpyProductMeasurementUnitEntityTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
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
 * @group SalesUnitsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class SalesUnitsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONCRETE_PRODUCT_SALES_UNITS = '/concrete-products/%s/sales-units';

    protected const string URI_CONCRETE_PRODUCT_SALES_UNITS_WITH_INCLUDES = '/concrete-products/%s/sales-units?include=%s';

    protected const string URI_SALES_UNITS_WITHOUT_SKU = '/concrete-products//sales-units';

    protected const string UNKNOWN_CONCRETE_PRODUCT_SKU = 'no-such-concrete-product';

    protected const string RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS = 'product-measurement-units';

    protected const string ATTRIBUTE_ID_SALES_UNIT = 'idProductMeasurementSalesUnit';

    protected const string ATTRIBUTE_CONVERSION = 'conversion';

    protected const string ATTRIBUTE_PRECISION = 'precision';

    protected const string ATTRIBUTE_IS_DISPLAYED = 'isDisplayed';

    protected const string ATTRIBUTE_IS_DEFAULT = 'isDefault';

    protected const string ATTRIBUTE_MEASUREMENT_UNIT_CODE = 'productMeasurementUnitCode';

    /**
     * The gram, beside the kilogram the fixture trait writes by default. Both are UN/CEFACT
     * symbols, which the trait's own docblock explains is what the router needs.
     */
    protected const string SECOND_MEASUREMENT_UNIT_CODE = 'GRM';

    protected const int FIRST_SALES_UNIT_CONVERSION = 1;

    protected const int FIRST_SALES_UNIT_PRECISION = 1000;

    protected const int SECOND_SALES_UNIT_CONVERSION = 5;

    protected const int SECOND_SALES_UNIT_PRECISION = 100;

    protected const int TWO_SALES_UNITS = 2;

    protected ProductsApiIntegrationTester $tester;

    /**
     * Every property `sales-units.resource.yml` declares readable, asserted by value over a product
     * sold in two units, so a collapsed collection and a transposed one both fail.
     *
     * `isDefault` is not fixture-controllable: the publish leg marks the sales unit whose base unit
     * came first, whatever the written column says.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/sales-units')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConcreteProductWithTwoSalesUnitsWhenGetSalesUnitsThenItRespondsWithBothAndTheirAttributes(): void
    {
        // Arrange
        [
            $firstMeasurementUnitEntityTransfer,
            $secondMeasurementUnitEntityTransfer,
            $firstSalesUnitEntityTransfer,
            $secondSalesUnitEntityTransfer,
            $productConcreteTransfer,
        ] = $this->arrangeProductSoldInTwoMeasurementUnits();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_SALES_UNITS, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $firstSalesUnitId = (string)$firstSalesUnitEntityTransfer->getIdProductMeasurementSalesUnitOrFail();
        $secondSalesUnitId = (string)$secondSalesUnitEntityTransfer->getIdProductMeasurementSalesUnitOrFail();

        $this->assertSame(
            [
                $firstSalesUnitId => [
                    static::ATTRIBUTE_CONVERSION => static::FIRST_SALES_UNIT_CONVERSION,
                    static::ATTRIBUTE_ID_SALES_UNIT => $firstSalesUnitId,
                    static::ATTRIBUTE_IS_DEFAULT => true,
                    static::ATTRIBUTE_IS_DISPLAYED => true,
                    static::ATTRIBUTE_PRECISION => static::FIRST_SALES_UNIT_PRECISION,
                    static::ATTRIBUTE_MEASUREMENT_UNIT_CODE => $firstMeasurementUnitEntityTransfer->getCodeOrFail(),
                ],
                $secondSalesUnitId => [
                    static::ATTRIBUTE_CONVERSION => static::SECOND_SALES_UNIT_CONVERSION,
                    static::ATTRIBUTE_ID_SALES_UNIT => $secondSalesUnitId,
                    static::ATTRIBUTE_IS_DEFAULT => false,
                    static::ATTRIBUTE_IS_DISPLAYED => true,
                    static::ATTRIBUTE_PRECISION => static::SECOND_SALES_UNIT_PRECISION,
                    static::ATTRIBUTE_MEASUREMENT_UNIT_CODE => $secondMeasurementUnitEntityTransfer->getCodeOrFail(),
                ],
            ],
            $this->readSalesUnitAttributesById($response),
        );

        $memberPath = sprintf('[%d].', $this->memberIndexOfSalesUnit($response, $firstSalesUnitId));
        $this->assertResponseAttributes($response, [
            $memberPath . static::ATTRIBUTE_CONVERSION => static::FIRST_SALES_UNIT_CONVERSION,
            $memberPath . static::ATTRIBUTE_IS_DEFAULT => true,
            $memberPath . static::ATTRIBUTE_IS_DISPLAYED => true,
            $memberPath . static::ATTRIBUTE_PRECISION => static::FIRST_SALES_UNIT_PRECISION,
            $memberPath . static::ATTRIBUTE_MEASUREMENT_UNIT_CODE => $firstMeasurementUnitEntityTransfer->getCodeOrFail(),
        ]);
    }

    /**
     * The collection is ordered by whatever the storage returns, so the member the assertion reads is
     * the one whose resource id is the sales unit the test arranged.
     */
    protected function memberIndexOfSalesUnit(Response $response, string $salesUnitId): int
    {
        $resourceIds = array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID);
        $memberIndex = array_search($salesUnitId, $resourceIds, true);

        $this->assertIsInt($memberIndex, sprintf('sales unit %s is not in the collection', $salesUnitId));

        return $memberIndex;
    }

    /**
     * The only relationship the resource declares includable, asserted per element rather than over
     * the `included` bag alone, so a compound document that resolves both units onto one sales unit
     * fails.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/sales-units')]
    #[CoversApiIncludes('product-measurement-units')]
    public function testGivenAnIncludedProductMeasurementUnitWhenGetSalesUnitsThenItRespondsWithTheMeasurementUnit(): void
    {
        // Arrange
        [
            $firstMeasurementUnitEntityTransfer,
            $secondMeasurementUnitEntityTransfer,
            ,
            ,
            $productConcreteTransfer,
        ] = $this->arrangeProductSoldInTwoMeasurementUnits();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_PRODUCT_SALES_UNITS_WITH_INCLUDES,
            $productConcreteTransfer->getSkuOrFail(),
            static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::TWO_SALES_UNITS, $collection);
        $this->assertSame(
            [$firstMeasurementUnitEntityTransfer->getCodeOrFail()],
            $this->tester->relationshipIds(
                $collection[0][static::JSON_API_KEY_RELATIONSHIPS],
                static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS,
            ),
        );
        $this->assertSame(
            [$secondMeasurementUnitEntityTransfer->getCodeOrFail()],
            $this->tester->relationshipIds(
                $collection[1][static::JSON_API_KEY_RELATIONSHIPS],
                static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS,
            ),
        );
        $this->assertSame(
            $this->tester->sortedIds([
                $firstMeasurementUnitEntityTransfer->getCodeOrFail(),
                $secondMeasurementUnitEntityTransfer->getCodeOrFail(),
            ]),
            $this->tester->includedIdsOfType($response, static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS),
        );
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_PRODUCT_MEASUREMENT_UNITS, [
            $firstMeasurementUnitEntityTransfer->getCodeOrFail(),
            $secondMeasurementUnitEntityTransfer->getCodeOrFail(),
        ]);
        $this->assertIncludedResourcesCarryASelfLink($response);
    }

    /**
     * A sku that resolves but carries no sales units is the collection's second success branch, and
     * the one that tells a caller "sold in no named unit" apart from "no such product".
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/sales-units')]
    public function testGivenAConcreteProductWithoutSalesUnitsWhenGetSalesUnitsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        // Act
        $uri = sprintf(static::URI_CONCRETE_PRODUCT_SALES_UNITS, $productConcreteTransfer->getSkuOrFail());
        $response = $this->tester->handleApiRequest('GET', $uri);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
        $this->assertJsonApiDocumentSelfLink($response, $uri);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/sales-units', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownConcreteProductSkuWhenGetSalesUnitsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_SALES_UNITS, static::UNKNOWN_CONCRETE_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_CODE_CANT_FIND_CONCRETE_PRODUCT,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_CONCRETE_PRODUCT,
        );
    }

    /**
     * The router matches the collection template with an empty sku segment, so the provider's
     * missing-sku branch is reachable rather than dead code.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/sales-units', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptySkuSegmentWhenGetSalesUnitsThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SALES_UNITS_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductMeasurementUnitsRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * @return array{
     *     \Generated\Shared\Transfer\SpyProductMeasurementUnitEntityTransfer,
     *     \Generated\Shared\Transfer\SpyProductMeasurementUnitEntityTransfer,
     *     \Generated\Shared\Transfer\SpyProductMeasurementSalesUnitEntityTransfer,
     *     \Generated\Shared\Transfer\SpyProductMeasurementSalesUnitEntityTransfer,
     *     \Generated\Shared\Transfer\ProductConcreteTransfer
     * }
     */
    protected function arrangeProductSoldInTwoMeasurementUnits(): array
    {
        $firstMeasurementUnitEntityTransfer = $this->tester->arrangePublishedProductMeasurementUnit();
        $secondMeasurementUnitEntityTransfer = $this->tester->arrangePublishedProductMeasurementUnit([
            SpyProductMeasurementUnitEntityTransfer::CODE => static::SECOND_MEASUREMENT_UNIT_CODE,
        ]);

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $firstSalesUnitEntityTransfer = $this->tester->arrangePublishedSalesUnit(
            $productConcreteTransfer,
            $firstMeasurementUnitEntityTransfer,
            [
                SpyProductMeasurementSalesUnitEntityTransfer::CONVERSION => static::FIRST_SALES_UNIT_CONVERSION,
                SpyProductMeasurementSalesUnitEntityTransfer::PRECISION => static::FIRST_SALES_UNIT_PRECISION,
            ],
        );
        $secondSalesUnitEntityTransfer = $this->tester->arrangePublishedSalesUnit(
            $productConcreteTransfer,
            $secondMeasurementUnitEntityTransfer,
            [
                SpyProductMeasurementSalesUnitEntityTransfer::CONVERSION => static::SECOND_SALES_UNIT_CONVERSION,
                SpyProductMeasurementSalesUnitEntityTransfer::PRECISION => static::SECOND_SALES_UNIT_PRECISION,
            ],
        );

        return [
            $firstMeasurementUnitEntityTransfer,
            $secondMeasurementUnitEntityTransfer,
            $firstSalesUnitEntityTransfer,
            $secondSalesUnitEntityTransfer,
            $productConcreteTransfer,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function readSalesUnitAttributesById(Response $response): array
    {
        $attributesById = [];

        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $resourceObject) {
            $attributes = $resourceObject[static::JSON_API_KEY_ATTRIBUTES];
            ksort($attributes);

            $attributesById[(string)$resourceObject[static::JSON_API_KEY_ID]] = $attributes;
        }

        return $attributesById;
    }

    /**
     * The central envelope check reaches the resource objects in `data` only, so the `self` link of
     * an included resource has to be demanded here. The link's host follows whichever request
     * warmed the router, so only its presence is asserted.
     */
    protected function assertIncludedResourcesCarryASelfLink(Response $response): void
    {
        $included = $this->decodeJsonApi($response)[static::JSON_API_KEY_INCLUDED];

        $this->assertNotSame([], $included, (string)$response->getContent());

        foreach ($included as $resourceObject) {
            $this->assertNotSame(
                '',
                $resourceObject[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF] ?? '',
                (string)$response->getContent(),
            );
        }
    }
}
