<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\PriceTypeTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductPricesRestApi\ProductPricesRestApiConfig;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use Spryker\Shared\PriceProductVolume\PriceProductVolumeConfig;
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
 * @group ConcreteProductPricesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConcreteProductPricesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONCRETE_PRODUCT_PRICES = '/concrete-products/%s/concrete-product-prices';

    protected const string URI_CONCRETE_PRODUCT_PRICES_WITHOUT_SKU = '/concrete-products/concrete-product-prices';

    protected const string URI_CONCRETE_PRODUCT_PRICES_BARE = '/concrete-product-prices';

    protected const string URI_CONCRETE_PRODUCT_PRICES_IN_CURRENCY = '/concrete-products/%s/concrete-product-prices?currency=%s';

    protected const string UNKNOWN_CONCRETE_PRODUCT_SKU = 'no-such-concrete-product';

    protected const string ATTRIBUTE_CONCRETE_PRODUCT_SKU = 'concreteProductSku';

    protected const string ATTRIBUTE_PRICE = 'price';

    protected const string ATTRIBUTE_PRICES = 'prices';

    protected const string ATTRIBUTE_PRICE_TYPE_NAME = 'priceTypeName';

    protected const string ATTRIBUTE_GROSS_AMOUNT = 'grossAmount';

    protected const string ATTRIBUTE_NET_AMOUNT = 'netAmount';

    protected const string ATTRIBUTE_CURRENCY = 'currency';

    protected const string ATTRIBUTE_VOLUME_PRICES = 'volumePrices';

    protected const string ATTRIBUTE_CODE = 'code';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_SYMBOL = 'symbol';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string PRICE_TYPE_DEFAULT = 'DEFAULT';

    protected const string PRICE_TYPE_ORIGINAL = 'ORIGINAL';

    protected const string CURRENCY_CODE_SWISS_FRANC = 'CHF';

    protected const int DEFAULT_GROSS_AMOUNT = 1900;

    protected const int ORIGINAL_GROSS_AMOUNT = 2400;

    protected const int SWISS_FRANC_GROSS_AMOUNT = 2100;

    protected const int SINGLE_PRICE_COUNT = 1;

    protected const int TWO_PRICE_COUNT = 2;

    protected const int VOLUME_PRICE_TIER_COUNT = 3;

    /**
     * The volume tiers the fixture writes into the price data, keyed by the quantity that unlocks
     * them. Both maps carry the same quantities.
     *
     * @var array<int, int>
     */
    protected const array VOLUME_PRICE_GROSS_AMOUNT_BY_QUANTITY = [
        5 => 1700,
        10 => 1600,
        20 => 1500,
    ];

    /**
     * @var array<int, int>
     */
    protected const array VOLUME_PRICE_NET_AMOUNT_BY_QUANTITY = [
        5 => 1500,
        10 => 1400,
        20 => 1300,
    ];

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-prices')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPricedProductWhenGetConcreteProductPricesThenItRespondsWithThePriceCollection(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $concreteProductSku = $productConcreteTransfer->getSkuOrFail();

        $this->arrangePrice($productConcreteTransfer, $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT));

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_CONCRETE_PRODUCT_PRICES, $concreteProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(static::URI_CONCRETE_PRODUCT_PRICES, $concreteProductSku));

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];

        $this->assertSame($concreteProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($concreteProductSku, $attributes[static::ATTRIBUTE_CONCRETE_PRODUCT_SKU]);
        $this->assertSame(static::DEFAULT_GROSS_AMOUNT, $attributes[static::ATTRIBUTE_PRICE]);
        $this->assertCount(static::SINGLE_PRICE_COUNT, $attributes[static::ATTRIBUTE_PRICES]);

        $price = $attributes[static::ATTRIBUTE_PRICES][0];

        $this->assertSame(static::PRICE_TYPE_DEFAULT, $price[static::ATTRIBUTE_PRICE_TYPE_NAME]);
        $this->assertSame(static::DEFAULT_GROSS_AMOUNT, $price[static::ATTRIBUTE_GROSS_AMOUNT]);
        $this->assertNull($price[static::ATTRIBUTE_NET_AMOUNT]);
        $this->assertSame($this->getCurrentCurrencyIsoCode(), $price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_CODE]);
        $this->assertNotEmpty($price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_NAME]);
        $this->assertNotEmpty($price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_SYMBOL]);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_PRICE => static::DEFAULT_GROSS_AMOUNT]);
        // Each element carries its price type, both amounts and the whole currency, which the
        // assertions above walk.
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_PRICES]);
    }

    /**
     * The prices array carries one element per price type, so a second type is a response shape of
     * its own rather than another data set for the first.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-prices')]
    public function testGivenAnOriginalPriceBesideTheDefaultWhenGetConcreteProductPricesThenItRespondsWithBoth(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->arrangePrice($productConcreteTransfer, $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT));
        $this->arrangePrice($productConcreteTransfer, $this->buildGrossPriceOverride(
            static::ORIGINAL_GROSS_AMOUNT,
            priceProductOverride: [
                PriceProductTransfer::PRICE_TYPE => $this->tester->havePriceType([PriceTypeTransfer::NAME => static::PRICE_TYPE_ORIGINAL]),
            ],
        ));

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_PRICES, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $prices = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES];

        $this->assertCount(static::TWO_PRICE_COUNT, $prices);
        $this->assertSame(
            [static::PRICE_TYPE_DEFAULT => static::DEFAULT_GROSS_AMOUNT, static::PRICE_TYPE_ORIGINAL => static::ORIGINAL_GROSS_AMOUNT],
            array_column($prices, static::ATTRIBUTE_GROSS_AMOUNT, static::ATTRIBUTE_PRICE_TYPE_NAME),
        );
    }

    /**
     * Volume tiers reach the response through a mapper plugin reading them out of the price data, so
     * nothing in the resource schema promises them and only a request can prove every tier arrives.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-prices')]
    public function testGivenVolumePricesOnTheProductWhenGetConcreteProductPricesThenItRespondsWithEachTier(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->arrangePrice($productConcreteTransfer, $this->buildGrossPriceOverride(
            static::DEFAULT_GROSS_AMOUNT,
            priceData: $this->buildVolumePriceData(),
        ));

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_PRICES, $productConcreteTransfer->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $price = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES][0];
        $volumePrices = $price[static::ATTRIBUTE_VOLUME_PRICES];

        $this->assertCount(static::VOLUME_PRICE_TIER_COUNT, $volumePrices);
        $this->assertSame(
            static::VOLUME_PRICE_GROSS_AMOUNT_BY_QUANTITY,
            array_column($volumePrices, static::ATTRIBUTE_GROSS_AMOUNT, static::ATTRIBUTE_QUANTITY),
        );
        $this->assertSame(
            static::VOLUME_PRICE_NET_AMOUNT_BY_QUANTITY,
            array_column($volumePrices, static::ATTRIBUTE_NET_AMOUNT, static::ATTRIBUTE_QUANTITY),
        );
    }

    /**
     * The provider resolves the price in the currency the request names, falling back to the store's
     * current one when the parameter is absent or names a currency the store does not carry. The
     * resource file declares no `openapiContext.parameters`, so nothing but a request proves it.
     */
    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-prices')]
    public function testGivenASecondCurrencyPriceWhenGetConcreteProductPricesWithThatCurrencyThenItRespondsInIt(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $priceProductTransfer = $this->arrangePrice(
            $productConcreteTransfer,
            $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT),
        );

        $this->arrangePriceInCurrency(
            $productConcreteTransfer,
            $priceProductTransfer,
            static::SWISS_FRANC_GROSS_AMOUNT,
            static::CURRENCY_CODE_SWISS_FRANC,
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONCRETE_PRODUCT_PRICES_IN_CURRENCY,
            $productConcreteTransfer->getSkuOrFail(),
            static::CURRENCY_CODE_SWISS_FRANC,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $price = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES][0];

        $this->assertSame(static::CURRENCY_CODE_SWISS_FRANC, $price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_CODE]);
        $this->assertSame(static::SWISS_FRANC_GROSS_AMOUNT, $price[static::ATTRIBUTE_GROSS_AMOUNT]);
    }

    #[CoversApiOperation('GET', '/concrete-products/{concreteProductSku}/concrete-product-prices', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetConcreteProductPricesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_PRICES, static::UNKNOWN_CONCRETE_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductPricesRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_PRICES_NOT_FOUND,
            ProductPricesRestApiConfig::RESPONSE_DETAILS_CONCRETE_PRODUCT_PRICES_NOT_FOUND,
        );
    }

    /**
     * The SKU-less route exists only to keep answering the legacy 400, so the one request proves
     * both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/concrete-products/concrete-product-prices')]
    #[CoversApiOperation('GET', '/concrete-products/concrete-product-prices', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuInThePathWhenGetConcreteProductPricesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONCRETE_PRODUCT_PRICES_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * The prefix-less route likewise only ever answers the legacy 400.
     */
    #[CoversApiOperation('GET', '/concrete-product-prices')]
    #[CoversApiOperation('GET', '/concrete-product-prices', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoConcreteProductPrefixWhenGetConcreteProductPricesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONCRETE_PRODUCT_PRICES_BARE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_CONCRETE_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * @param array<string, mixed> $priceProductOverride
     */
    protected function arrangePrice(
        ProductConcreteTransfer $productConcreteTransfer,
        array $priceProductOverride,
    ): PriceProductTransfer {
        return $this->tester->havePriceProduct($priceProductOverride + [
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);
    }

    /**
     * `spy_price_product` is unique per product and price type, so a second currency is a second
     * `spy_price_product_store` row under the price the product already has rather than a second
     * price. `havePriceProduct()` always inserts, so this one goes through the facade's upsert.
     */
    protected function arrangePriceInCurrency(
        ProductConcreteTransfer $productConcreteTransfer,
        PriceProductTransfer $priceProductTransfer,
        int $grossAmount,
        string $currencyIsoCode,
    ): void {
        $moneyValueTransfer = $priceProductTransfer->getMoneyValueOrFail();
        $currencyTransfer = $this->tester->getLocator()->currency()->facade()->fromIsoCode($currencyIsoCode);

        $this->tester->getLocator()->priceProduct()->facade()->persistProductConcretePriceCollection(
            (new ProductConcreteTransfer())
                ->setIdProductConcrete($productConcreteTransfer->getIdProductConcreteOrFail())
                ->setSku($productConcreteTransfer->getSkuOrFail())
                ->addPrice($priceProductTransfer)
                ->addPrice(
                    (new PriceProductTransfer())
                        ->fromArray($priceProductTransfer->toArray(), true)
                        ->setMoneyValue(
                            (new MoneyValueTransfer())
                                ->setGrossAmount($grossAmount)
                                ->setNetAmount($moneyValueTransfer->getNetAmount())
                                ->setStore($moneyValueTransfer->getStore())
                                ->setFkStore($moneyValueTransfer->getFkStore())
                                ->setCurrency($currencyTransfer)
                                ->setFkCurrency($currencyTransfer->getIdCurrencyOrFail()),
                        ),
                ),
        );
    }

    /**
     * @param array<string, mixed> $priceProductOverride
     *
     * @return array<string, mixed>
     */
    protected function buildGrossPriceOverride(
        int $grossAmount,
        array $priceProductOverride = [],
        ?string $priceData = null,
        ?string $currencyIsoCode = null,
    ): array {
        $moneyValue = [MoneyValueTransfer::GROSS_AMOUNT => $grossAmount];

        if ($priceData !== null) {
            $moneyValue[MoneyValueTransfer::PRICE_DATA] = $priceData;
        }

        if ($currencyIsoCode !== null) {
            $moneyValue[MoneyValueTransfer::CURRENCY] = $this->tester->getLocator()->currency()->facade()->fromIsoCode($currencyIsoCode);
        }

        return $priceProductOverride + [PriceProductTransfer::MONEY_VALUE => $moneyValue];
    }

    protected function buildVolumePriceData(): string
    {
        $tiers = [];
        foreach (static::VOLUME_PRICE_GROSS_AMOUNT_BY_QUANTITY as $quantity => $grossAmount) {
            $tiers[] = [
                PriceProductVolumeConfig::VOLUME_PRICE_QUANTITY => $quantity,
                PriceProductVolumeConfig::VOLUME_PRICE_GROSS_PRICE => $grossAmount,
                PriceProductVolumeConfig::VOLUME_PRICE_NET_PRICE => static::VOLUME_PRICE_NET_AMOUNT_BY_QUANTITY[$quantity],
            ];
        }

        return (string)json_encode([PriceProductVolumeConfig::VOLUME_PRICE_TYPE => $tiers]);
    }

    protected function getCurrentCurrencyIsoCode(): string
    {
        return $this->tester->getLocator()->store()->facade()->getCurrentStore()->getDefaultCurrencyIsoCodeOrFail();
    }
}
