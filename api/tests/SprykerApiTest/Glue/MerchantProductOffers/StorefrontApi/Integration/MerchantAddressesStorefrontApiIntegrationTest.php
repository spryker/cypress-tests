<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\MerchantsRestApi\MerchantsRestApiConfig;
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
 * @group MerchantAddressesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MerchantAddressesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_MERCHANT_ADDRESSES = '/merchants/%s/merchant-addresses';

    protected const string UNKNOWN_MERCHANT_REFERENCE = 'no-such-merchant';

    protected const int ADDRESS_COUNT = 1;

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/merchants/{merchantReference}/merchant-addresses')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAMerchantWithAProfileAddressWhenGetMerchantAddressesThenItRespondsWithThatAddress(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchantWithAddress();
        $merchantProfileAddressTransfer = $this->tester->getArrangedMerchantProfileAddress($merchantTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_MERCHANT_ADDRESSES, $merchantTransfer->getMerchantReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($merchantTransfer->getMerchantReferenceOrFail(), $attributes['merchantAddressId']);
        $this->assertCount(static::ADDRESS_COUNT, $attributes['addresses']);
        $this->assertSame($merchantProfileAddressTransfer->getAddress1OrFail(), $attributes['addresses'][0]['address1']);
        $this->assertSame($merchantProfileAddressTransfer->getCityOrFail(), $attributes['addresses'][0]['city']);
        $this->assertResponseAttributesPresent($response, ['addresses']);
    }

    #[CoversApiOperation('GET', '/merchants/{merchantReference}/merchant-addresses', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownMerchantWhenGetMerchantAddressesThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_MERCHANT_ADDRESSES, static::UNKNOWN_MERCHANT_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            MerchantsRestApiConfig::RESPONSE_CODE_MERCHANT_NOT_FOUND,
            MerchantsRestApiConfig::RESPONSE_DETAIL_MERCHANT_NOT_FOUND,
        );
    }
}
