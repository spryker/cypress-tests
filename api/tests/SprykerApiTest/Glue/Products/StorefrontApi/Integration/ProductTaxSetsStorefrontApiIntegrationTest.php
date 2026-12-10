<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\TaxRateTransfer;
use Generated\Shared\Transfer\TaxSetTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductTaxSetsRestApi\ProductTaxSetsRestApiConfig;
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
 * @group ProductTaxSetsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductTaxSetsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_TAX_SETS = '/abstract-products/%s/product-tax-sets';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    /**
     * `product-tax-sets` declares no SKU-less fallback route, but the router still matches this
     * template with an empty `{abstractProductSku}` segment, so the double slash is deliberate.
     */
    protected const string URI_PRODUCT_TAX_SETS_WITHOUT_SKU = '/abstract-products//product-tax-sets';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_REST_TAX_RATES = 'restTaxRates';

    protected const string TAX_RATE_NAME = 'name';

    protected const string TAX_RATE_RATE = 'rate';

    protected const string TAX_RATE_COUNTRY = 'country';

    protected const int SINGLE_TAX_SET_COUNT = 1;

    protected const string TAX_RATE_COUNTRY_ISO2_CODE = 'DE';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-tax-sets')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAProductWithATaxSetWhenGetProductTaxSetsThenItRespondsWithTheTaxSet(): void
    {
        // Arrange
        $this->tester->registerStorageEventSubscribers();

        $countryTransfer = $this->tester->getLocator()->country()->facade()
            ->getCountryByIso2Code(static::TAX_RATE_COUNTRY_ISO2_CODE);

        // The helper saves the rate row before it defaults the country, so an unseeded rate
        // persists no country and TaxStorageMapper then publishes none.
        $taxSetTransfer = $this->tester->haveTaxSetWithTaxRates([], [
            [TaxRateTransfer::FK_COUNTRY => $countryTransfer->getIdCountryOrFail()],
        ]);
        $productConcreteTransfer = $this->tester->arrangePublishedProduct([], [
            ProductAbstractTransfer::ID_TAX_SET => $taxSetTransfer->getIdTaxSetOrFail(),
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_TAX_SETS, $productConcreteTransfer->getAbstractSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_TAX_SET_COUNT, $collection);

        $this->assertNotEmpty($collection[0][static::JSON_API_KEY_ID]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $taxSetTransfer->getNameOrFail(),
            static::ATTRIBUTE_REST_TAX_RATES => $this->buildExpectedTaxRates($taxSetTransfer),
        ]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-tax-sets', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnEmptySkuSegmentWhenGetProductTaxSetsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_PRODUCT_TAX_SETS_WITHOUT_SKU);

        // Assert — the abstract product is resolved first, so this is the parent's code (301), not
        // the missing-tax-set code (310) the unknown-SKU test asserts.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductTaxSetsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductTaxSetsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    /**
     * The provider stringifies the rate and hands the whole country structure through, so the
     * expectation is built from the arranged transfers rather than from literals.
     *
     * @return array<array<string, mixed>>
     */
    protected function buildExpectedTaxRates(TaxSetTransfer $taxSetTransfer): array
    {
        $expectedTaxRates = [];

        foreach ($taxSetTransfer->getTaxRates() as $taxRateTransfer) {
            $expectedTaxRates[] = [
                static::TAX_RATE_NAME => $taxRateTransfer->getNameOrFail(),
                static::TAX_RATE_RATE => (string)$taxRateTransfer->getRateOrFail(),
                static::TAX_RATE_COUNTRY => static::TAX_RATE_COUNTRY_ISO2_CODE,
            ];
        }

        return $expectedTaxRates;
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-tax-sets', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAProductWithoutATaxSetWhenGetProductTaxSetsThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->registerStorageEventSubscribers();

        $productConcreteTransfer = $this->tester->arrangePublishedProduct([], [
            ProductAbstractTransfer::ID_TAX_SET => null,
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_TAX_SETS, $productConcreteTransfer->getAbstractSkuOrFail()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductTaxSetsRestApiConfig::RESPONSE_CODE_CANT_FIND_PRODUCT_TAX_SETS,
            ProductTaxSetsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_PRODUCT_TAX_SETS,
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-tax-sets', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetProductTaxSetsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_TAX_SETS, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductTaxSetsRestApiConfig::RESPONSE_CODE_CANT_FIND_PRODUCT_TAX_SETS,
            ProductTaxSetsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_PRODUCT_TAX_SETS,
        );
    }
}
