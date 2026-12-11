<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Generated\Shared\Transfer\PriceProductTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductOfferPricesRestApi\ProductOfferPricesRestApiConfig;
use SprykerApiTest\Glue\MerchantProductOffers\MerchantProductOffersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group MerchantProductOffers
 * @group StorefrontApi
 * @group Integration
 * @group ProductOfferPricesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductOfferPricesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_OFFER_PRICES = '/product-offers/%s/product-offer-prices';

    protected const string UNKNOWN_PRODUCT_OFFER_REFERENCE = 'no-such-product-offer';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}/product-offer-prices')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPricedOfferWhenGetProductOfferPricesThenItRespondsWithThePriceCollection(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangePublishedProductOffer();

        $this->tester->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT => $this->tester->getArrangedProductConcrete()->getSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $this->tester->getArrangedProductConcrete()->getAbstractSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $this->tester->getArrangedProductConcrete()->getIdProductConcreteOrFail(),
        ]);

        $this->tester->publishPendingEvents();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER_PRICES, $productOfferTransfer->getProductOfferReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $attributes['productOfferReference']);
        $this->assertNotEmpty($attributes['prices']);
        $this->assertSame($attributes['price'], $attributes['prices'][0]['grossAmount']);
        $this->assertResponseAttributesPresent($response, ['price', 'prices']);
    }

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}/product-offer-prices')]
    public function testGivenAnOfferWithoutAPriceWhenGetProductOfferPricesThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangePublishedProductOffer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER_PRICES, $productOfferTransfer->getProductOfferReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}/product-offer-prices', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetProductOfferPricesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER_PRICES, static::UNKNOWN_PRODUCT_OFFER_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductOfferPricesRestApiConfig::RESPONSE_CODE_PRODUCT_OFFER_NOT_FOUND,
            ProductOfferPricesRestApiConfig::RESPONSE_DETAIL_PRODUCT_OFFER_NOT_FOUND,
        );
    }
}
