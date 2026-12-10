<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Generated\Shared\Transfer\ServicePointSearchCollectionTransfer;
use Generated\Shared\Transfer\ServicePointSearchTransfer;
use Generated\Shared\Transfer\ServicePointTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ServicePointsRestApi\ServicePointsRestApiConfig;
use SprykerApiTest\Glue\MerchantProductOffers\MerchantProductOffersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The item operation reads out of `spy_service_point_storage`; only the collection goes through
 * Elasticsearch, and there the search adapter answers with a canned formatted result while the
 * query expanders, the client, the storage lookup for the address relation and the serializer all
 * run for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group MerchantProductOffers
 * @group StorefrontApi
 * @group Integration
 * @group ServicePointsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ServicePointsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_CODE_SERVICE_POINT_NOT_FOUND = '5401';

    /**
     * A uuid no fixture ever mints, for the not-found scenarios.
     */
    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-000000000000';

    protected const string URI_SERVICE_POINTS = '/service-points';

    protected const string URI_SERVICE_POINT = '/service-points/%s';

    protected const int SEARCH_RESULT_COUNT = 1;

    protected const string URI_SERVICE_POINTS_WITH_INCLUDES = '/service-points?include=%s';

    protected const string URI_SERVICE_POINT_WITH_INCLUDES = '/service-points/%s?include=%s';

    protected const string RELATIONSHIP_SERVICE_POINT_ADDRESSES = 'service-point-addresses';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/service-points/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedServicePointWhenGetServicePointThenItRespondsWithItsNameAndKey(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangePublishedServicePoint();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_SERVICE_POINT, $servicePointTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($servicePointTransfer->getNameOrFail(), $attributes['name']);
        $this->assertSame($servicePointTransfer->getKeyOrFail(), $attributes['key']);
        $this->assertResponseAttributes($response, [
            'name' => $servicePointTransfer->getNameOrFail(),
            'key' => $servicePointTransfer->getKeyOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/service-points/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownServicePointWhenGetServicePointThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_SERVICE_POINT, static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            static::RESPONSE_CODE_SERVICE_POINT_NOT_FOUND,
            ServicePointsRestApiConfig::GLOSSARY_KEY_VALIDATION_SERVICE_POINT_ENTITY_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/service-points')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTheSearchMatchesAServicePointWhenGetServicePointsThenItRespondsWithThatServicePoint(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangePublishedServicePoint();

        $this->stubSearchResultMatching($servicePointTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SERVICE_POINTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SEARCH_RESULT_COUNT, $data);
        $this->assertSame($servicePointTransfer->getUuidOrFail(), $data[0][static::JSON_API_KEY_ID]);
        $this->assertSame($servicePointTransfer->getNameOrFail(), $data[0][static::JSON_API_KEY_ATTRIBUTES]['name']);
        $this->assertResponseAttributes($response, [
            'name' => $servicePointTransfer->getNameOrFail(),
            'key' => $servicePointTransfer->getKeyOrFail(),
        ]);
        $this->assertResponseAttributesPresent($response, ['pagination']);
    }

    #[CoversApiOperation('GET', '/service-points/{uuid}')]
    #[CoversApiIncludes(self::RELATIONSHIP_SERVICE_POINT_ADDRESSES)]
    public function testGivenAServicePointWithAnAddressWhenGetServicePointWithIncludesThenTheAddressIsIncluded(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangeServicePoint();
        $servicePointAddressTransfer = $this->tester->arrangePublishedServicePointAddress($servicePointTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_SERVICE_POINT_WITH_INCLUDES,
            $servicePointTransfer->getUuidOrFail(),
            static::RELATIONSHIP_SERVICE_POINT_ADDRESSES,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_SERVICE_POINT_ADDRESSES, [$servicePointAddressTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/service-points')]
    #[CoversApiIncludes(self::RELATIONSHIP_SERVICE_POINT_ADDRESSES)]
    public function testGivenTheSearchMatchesAServicePointWithAnAddressWhenGetServicePointsWithIncludesThenTheAddressIsIncluded(): void
    {
        // Arrange
        $servicePointTransfer = $this->tester->arrangeServicePoint();
        $servicePointAddressTransfer = $this->tester->arrangePublishedServicePointAddress($servicePointTransfer);
        $this->stubSearchResultMatching($servicePointTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_SERVICE_POINTS_WITH_INCLUDES,
            static::RELATIONSHIP_SERVICE_POINT_ADDRESSES,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_SERVICE_POINT_ADDRESSES, [$servicePointAddressTransfer->getUuidOrFail()]);
    }

    protected function stubSearchResultMatching(ServicePointTransfer $servicePointTransfer): void
    {
        $this->tester->stubSearchResult([
            'ServicePointSearchCollection' => (new ServicePointSearchCollectionTransfer())
                ->setNbResults(static::SEARCH_RESULT_COUNT)
                ->addServicePoint(
                    (new ServicePointSearchTransfer())
                        ->setUuid($servicePointTransfer->getUuidOrFail())
                        ->setName($servicePointTransfer->getNameOrFail())
                        ->setKey($servicePointTransfer->getKeyOrFail()),
                ),
        ]);
    }
}
