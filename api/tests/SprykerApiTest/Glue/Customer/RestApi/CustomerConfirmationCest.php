<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\RestApi;

use Codeception\Util\HttpCode;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCustomerConfirmationAttributesTransfer;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Glue\RestRequestValidator\RestRequestValidatorConfig;
use SprykerApiTest\Glue\Customer\CustomerApiTester;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group RestApi
 * @group CustomerConfirmationCest
 * Add your own group annotations below this line
 */
class CustomerConfirmationCest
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

        $this->customerTransfer = $I->haveCustomer(
            [
                CustomerTransfer::NEW_PASSWORD => 'change123',
                CustomerTransfer::PASSWORD => 'change123',
                CustomerTransfer::REGISTRATION_KEY => uniqid(),
            ],
        );
    }

    public function requestPostCustomerConfirmationActivatesCustomerProfile(CustomerApiTester $I): void
    {
        $restCustomerConfirmationAttributesTransfer = (new RestCustomerConfirmationAttributesTransfer())
            ->setRegistrationKey($this->customerTransfer->getRegistrationKey());

        $I->sendPost(
            $I->formatUrl(CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION,
                    'attributes' => $restCustomerConfirmationAttributesTransfer->modifiedToArray(true, true),
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
    }

    public function requestPostCustomerConfirmationFailsOnUsedConfirmationCode(CustomerApiTester $I): void
    {
        $confirmationCode = $this->customerTransfer->getRegistrationKey();
        $I->confirmCustomer($this->customerTransfer);

        $restCustomerConfirmationAttributesTransfer = (new RestCustomerConfirmationAttributesTransfer())
            ->setRegistrationKey($confirmationCode);

        $I->sendPost(
            $I->formatUrl(CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION,
                    'attributes' => $restCustomerConfirmationAttributesTransfer->modifiedToArray(true, true),
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(Response::HTTP_UNPROCESSABLE_ENTITY);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->seeResponseErrorsHaveCode(CustomersRestApiConfig::RESPONSE_CODE_CONFIRMATION_CODE_INVALID);
        $I->seeResponseErrorsHaveStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $I->seeResponseErrorsHaveDetail(CustomersRestApiConfig::RESPONSE_MESSAGE_CONFIRMATION_CODE_INVALID);
    }

    public function requestPostCustomerConfirmationFailsOnEmptyConfirmationCode(CustomerApiTester $I): void
    {
        $restCustomerConfirmationAttributesTransfer = (new RestCustomerConfirmationAttributesTransfer())
            ->setRegistrationKey('');

        $I->sendPost(
            $I->formatUrl(CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION),
            [
                'data' => [
                    'type' => CustomersRestApiConfig::RESOURCE_CUSTOMER_CONFIRMATION,
                    'attributes' => $restCustomerConfirmationAttributesTransfer->modifiedToArray(true, true),
                ],
            ],
        );

        // Assert
        $I->seeResponseCodeIs(Response::HTTP_UNPROCESSABLE_ENTITY);
        $I->seeResponseIsJson();

        // TODO: Add OpenAPI schema validation once endpoint is migrated to API Platform and added to schema

        $I->seeResponseErrorsHaveCode(RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID);
        $I->seeResponseErrorsHaveStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $I->seeResponseErrorsHaveDetail('registrationKey => This value should not be blank.');
    }
}
