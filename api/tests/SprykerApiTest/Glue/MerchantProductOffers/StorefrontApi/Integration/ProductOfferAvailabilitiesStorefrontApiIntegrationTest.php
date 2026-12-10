<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductOfferAvailabilitiesRestApi\ProductOfferAvailabilitiesRestApiConfig;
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
 * @group ProductOfferAvailabilitiesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductOfferAvailabilitiesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::OFFER_STOCK_QUANTITY
     */
    protected const string OFFER_STOCK_QUANTITY = '7';

    protected const string URI_PRODUCT_OFFER_AVAILABILITIES = '/product-offers/%s/product-offer-availabilities';

    protected const string UNKNOWN_PRODUCT_OFFER_REFERENCE = 'no-such-product-offer';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}/product-offer-availabilities')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAStockedOfferWhenGetProductOfferAvailabilitiesThenItRespondsWithTheStockedQuantity(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeProductOfferWithPublishedAvailability();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER_AVAILABILITIES, $productOfferTransfer->getProductOfferReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $attributes['productOfferReference']);
        $this->assertTrue($attributes['availability']);
        $this->assertFalse($attributes['isNeverOutOfStock']);
        // The attribute is a decimal string, so the comparison is numeric rather than literal.
        $this->assertSame((float)static::OFFER_STOCK_QUANTITY, (float)$attributes['quantity']);
        $this->assertResponseAttributes($response, [
            'availability' => true,
            'isNeverOutOfStock' => false,
        ]);
        $this->assertResponseAttributesPresent($response, ['quantity']);
    }

    #[CoversApiOperation('GET', '/product-offers/{productOfferReference}/product-offer-availabilities', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetProductOfferAvailabilitiesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_OFFER_AVAILABILITIES, static::UNKNOWN_PRODUCT_OFFER_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductOfferAvailabilitiesRestApiConfig::RESPONSE_CODE_PRODUCT_OFFER_NOT_FOUND,
            ProductOfferAvailabilitiesRestApiConfig::RESPONSE_DETAIL_PRODUCT_OFFER_NOT_FOUND,
        );
    }
}
