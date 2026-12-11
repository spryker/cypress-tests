<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\RestApi;

use Codeception\Util\HttpCode;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use SprykerApiTest\Glue\Customer\CustomerApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group RestApi
 * @group CustomerAddressesRestApiCest
 * Add your own group annotations below this line
 */
class CustomerAddressesRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\Customer\RestApi\CustomerRestApiFixtures
     */
    protected $fixtures;

    /**
     * @var \Generated\Shared\Transfer\CustomerTransfer
     */
    protected $customerTransfer;

    public function _before(CustomerApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\Customer\RestApi\CustomerRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(CustomerRestApiFixtures::class);

        $this->fixtures = $fixtures;

        // Arrange
        $this->customerTransfer = $I->haveCustomer(
            [
                CustomerTransfer::NEW_PASSWORD => 'change123',
                CustomerTransfer::PASSWORD => 'change123',
            ],
        );
        $I->confirmCustomer($this->customerTransfer);

        $oauthResponseTransfer = $I->haveAuthorizationToGlue($this->customerTransfer);
        $I->amBearerAuthenticated($oauthResponseTransfer->getAccessToken());
    }

    public function requestGetCustomerAddresses(CustomerApiTester $I): void
    {
        // Act
        $I->sendGet(
            $I->formatUrl(
                '{resourceCustomers}/{customerReference}/addresses',
                [
                    'resourceCustomers' => CustomersRestApiConfig::RESOURCE_CUSTOMERS,
                    'customerReference' => $this->customerTransfer->getCustomerReference(),
                ],
            ),
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }

    public function requestGetCustomerAddressesForbidden(CustomerApiTester $I): void
    {
        // Act
        $I->sendGet(
            $I->formatUrl(
                '{resourceCustomers}/{customerReference}/addresses',
                [
                    'resourceCustomers' => CustomersRestApiConfig::RESOURCE_CUSTOMERS,
                    'customerReference' => 'wrongCustomerReference',
                ],
            ),
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema
    }
}
