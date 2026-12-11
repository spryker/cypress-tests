<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PreOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\PreOrderPaymentResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\GlueJsonApiConvention\GlueJsonApiConventionConfig;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for pre-order payment initialization: the request crosses the Glue kernel,
 * the in-process Zed request, the Payment repository and the endpoint resolution, and only the
 * payment service provider's HTTP transport is stubbed.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentsStorefrontApiIntegrationTest extends StorefrontApiTestCase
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

    protected const string URI_PAYMENTS = '/payments';

    protected const int PAYMENT_AMOUNT = 1000;

    protected const string TRANSACTION_ID = 'tx_abc123';

    protected const string ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY = 'transactionId';

    protected const string CUSTOMER_FIRST_NAME = 'Sonia';

    protected const string CUSTOMER_LAST_NAME = 'Wagner';

    protected const string CUSTOMER_EMAIL = 'sonia@spryker.com';

    protected const string BILLING_COUNTRY_CODE = 'DE';

    protected const string CURRENCY_CODE = 'EUR';

    /**
     * @uses \Spryker\Zed\Payment\PaymentConfig::getQuoteFieldsForForeignPayment()
     */
    protected const string PROVIDER_REQUEST_KEY_ORDER_DATA = 'orderData';

    /**
     * @uses \Spryker\Zed\Payment\PaymentConfig::getQuoteFieldsForForeignPayment()
     */
    protected const string PROVIDER_REQUEST_KEY_CUSTOMER_EMAIL = 'customerEmail';

    /**
     * @uses \Spryker\Zed\Payment\PaymentConfig::getQuoteFieldsForForeignPayment()
     */
    protected const string PROVIDER_REQUEST_KEY_COUNTRY_CODE = 'countryCode';

    /**
     * @uses \Spryker\Zed\Payment\PaymentConfig::getQuoteFieldsForForeignPayment()
     */
    protected const string PROVIDER_REQUEST_KEY_CURRENCY_CODE = 'currencyCode';

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/payments')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConfiguredPaymentMethodWhenPostAPaymentThenItRespondsCreatedWithTheProviderPayload(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();
        $this->tester->stubPaymentServiceProviderResponse([
            PreOrderPaymentResponseTransfer::IS_SUCCESSFUL => true,
            PreOrderPaymentResponseTransfer::PRE_ORDER_PAYMENT_DATA => [static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => static::TRANSACTION_ID],
        ]);

        // Act
        $response = $this->tester->handleApiRequest('POST', static::URI_PAYMENTS, $this->encodePaymentBody());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            [static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => static::TRANSACTION_ID],
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][PreOrderPaymentResponseTransfer::PRE_ORDER_PAYMENT_DATA] ?? null,
        );
        $this->assertResponseAttributes($response, [
            'isSuccessful' => true,
            'preOrderPaymentData' => [static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => static::TRANSACTION_ID],
        ]);
    }

    #[CoversApiOperation('POST', '/payments')]
    #[CoversApiRequestAttributes]
    public function testGivenACompleteQuoteContextWhenPostAPaymentThenItRespondsCreatedAndForwardsTheContextToTheProvider(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();
        $this->tester->stubPaymentServiceProviderResponse([
            PreOrderPaymentResponseTransfer::IS_SUCCESSFUL => true,
            PreOrderPaymentResponseTransfer::PRE_ORDER_PAYMENT_DATA => [static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => static::TRANSACTION_ID],
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENTS,
            $this->tester->encodeJsonApiBody(PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENTS, $this->buildPaymentAttributesWithQuoteContext()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributes($response, [
            'isSuccessful' => true,
            'preOrderPaymentData' => [static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => static::TRANSACTION_ID],
        ]);

        $orderData = $this->tester->getLastPaymentServiceProviderRequestBody()[static::PROVIDER_REQUEST_KEY_ORDER_DATA] ?? [];
        $this->assertSame(static::CUSTOMER_EMAIL, $orderData[static::PROVIDER_REQUEST_KEY_CUSTOMER_EMAIL] ?? null);
        $this->assertSame(static::BILLING_COUNTRY_CODE, $orderData[static::PROVIDER_REQUEST_KEY_COUNTRY_CODE] ?? null);
        $this->assertSame(static::CURRENCY_CODE, $orderData[static::PROVIDER_REQUEST_KEY_CURRENCY_CODE] ?? null);
    }

    #[CoversApiOperation('POST', '/payments', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownPaymentMethodWhenPostAPaymentThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        // Intentionally no payment method — the Payment repository cannot resolve the selection.

        // Act
        $response = $this->tester->handleApiRequest('POST', static::URI_PAYMENTS, $this->encodePaymentBody());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            null,
            static::RESPONSE_DETAIL_PAYMENT_METHOD_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/payments', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyRequestBodyWhenPostAPaymentThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', static::URI_PAYMENTS, static::EMPTY_REQUEST_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_BAD_REQUEST,
            static::RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/payments', Response::HTTP_BAD_REQUEST)]
    public function testGivenAForeignResourceTypeWhenPostAPaymentThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENTS,
            $this->tester->encodeJsonApiBody(static::FOREIGN_RESOURCE_TYPE, $this->buildPaymentAttributes()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            GlueJsonApiConventionConfig::ERROR_MESSAGE_INVALID_REQUEST_BODY_RESOURCE_TYPE,
        );
    }

    protected function encodePaymentBody(): string
    {
        return $this->tester->encodeJsonApiBody(PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENTS, $this->buildPaymentAttributes());
    }

    /**
     * An empty quote, which the resource accepts because every leaf rule sits behind the
     * `Assert\Valid` cascade on a sub-object that is absent here. Sending the sub-objects is what
     * activates those rules, and
     * {@see PaymentsValidationStorefrontApiIntegrationTest} covers them that way.
     *
     * @return array<string, mixed>
     */
    protected function buildPaymentAttributes(): array
    {
        return [
            PreOrderPaymentRequestTransfer::PAYMENT => $this->tester->buildPaymentSelection() + [
                PaymentTransfer::AMOUNT => static::PAYMENT_AMOUNT,
            ],
            PreOrderPaymentRequestTransfer::QUOTE => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPaymentAttributesWithQuoteContext(): array
    {
        return [
            PreOrderPaymentRequestTransfer::PAYMENT => $this->tester->buildPaymentSelection() + [
                PaymentTransfer::AMOUNT => static::PAYMENT_AMOUNT,
            ],
            PreOrderPaymentRequestTransfer::QUOTE => [
                QuoteTransfer::CUSTOMER => [
                    CustomerTransfer::FIRST_NAME => static::CUSTOMER_FIRST_NAME,
                    CustomerTransfer::LAST_NAME => static::CUSTOMER_LAST_NAME,
                    CustomerTransfer::EMAIL => static::CUSTOMER_EMAIL,
                ],
                QuoteTransfer::BILLING_ADDRESS => [
                    AddressTransfer::ISO2_CODE => static::BILLING_COUNTRY_CODE,
                ],
                QuoteTransfer::CURRENCY => [
                    CurrencyTransfer::CODE => static::CURRENCY_CODE,
                ],
            ],
        ];
    }
}
