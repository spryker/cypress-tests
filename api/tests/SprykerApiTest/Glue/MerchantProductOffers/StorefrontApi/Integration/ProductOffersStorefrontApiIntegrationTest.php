<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\MerchantProductOffersRestApi\MerchantProductOffersRestApiConfig;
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
 * @group ProductOffersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductOffersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_OFFER = '/product-offers/%s';

    protected const string URI_PRODUCT_OFFERS_WITHOUT_REFERENCE = '/product-offers';

    protected const string URI_CONCRETE_PRODUCT_PRODUCT_OFFERS = '/concrete-products/%s/product-offers';

    protected const string UNKNOWN_PRODUCT_OFFER_REFERENCE = 'no-such-product-offer';

    protected const string URI_QUERY_INCLUDE = '%s?include=%s';

    protected const string RELATIONSHIP_MERCHANTS = 'merchants';

    protected const string RELATIONSHIP_PRODUCT_OFFER_AVAILABILITIES = 'product-offer-availabilities';

    protected const string RELATIONSHIP_PRODUCT_OFFER_PRICES = 'product-offer-prices';

    /**
     * @var array<string>
     */
    protected const array PRODUCT_OFFER_RELATIONSHIP_NAMES = [
        self::RELATIONSHIP_MERCHANTS,
        self::RELATIONSHIP_PRODUCT_OFFER_AVAILABILITIES,
        self::RELATIONSHIP_PRODUCT_OFFER_PRICES,
    ];

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedOfferWhenGetProductOfferThenItRespondsWithTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangePublishedProductOffer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER, $productOfferTransfer->getProductOfferReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $attributes['productOfferReference']);
        $this->assertSame($productOfferTransfer->getMerchantReference(), $attributes['merchantReference']);
        $this->assertTrue($attributes['isDefault']);
        $this->assertResponseAttributes($response, [
            'merchantReference' => $productOfferTransfer->getMerchantReference(),
            'merchantSku' => $productOfferTransfer->getMerchantSku(),
            'isDefault' => true,
        ]);
    }

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetProductOfferThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER, static::UNKNOWN_PRODUCT_OFFER_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            MerchantProductOffersRestApiConfig::RESPONSE_CODE_PRODUCT_OFFER_NOT_FOUND,
            MerchantProductOffersRestApiConfig::RESPONSE_DETAIL_PRODUCT_OFFER_NOT_FOUND,
        );
    }

    /**
     * The reference-less route exists only to keep answering the legacy 400, so the one request
     * proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/product-offers')]
    #[CoversApiOperation('GET', '/product-offers', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoReferenceInThePathWhenGetProductOffersThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_PRODUCT_OFFERS_WITHOUT_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MerchantProductOffersRestApiConfig::RESPONSE_CODE_PRODUCT_OFFER_ID_IS_NOT_SPECIFIED,
            MerchantProductOffersRestApiConfig::RESPONSE_DETAIL_PRODUCT_OFFER_ID_SKU_IS_NOT_SPECIFIED,
        );
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}/product-offers')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConcreteProductWithAnOfferWhenGetItsProductOffersThenItRespondsWithTheOffer(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangePublishedProductOffer();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONCRETE_PRODUCT_PRODUCT_OFFERS, $this->tester->getArrangedProductConcrete()->getSkuOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(1, $collection);
        $this->assertSame(
            $productOfferTransfer->getProductOfferReferenceOrFail(),
            $collection[0][static::JSON_API_KEY_ATTRIBUTES]['productOfferReference'],
        );
        $this->assertResponseAttributes($response, [
            'merchantReference' => $productOfferTransfer->getMerchantReference(),
            'merchantSku' => $productOfferTransfer->getMerchantSku(),
            'isDefault' => true,
        ]);
    }

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}')]
    #[CoversApiIncludes(self::RELATIONSHIP_MERCHANTS, self::RELATIONSHIP_PRODUCT_OFFER_AVAILABILITIES, self::RELATIONSHIP_PRODUCT_OFFER_PRICES)]
    public function testGivenAStockedAndPricedOfferWhenGetProductOfferWithIncludesThenItsMerchantAvailabilityAndPricesAreIncluded(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeFullyRelatedProductOffer();
        $productOfferReference = $productOfferTransfer->getProductOfferReferenceOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildUriWithIncludes(sprintf(static::URI_PRODUCT_OFFER, $productOfferReference)));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertProductOfferRelationshipsAreIncluded($response, $productOfferReference);
    }

    #[CoversApiOperation('GET', '/concrete-products/{sku}/product-offers')]
    #[CoversApiIncludes(self::RELATIONSHIP_MERCHANTS, self::RELATIONSHIP_PRODUCT_OFFER_AVAILABILITIES, self::RELATIONSHIP_PRODUCT_OFFER_PRICES)]
    public function testGivenAConcreteProductWithAStockedAndPricedOfferWhenGetItsProductOffersWithIncludesThenTheOffersMerchantAvailabilityAndPricesAreIncluded(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeFullyRelatedProductOffer();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildUriWithIncludes(sprintf(
            static::URI_CONCRETE_PRODUCT_PRODUCT_OFFERS,
            $this->tester->getArrangedProductConcrete()->getSkuOrFail(),
        )));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertProductOfferRelationshipsAreIncluded($response, $productOfferTransfer->getProductOfferReferenceOrFail());
    }

    protected function buildUriWithIncludes(string $uri): string
    {
        return sprintf(static::URI_QUERY_INCLUDE, $uri, implode(',', static::PRODUCT_OFFER_RELATIONSHIP_NAMES));
    }

    protected function assertProductOfferRelationshipsAreIncluded(Response $response, string $productOfferReference): void
    {
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_MERCHANTS, [$this->tester->getArrangedMerchant()->getMerchantReferenceOrFail()]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_PRODUCT_OFFER_AVAILABILITIES, [$productOfferReference]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_PRODUCT_OFFER_PRICES, [$productOfferReference]);
    }
}
