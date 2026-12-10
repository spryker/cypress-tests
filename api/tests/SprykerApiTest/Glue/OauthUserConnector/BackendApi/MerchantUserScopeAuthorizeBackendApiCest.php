<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\OauthUserConnector\BackendApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\ServicePointsBackendApi\ServicePointsBackendApiConfig;
use Spryker\Glue\WarehouseUsersBackendApi\WarehouseUsersBackendApiConfig;
use SprykerApiTest\Glue\OauthUserConnector\BackendApi\Fixtures\OauthUserConnectorBackendApiFixtures;
use SprykerApiTest\Glue\OauthUserConnector\OauthUserConnectorBackendApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group OauthUserConnector
 * @group BackendApi
 * @group MerchantUserScopeAuthorizeBackendApiCest
 * Add your own group annotations below this line
 */
class MerchantUserScopeAuthorizeBackendApiCest
{
    protected OauthUserConnectorBackendApiFixtures $fixtures;

    public function loadFixtures(OauthUserConnectorBackendApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\OauthUserConnector\BackendApi\Fixtures\OauthUserConnectorBackendApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(OauthUserConnectorBackendApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestServicePointsForMerchantUserForbidden(OauthUserConnectorBackendApiTester $I): void
    {
        $backendOauthResponseTransfer = $I->havePasswordAuthorizationToBackendApi($this->fixtures->getMerchantUserTransfer());
        $I->amBearerAuthenticated($backendOauthResponseTransfer->getAccessToken());

        //Act
        $I->sendJsonApiGet(ServicePointsBackendApiConfig::RESOURCE_SERVICE_POINTS);

        //Assert
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    /**
     * @depends loadFixtures
     */
    public function requestWarehouseUserAssignmentsForMerchantUserForbidden(OauthUserConnectorBackendApiTester $I): void
    {
        $backendOauthResponseTransfer = $I->havePasswordAuthorizationToBackendApi($this->fixtures->getMerchantUserTransfer());
        $I->amBearerAuthenticated($backendOauthResponseTransfer->getAccessToken());

        //Act
        $I->sendJsonApiGet(WarehouseUsersBackendApiConfig::RESOURCE_TYPE_WAREHOUSE_USER_ASSIGNMENTS);

        //Assert
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }
}
