<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\RestApi;

use Codeception\Util\HttpCode;
use Spryker\Glue\AuthRestApi\AuthRestApiConfig;
use SprykerApiTest\Glue\Auth\AuthRestApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Auth
 * @group RestApi
 * @group AccessTokensForCompanyUserRestApiCest
 * Add your own group annotations below this line
 */
class AccessTokensForCompanyUserRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\Auth\RestApi\AccessTokensForCompanyUserRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(AuthRestApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\Auth\RestApi\AccessTokensForCompanyUserRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(AccessTokensForCompanyUserRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForExistingCustomerWithoutCompanyUser(AuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AuthRestApiConfig::RESOURCE_ACCESS_TOKENS, [
            'data' => [
                'type' => AuthRestApiConfig::RESOURCE_ACCESS_TOKENS,
                'attributes' => [
                    'username' => $this->fixtures->getCustomerTransferWithoutCompanyUser()->getEmail(),
                    'password' => AccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->seeIdCompanyUserIsNull();
        $I->seeResponseHasRefreshToken();
        $I->seeResponseHasAccessToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForExistingCustomerWithCompanyUser(AuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AuthRestApiConfig::RESOURCE_ACCESS_TOKENS, [
            'data' => [
                'type' => AuthRestApiConfig::RESOURCE_ACCESS_TOKENS,
                'attributes' => [
                    'username' => $this->fixtures->getCustomerTransferWithCompanyUser()->getEmail(),
                    'password' => AccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->seeIdCompanyUserEquals($this->fixtures->getCompanyUserTransfer()->getUuid());
        $I->seeResponseHasRefreshToken();
        $I->seeResponseHasAccessToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForCustomerWithTwoCompanyUserWithoutDefaultOne(AuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AuthRestApiConfig::RESOURCE_ACCESS_TOKENS, [
            'data' => [
                'type' => AuthRestApiConfig::RESOURCE_ACCESS_TOKENS,
                'attributes' => [
                    'username' => $this->fixtures->getCustomerTransferWithTwoCompanyUsersWithoutDefaultOne()->getEmail(),
                    'password' => AccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->seeIdCompanyUserIsNull();
        $I->seeResponseHasRefreshToken();
        $I->seeResponseHasAccessToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    /**
     * @depends loadFixtures
     */
    public function requestAccessTokenForCustomerWithTwoCompanyUserWithDefaultOne(AuthRestApiTester $I): void
    {
        //Act
        $I->sendPOST(AuthRestApiConfig::RESOURCE_ACCESS_TOKENS, [
            'data' => [
                'type' => AuthRestApiConfig::RESOURCE_ACCESS_TOKENS,
                'attributes' => [
                    'username' => $this->fixtures->getCustomerTransferWithTwoCompanyUsersWithDefaultOne()->getEmail(),
                    'password' => AccessTokensRestApiFixtures::TEST_PASSWORD,
                ],
            ],
        ]);

        //Assert
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->seeIdCompanyUserEquals($this->fixtures->getDefaultCompanyUserTransfer()->getUuid());
        $I->seeResponseHasRefreshToken();
        $I->seeResponseHasAccessToken();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }
}
