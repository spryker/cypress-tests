<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Generated\Shared\Transfer\ServiceTypeTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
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
 * @group ServiceTypesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ServiceTypesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * The framework's own 404, which carries no code member.
     */
    protected const string RESPONSE_DETAIL_NOT_FOUND = 'Not Found';

    /**
     * A uuid no fixture ever mints, for the not-found scenarios.
     */
    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-000000000000';

    protected const string URI_SERVICE_TYPE = '/service-types/%s';

    protected const string SERVICE_TYPE_NAME = 'Installation';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/service-types/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedServiceTypeWhenGetServiceTypeThenItRespondsWithItsNameAndKey(): void
    {
        // Arrange
        $serviceTypeTransfer = $this->tester->arrangePublishedServiceType([ServiceTypeTransfer::NAME => static::SERVICE_TYPE_NAME]);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_SERVICE_TYPE, $serviceTypeTransfer->getUuidOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(static::SERVICE_TYPE_NAME, $attributes['name']);
        $this->assertSame($serviceTypeTransfer->getKeyOrFail(), $attributes['key']);
        $this->assertResponseAttributes($response, [
            'name' => static::SERVICE_TYPE_NAME,
            'key' => $serviceTypeTransfer->getKeyOrFail(),
        ]);
    }

    #[CoversApiOperation('GET', '/service-types/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownServiceTypeWhenGetServiceTypeThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_SERVICE_TYPE, static::UNKNOWN_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            static::RESPONSE_DETAIL_NOT_FOUND,
        );
    }
}
