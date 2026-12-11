<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortalBackend\JsonApi;

use Codeception\Util\HttpCode;
use SprykerApiTest\Glue\SelfServicePortalBackend\JsonApi\Fixtures\SspAssetsBackendJsonApiFixtures;
use SprykerApiTest\Glue\SelfServicePortalBackend\SelfServicePortalBackendApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortalBackend
 * @group JsonApi
 * @group GetSingleSspAssetBackendJsonApiCest
 * Add your own group annotations below this line
 */
class GetSingleSspAssetBackendJsonApiCest
{
    protected SspAssetsBackendJsonApiFixtures $fixtures;

    public function loadFixtures(SelfServicePortalBackendApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\SelfServicePortalBackend\JsonApi\Fixtures\SspAssetsBackendJsonApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(SspAssetsBackendJsonApiFixtures::class);
        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestGetSingleSspAssetWithValidToken(SelfServicePortalBackendApiTester $I): void
    {
        // Arrange
        // Arrange
        $oauthResponseTransfer = $I->havePasswordAuthorizationToBackendApi($this->fixtures->getUserTransfer());
        $I->amBearerAuthenticated($oauthResponseTransfer->getAccessToken());
        $sspAssetReference = $this->fixtures->getAssetTransfer()->getReference();

        // Act
        $I->sendJsonApiGet($I->getGetSspAssetUrl($sspAssetReference));

        // Assert
        $I->seeJsonApiResponseCodeIs(HttpCode::OK);
        $I->seeResponseMatchesOpenApiSchema();

        $I->amSure('The returned resource is of correct type')
            ->whenI()
            ->seeJsonApiResponseDataContainsSingleResourceOfType('ssp-assets');

        $I->assertEquals($sspAssetReference, $I->getJsonApiDataFromResponseByJsonPath('$.data.id'));
        $I->seeResponseJsonMatchesJsonPath('$.data.attributes.name');
        $I->seeResponseJsonMatchesJsonPath('$.data.attributes.reference');
        $I->seeResponseJsonMatchesJsonPath('$.data.attributes.serialNumber');
        $I->seeResponseJsonMatchesJsonPath('$.data.attributes.externalImageUrl');
    }

    /**
     * @depends loadFixtures
     */
    public function requestGetSingleSspAssetWithInvalidToken(SelfServicePortalBackendApiTester $I): void
    {
        // Arrange
        $testAssetReference = $this->fixtures->getAssetTransfer()->getReference();
        $I->amBearerAuthenticated('invalid-token');

        // Act
        $I->sendJsonApiGet($I->getGetSspAssetUrl($testAssetReference));

        // Assert
        $I->seeJsonApiResponseCodeIs(HttpCode::UNAUTHORIZED);
    }
}
