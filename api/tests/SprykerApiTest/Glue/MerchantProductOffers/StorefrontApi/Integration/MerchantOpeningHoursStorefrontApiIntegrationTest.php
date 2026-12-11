<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\MerchantOpeningHoursRestApi\MerchantOpeningHoursRestApiConfig;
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
 * @group MerchantOpeningHoursStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MerchantOpeningHoursStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_MERCHANT_OPENING_HOURS = '/merchants/%s/merchant-opening-hours';

    protected const string UNKNOWN_MERCHANT_REFERENCE = 'no-such-merchant';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::WEEKDAY_MONDAY
     */
    protected const string WEEKDAY_MONDAY = 'MONDAY';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::WEEKDAY_TIME_FROM
     */
    protected const string WEEKDAY_TIME_FROM = '08:00:00';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::WEEKDAY_TIME_TO
     */
    protected const string WEEKDAY_TIME_TO = '18:00:00';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::SPECIAL_DATE
     */
    protected const string SPECIAL_DATE = '2046-12-24';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::SPECIAL_DATE_TIME_FROM
     */
    protected const string SPECIAL_DATE_TIME_FROM = '09:00:00';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::SPECIAL_DATE_TIME_TO
     */
    protected const string SPECIAL_DATE_TIME_TO = '13:00:00';

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::SPECIAL_DATE_NOTE
     */
    protected const string SPECIAL_DATE_NOTE = 'Christmas Eve';

    /**
     * Propel's generated `toArray()` formats a TIME column as `H:i:s.u`, and the publisher stores
     * exactly that, so the schedule comes back out of storage carrying microseconds.
     */
    protected const string TIME_MICROSECONDS_SUFFIX = '.000000';

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/merchants/{merchantReference}/merchant-opening-hours')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAMerchantWithAWeekdayAndADateScheduleWhenGetMerchantOpeningHoursThenItRespondsWithBothSchedules(): void
    {
        // Arrange
        $this->tester->registerStorageEventSubscribers();

        $merchantTransfer = $this->tester->arrangeActiveMerchant();
        $this->tester->arrangePublishedMerchantOpeningHours($merchantTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_MERCHANT_OPENING_HOURS, $merchantTransfer->getMerchantReferenceOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($merchantTransfer->getMerchantReferenceOrFail(), $attributes['merchantReference']);
        $this->assertSame(
            [[
                'day' => static::WEEKDAY_MONDAY,
                'timeFrom' => static::WEEKDAY_TIME_FROM . static::TIME_MICROSECONDS_SUFFIX,
                'timeTo' => static::WEEKDAY_TIME_TO . static::TIME_MICROSECONDS_SUFFIX,
            ]],
            $attributes['weekdaySchedule'],
        );
        $this->assertResponseAttributes($response, [
            'weekdaySchedule' => [[
                'day' => static::WEEKDAY_MONDAY,
                'timeFrom' => static::WEEKDAY_TIME_FROM . static::TIME_MICROSECONDS_SUFFIX,
                'timeTo' => static::WEEKDAY_TIME_TO . static::TIME_MICROSECONDS_SUFFIX,
            ]],
            'dateSchedule' => [[
                'date' => static::SPECIAL_DATE,
                'timeFrom' => static::SPECIAL_DATE_TIME_FROM . static::TIME_MICROSECONDS_SUFFIX,
                'timeTo' => static::SPECIAL_DATE_TIME_TO . static::TIME_MICROSECONDS_SUFFIX,
                'noteGlossaryKey' => static::SPECIAL_DATE_NOTE,
            ]],
        ]);
    }

    #[CoversApiOperation('GET', '/merchants/{merchantReference}/merchant-opening-hours', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownMerchantWhenGetMerchantOpeningHoursThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_MERCHANT_OPENING_HOURS, static::UNKNOWN_MERCHANT_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            MerchantOpeningHoursRestApiConfig::RESPONSE_CODE_MERCHANT_NOT_FOUND,
            MerchantOpeningHoursRestApiConfig::RESPONSE_DETAIL_MERCHANT_NOT_FOUND,
        );
    }
}
