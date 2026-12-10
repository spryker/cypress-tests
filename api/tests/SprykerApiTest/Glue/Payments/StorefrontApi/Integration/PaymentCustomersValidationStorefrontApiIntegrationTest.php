<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PaymentCustomerRequestTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the nested payment selection on the payment-customers resource, reached
 * through an `Assert\Valid` cascade and addressed by dotted path. The resource's own
 * `customerPaymentServiceProviderData` rule is covered by
 * {@see PaymentCustomersStorefrontApiIntegrationTest}.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentCustomersValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentCustomersValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string URI_PAYMENT_CUSTOMERS = '/payment-customers';

    protected const string RESOURCE = 'payment-customers';

    protected const string PATH_PAYMENT = 'payment';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string BLANK = '';

    protected const string CUSTOMER_FIRST_NAME = 'Sonia';

    protected const string CUSTOMER_LAST_NAME = 'Wagner';

    protected const string CUSTOMER_EMAIL = 'sonia@spryker.com';

    protected const string PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID_KEY = 'pspCustomerId';

    protected const string PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID = 'cus_abc123';

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', self::URI_PAYMENT_CUSTOMERS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentMethodName', 'NotBlank')]
    public function testGivenBlankPaymentSelectionNamesWhenPostAPaymentCustomerThenEachOneIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CUSTOMERS,
            $this->tester->encodeJsonApiBody(PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENT_CUSTOMERS, [
                PaymentCustomerRequestTransfer::CUSTOMER => [
                    CustomerTransfer::FIRST_NAME => static::CUSTOMER_FIRST_NAME,
                    CustomerTransfer::LAST_NAME => static::CUSTOMER_LAST_NAME,
                    CustomerTransfer::EMAIL => static::CUSTOMER_EMAIL,
                ],
                PaymentCustomerRequestTransfer::PAYMENT => [
                    PaymentTransfer::PAYMENT_PROVIDER_NAME => static::BLANK,
                    PaymentTransfer::PAYMENT_METHOD_NAME => static::BLANK,
                ],
                PaymentCustomerRequestTransfer::CUSTOMER_PAYMENT_SERVICE_PROVIDER_DATA => [
                    static::PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID_KEY => static::PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID,
                ],
            ]),
        );

        // Assert
        $this->assertNestedViolations($response, static::PATH_PAYMENT, [
            PaymentTransfer::PAYMENT_PROVIDER_NAME => static::MESSAGE_NOT_BLANK,
            PaymentTransfer::PAYMENT_METHOD_NAME => static::MESSAGE_NOT_BLANK,
        ]);
    }
}
