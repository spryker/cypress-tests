<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ServicePointsRestApi\ServicePointsRestApiConfig;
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
 * @group ServicePointAddressesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ServicePointAddressesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_CODE_SERVICE_POINT_ADDRESS_NOT_FOUND = '5402';

    protected const string RESPONSE_CODE_ENDPOINT_NOT_FOUND = '5403';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::COUNTRY_ISO2_CODE
     */
    protected const string COUNTRY_ISO2_CODE = 'DE';

    /**
     * A uuid no fixture ever mints, for the not-found scenarios.
     */
    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-000000000000';

    protected const string URI_SERVICE_POINT_ADDRESS = '/service-points/%s/service-point-addresses/%s';

    protected const string URI_SERVICE_POINT_ADDRESS_COLLECTION = '/service-points/%s/service-point-addresses';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/service-points/{servicePointUuid}/service-point-addresses/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedServicePointAddressWhenGetServicePointAddressThenItRespondsWithTheStreetAndCity(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangeServicePoint();
        $servicePointAddressTransfer = $this->tester->arrangePublishedServicePointAddress($servicePointTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_SERVICE_POINT_ADDRESS,
            $servicePointTransfer->getUuidOrFail(),
            $servicePointAddressTransfer->getUuidOrFail(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($servicePointAddressTransfer->getAddress1OrFail(), $attributes['address1']);
        $this->assertSame($servicePointAddressTransfer->getCityOrFail(), $attributes['city']);
        $this->assertSame(static::COUNTRY_ISO2_CODE, $attributes['countryIso2Code']);
        $this->assertSame($servicePointTransfer->getUuidOrFail(), $attributes['servicePointUuid']);
        $this->assertResponseAttributes($response, [
            'address1' => $servicePointAddressTransfer->getAddress1OrFail(),
            'address2' => $servicePointAddressTransfer->getAddress2(),
            'address3' => $servicePointAddressTransfer->getAddress3(),
            'city' => $servicePointAddressTransfer->getCityOrFail(),
            'zipCode' => $servicePointAddressTransfer->getZipCode(),
            'countryIso2Code' => static::COUNTRY_ISO2_CODE,
            'servicePointUuid' => $servicePointTransfer->getUuidOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/service-points/{servicePointUuid}/service-point-addresses/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownAddressOnAPublishedServicePointWhenGetServicePointAddressThenItRespondsNotFound(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangePublishedServicePoint();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_SERVICE_POINT_ADDRESS,
            $servicePointTransfer->getUuidOrFail(),
            static::UNKNOWN_UUID,
        ));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            static::RESPONSE_CODE_SERVICE_POINT_ADDRESS_NOT_FOUND,
            ServicePointsRestApiConfig::GLOSSARY_KEY_VALIDATION_SERVICE_POINT_ADDRESS_ENTITY_NOT_FOUND,
        );
    }

    /**
     * The collection route exists only so that an address request without an identifier resolves to
     * a route at all; the provider answers it with the endpoint-not-found error rather than a list,
     * which is why the schema declares no success status for it.
     */
    #[CoversApiOperation('GET', '/service-points/{servicePointUuid}/service-point-addresses')]
    #[CoversApiOperation('GET', '/service-points/{servicePointUuid}/service-point-addresses', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAPublishedServicePointWhenGetServicePointAddressCollectionThenItRespondsNotFound(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangePublishedServicePoint();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_SERVICE_POINT_ADDRESS_COLLECTION,
            $servicePointTransfer->getUuidOrFail(),
        ));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            static::RESPONSE_CODE_ENDPOINT_NOT_FOUND,
            ServicePointsRestApiConfig::GLOSSARY_KEY_ERROR_ENDPOINT_NOT_FOUND,
        );
    }
}
