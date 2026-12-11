<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PaymentCustomerRequestTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\GlueJsonApiConvention\GlueJsonApiConventionConfig;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the payment customer lookup: the request crosses the Glue kernel, the
 * in-process Zed request, the Payment method collection lookup and the endpoint resolution, and only
 * the payment service provider's HTTP transport is stubbed.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentCustomersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentCustomersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_PAYMENT_METHOD_NOT_FOUND = 'Payment method not found';

    protected const string RESPONSE_CODE_BAD_REQUEST = '400';

    protected const string RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID = 'Post data missing or invalid.';

    /**
     * Any resource type other than the one the endpoint serves, for the case where the document
     * addresses the wrong resource.
     */
    protected const string FOREIGN_RESOURCE_TYPE = 'wrong-type';

    protected const string EMPTY_REQUEST_BODY = '';

    protected const string URI_PAYMENT_CUSTOMERS = '/payment-customers';

    protected const string CUSTOMER_SALUTATION = 'Ms';

    protected const string CUSTOMER_FIRST_NAME = 'Sonia';

    protected const string CUSTOMER_LAST_NAME = 'Wagner';

    protected const string CUSTOMER_EMAIL = 'sonia@spryker.com';

    protected const string PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID_KEY = 'pspCustomerId';

    protected const string PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID = 'cus_abc123';

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/payment-customers')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConfiguredPaymentMethodWhenPostAPaymentCustomerThenItRespondsCreatedWithTheResolvedCustomer(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();
        $this->tester->stubPaymentServiceProviderResponse([
            PaymentCustomerRequestTransfer::CUSTOMER => $this->buildCustomer(),
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CUSTOMERS,
            $this->encodePaymentCustomerBody($this->buildPaymentServiceProviderData()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES] ?? [];
        $this->assertSame(
            static::CUSTOMER_EMAIL,
            $attributes[PaymentCustomerRequestTransfer::CUSTOMER][CustomerTransfer::EMAIL] ?? null,
        );
        $this->assertResponseAttributes($response, [
            'isSuccessful' => true,
            'customer.salutation' => static::CUSTOMER_SALUTATION,
            'customer.firstName' => static::CUSTOMER_FIRST_NAME,
            'customer.lastName' => static::CUSTOMER_LAST_NAME,
            'customer.email' => static::CUSTOMER_EMAIL,
        ]);
    }

    #[CoversApiOperation('POST', '/payment-customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownPaymentMethodWhenPostAPaymentCustomerThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        // Intentionally no payment method — the Payment method collection lookup returns nothing.

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CUSTOMERS,
            $this->encodePaymentCustomerBody($this->buildPaymentServiceProviderData()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            null,
            static::RESPONSE_DETAIL_PAYMENT_METHOD_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/payment-customers', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('payment-customers', 'customerPaymentServiceProviderData', 'NotBlank')]
    public function testGivenBlankPaymentServiceProviderDataWhenPostAPaymentCustomerThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CUSTOMERS,
            $this->encodePaymentCustomerBody([]),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, PaymentCustomerRequestTransfer::CUSTOMER_PAYMENT_SERVICE_PROVIDER_DATA);
    }

    #[CoversApiOperation('POST', '/payment-customers', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyRequestBodyWhenPostAPaymentCustomerThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', static::URI_PAYMENT_CUSTOMERS, static::EMPTY_REQUEST_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_BAD_REQUEST,
            static::RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/payment-customers', Response::HTTP_BAD_REQUEST)]
    public function testGivenAForeignResourceTypeWhenPostAPaymentCustomerThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CUSTOMERS,
            $this->tester->encodeJsonApiBody(
                static::FOREIGN_RESOURCE_TYPE,
                $this->buildPaymentCustomerAttributes($this->buildPaymentServiceProviderData()),
            ),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            GlueJsonApiConventionConfig::ERROR_MESSAGE_INVALID_REQUEST_BODY_RESOURCE_TYPE,
        );
    }

    /**
     * @param array<string, mixed> $paymentServiceProviderData
     */
    protected function encodePaymentCustomerBody(array $paymentServiceProviderData): string
    {
        return $this->tester->encodeJsonApiBody(
            PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENT_CUSTOMERS,
            $this->buildPaymentCustomerAttributes($paymentServiceProviderData),
        );
    }

    /**
     * @param array<string, mixed> $paymentServiceProviderData
     *
     * @return array<string, mixed>
     */
    protected function buildPaymentCustomerAttributes(array $paymentServiceProviderData): array
    {
        return [
            PaymentCustomerRequestTransfer::CUSTOMER => $this->buildCustomer(),
            PaymentCustomerRequestTransfer::PAYMENT => $this->tester->buildPaymentSelection(),
            PaymentCustomerRequestTransfer::CUSTOMER_PAYMENT_SERVICE_PROVIDER_DATA => $paymentServiceProviderData,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildCustomer(): array
    {
        return [
            CustomerTransfer::SALUTATION => static::CUSTOMER_SALUTATION,
            CustomerTransfer::FIRST_NAME => static::CUSTOMER_FIRST_NAME,
            CustomerTransfer::LAST_NAME => static::CUSTOMER_LAST_NAME,
            CustomerTransfer::EMAIL => static::CUSTOMER_EMAIL,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPaymentServiceProviderData(): array
    {
        return [static::PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID_KEY => static::PAYMENT_SERVICE_PROVIDER_CUSTOMER_ID];
    }
}
