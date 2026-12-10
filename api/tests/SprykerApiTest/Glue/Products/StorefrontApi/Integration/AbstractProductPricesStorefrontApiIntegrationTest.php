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
 * @group AbstractProductPricesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AbstractProductPricesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_ABSTRACT_PRODUCT_PRICES = '/abstract-products/%s/abstract-product-prices';

    protected const string URI_ABSTRACT_PRODUCT_PRICES_IN_CURRENCY = '/abstract-products/%s/abstract-product-prices?currency=%s';

    protected const string URI_ABSTRACT_PRODUCT_PRICES_WITHOUT_SKU = '/abstract-products/abstract-product-prices';

    protected const string URI_ABSTRACT_PRODUCT_PRICES_BARE = '/abstract-product-prices';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string ATTRIBUTE_ABSTRACT_PRODUCT_SKU = 'abstractProductSku';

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

    protected const int VOLUME_PRICE_QUANTITY = 5;

    protected const int VOLUME_PRICE_GROSS_AMOUNT = 1700;

    protected const int VOLUME_PRICE_NET_AMOUNT = 1500;

    protected const int SINGLE_PRICE_COUNT = 1;

    protected const int TWO_PRICE_COUNT = 2;

    protected ProductsApiIntegrationTester $tester;

    /**
     * The prices array carries one element per price type, so the product carries a second type beside
     * the default one; `price` stays the default type's amount.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-prices')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenADefaultAndAnOriginalPriceWhenGetAbstractProductPricesThenItRespondsWithBoth(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        $this->tester->havePriceProductAbstract($idProductAbstract, $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT));
        $this->tester->havePriceProductAbstract($idProductAbstract, $this->buildGrossPriceOverride(
            static::ORIGINAL_GROSS_AMOUNT,
            priceProductOverride: [
                PriceProductTransfer::PRICE_TYPE => $this->tester->havePriceType([PriceTypeTransfer::NAME => static::PRICE_TYPE_ORIGINAL]),
            ],
        ));

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_PRICES, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertJsonApiDocumentSelfLink($response, sprintf(static::URI_ABSTRACT_PRODUCT_PRICES, $abstractProductSku));

        $resource = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0];

        $this->assertSame($abstractProductSku, $resource[static::JSON_API_KEY_ID]);

        $attributes = $resource[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($abstractProductSku, $attributes[static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU]);
        $this->assertSame(static::DEFAULT_GROSS_AMOUNT, $attributes[static::ATTRIBUTE_PRICE]);
        $this->assertCount(static::TWO_PRICE_COUNT, $attributes[static::ATTRIBUTE_PRICES]);
        $this->assertSame(
            [static::PRICE_TYPE_DEFAULT => static::DEFAULT_GROSS_AMOUNT, static::PRICE_TYPE_ORIGINAL => static::ORIGINAL_GROSS_AMOUNT],
            array_column($attributes[static::ATTRIBUTE_PRICES], static::ATTRIBUTE_GROSS_AMOUNT, static::ATTRIBUTE_PRICE_TYPE_NAME),
        );

        foreach ($attributes[static::ATTRIBUTE_PRICES] as $price) {
            $this->assertNull($price[static::ATTRIBUTE_NET_AMOUNT]);
            $this->assertSame($this->getCurrentCurrencyIsoCode(), $price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_CODE]);
            $this->assertNotEmpty($price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_NAME]);
            $this->assertNotEmpty($price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_SYMBOL]);
        }

        $this->assertResponseAttributes($response, [static::ATTRIBUTE_PRICE => static::DEFAULT_GROSS_AMOUNT]);
        // Each element carries its price type, both amounts and the whole currency, which the
        // assertions above walk.
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_PRICES]);
    }

    /**
     * Volume tiers reach the response through a mapper plugin reading them out of the price data, so
     * nothing in the resource schema promises them and only a request can prove they arrive.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-prices')]
    public function testGivenVolumePricesOnTheProductWhenGetAbstractProductPricesThenItRespondsWithEachTier(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->tester->havePriceProductAbstract(
            $productConcreteTransfer->getFkProductAbstractOrFail(),
            $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT, priceData: $this->buildVolumePriceData()),
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_PRICES, $productConcreteTransfer->getAbstractSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $price = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES][0];
        $volumePrices = $price[static::ATTRIBUTE_VOLUME_PRICES];

        $this->assertCount(static::SINGLE_PRICE_COUNT, $volumePrices);
        $this->assertSame(static::VOLUME_PRICE_QUANTITY, $volumePrices[0][static::ATTRIBUTE_QUANTITY]);
        $this->assertSame(static::VOLUME_PRICE_GROSS_AMOUNT, $volumePrices[0][static::ATTRIBUTE_GROSS_AMOUNT]);
        $this->assertSame(static::VOLUME_PRICE_NET_AMOUNT, $volumePrices[0][static::ATTRIBUTE_NET_AMOUNT]);
    }

    /**
     * The provider resolves the price in the currency the request names, falling back to the store's
     * current one when the parameter is absent or names a currency the store does not carry.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-prices')]
    public function testGivenASecondCurrencyPriceWhenGetAbstractProductPricesWithThatCurrencyThenItRespondsInIt(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        $this->tester->havePriceProductAbstract($idProductAbstract, $this->buildGrossPriceOverride(static::DEFAULT_GROSS_AMOUNT));
        $this->tester->havePriceProductAbstract($idProductAbstract, $this->buildGrossPriceOverride(
            static::SWISS_FRANC_GROSS_AMOUNT,
            currencyIsoCode: static::CURRENCY_CODE_SWISS_FRANC,
        ));

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_ABSTRACT_PRODUCT_PRICES_IN_CURRENCY,
            $productConcreteTransfer->getAbstractSkuOrFail(),
            static::CURRENCY_CODE_SWISS_FRANC,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $price = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_PRICES][0];

        $this->assertSame(static::CURRENCY_CODE_SWISS_FRANC, $price[static::ATTRIBUTE_CURRENCY][static::ATTRIBUTE_CODE]);
        $this->assertSame(static::SWISS_FRANC_GROSS_AMOUNT, $price[static::ATTRIBUTE_GROSS_AMOUNT]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/abstract-product-prices', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownSkuWhenGetAbstractProductPricesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_PRICES, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductPricesRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_PRICES_NOT_FOUND,
            ProductPricesRestApiConfig::RESPONSE_DETAILS_ABSTRACT_PRODUCT_PRICES_NOT_FOUND,
        );
    }

    /**
     * The SKU-less route exists only to keep answering the legacy 400, so the one request proves
     * both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-prices')]
    #[CoversApiOperation('GET', '/abstract-products/abstract-product-prices', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoSkuInThePathWhenGetAbstractProductPricesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCT_PRICES_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * The prefix-less route likewise only ever answers the legacy 400.
     */
    #[CoversApiOperation('GET', '/abstract-product-prices')]
    #[CoversApiOperation('GET', '/abstract-product-prices', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoAbstractProductPrefixWhenGetAbstractProductPricesThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCT_PRICES_BARE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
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
        return (string)json_encode([
            PriceProductVolumeConfig::VOLUME_PRICE_TYPE => [
                [
                    PriceProductVolumeConfig::VOLUME_PRICE_QUANTITY => static::VOLUME_PRICE_QUANTITY,
                    PriceProductVolumeConfig::VOLUME_PRICE_GROSS_PRICE => static::VOLUME_PRICE_GROSS_AMOUNT,
                    PriceProductVolumeConfig::VOLUME_PRICE_NET_PRICE => static::VOLUME_PRICE_NET_AMOUNT,
                ],
            ],
        ]);
    }

    protected function getCurrentCurrencyIsoCode(): string
    {
        return $this->tester->getLocator()->store()->facade()->getCurrentStore()->getDefaultCurrencyIsoCodeOrFail();
    }
}
