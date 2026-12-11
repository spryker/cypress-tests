<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Urls\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\UrlsRestApi\UrlsRestApiConfig;
use SprykerApiTest\Glue\Urls\UrlsRestApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Urls
 * @group RestApi
 * @group UrlsRestApiCest
 * Add your own group annotations below this line
 */
class UrlsRestApiCest
{
    /**
     * @var string
     */
    protected const DEFAULT_LOCALE = 'en_US';

    /**
     * @var \SprykerApiTest\Glue\Urls\RestApi\UrlsRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(UrlsRestApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\Urls\RestApi\UrlsRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(UrlsRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestNonExistingUrl(UrlsRestApiTester $I): void
    {
        //act
        $I->sendGET(
            $I->formatUrl(
                '{resource}?url={url}',
                [
                    'resource' => UrlsRestApiConfig::RESOURCE_URL_RESOLVER,
                    'url' => 'none',
                ],
            ),
        );

        //assert
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->seeResponseIsJson();
        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestUrlWithoutUrlParameter(UrlsRestApiTester $I): void
    {
        //act
        $I->sendGET(
            $I->formatUrl(
                '{resource}',
                [
                    'resource' => UrlsRestApiConfig::RESOURCE_URL_RESOLVER,
                ],
            ),
        );

        //assert
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseIsJson();
    }

    /**
     * @depends loadFixtures
     */
    public function requestExistingProductAbstractUrl(UrlsRestApiTester $I): void
    {
        $localizedUrl = '';
        foreach ($this->fixtures->getProductUrlTransfer()->getUrls() as $localizedUrlTransfer) {
            if ($localizedUrlTransfer->getLocale()->getLocaleName() !== static::DEFAULT_LOCALE) {
                continue;
            }

            $localizedUrl = $localizedUrlTransfer->getUrl();
        }

        //act
        $I->sendGET(
            $I->formatUrl(
                '{resource}?url={url}',
                [
                    'resource' => UrlsRestApiConfig::RESOURCE_URL_RESOLVER,
                    'url' => $localizedUrl,
                ],
            ),
        );

        //assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource collection consists of 1 item of type url-resolver')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfTypeWithSizeOf(UrlsRestApiConfig::RESOURCE_URL_RESOLVER, 1);
    }

    /**
     * @skip This test was temporarily skipped due to flikerness.
     *
     * @depends loadFixtures
     */
    public function requestExistingCategoryUrl(UrlsRestApiTester $I): void
    {
        //act
        $I->sendGET(
            $I->formatUrl(
                '{resource}?url={url}',
                [
                    'resource' => UrlsRestApiConfig::RESOURCE_URL_RESOLVER,
                    'url' => $this->fixtures->getCategoryUrlTransfer()->getUrl(),
                ],
            ),
        );

        //assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->amSure('Returned resource collection consists of 1 item of type url-resolver')
            ->whenI()
            ->seeResponseDataContainsResourceCollectionOfTypeWithSizeOf(UrlsRestApiConfig::RESOURCE_URL_RESOLVER, 1);
    }
}
