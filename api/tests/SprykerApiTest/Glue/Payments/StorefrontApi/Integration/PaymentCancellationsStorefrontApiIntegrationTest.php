<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Generated\Shared\Transfer\PreOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\PreOrderPaymentResponseTransfer;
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
 * Full-layer integration for pre-order payment cancellation: the request crosses the Glue kernel,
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
 * @group PaymentCancellationsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentCancellationsStorefrontApiIntegrationTest extends StorefrontApiTestCase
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

    protected const string URI_PAYMENT_CANCELLATIONS = '/payment-cancellations';

    protected const string TRANSACTION_ID = 'tx_abc123';

    protected const string ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY = 'transactionId';

    protected const string ATTRIBUTE_IS_SUCCESSFUL = 'isSuccessful';

    protected const string BLANK_TRANSACTION_ID = '';

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/payment-cancellations')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAConfiguredPaymentMethodWhenPostAPaymentCancellationThenItRespondsCreated(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();
        $this->tester->stubPaymentServiceProviderResponse([PreOrderPaymentResponseTransfer::IS_SUCCESSFUL => true]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CANCELLATIONS,
            $this->encodeCancellationBody(static::TRANSACTION_ID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue(
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_SUCCESSFUL] ?? false,
        );
        $this->assertResponseAttributes($response, ['isSuccessful' => true]);
    }

    #[CoversApiOperation('POST', '/payment-cancellations', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownPaymentMethodWhenPostAPaymentCancellationThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        // Intentionally no payment method — the Payment repository cannot resolve the selection.

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CANCELLATIONS,
            $this->encodeCancellationBody(static::TRANSACTION_ID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            null,
            static::RESPONSE_DETAIL_PAYMENT_METHOD_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/payment-cancellations', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenABlankTransactionIdWhenPostAPaymentCancellationThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CANCELLATIONS,
            $this->encodeCancellationBody(static::BLANK_TRANSACTION_ID),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY);
    }

    #[CoversApiOperation('POST', '/payment-cancellations', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyRequestBodyWhenPostAPaymentCancellationThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', static::URI_PAYMENT_CANCELLATIONS, static::EMPTY_REQUEST_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_BAD_REQUEST,
            static::RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/payment-cancellations', Response::HTTP_BAD_REQUEST)]
    public function testGivenAForeignResourceTypeWhenPostAPaymentCancellationThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CANCELLATIONS,
            $this->tester->encodeJsonApiBody(static::FOREIGN_RESOURCE_TYPE, $this->buildCancellationAttributes(static::TRANSACTION_ID)),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            GlueJsonApiConventionConfig::ERROR_MESSAGE_INVALID_REQUEST_BODY_RESOURCE_TYPE,
        );
    }

    protected function encodeCancellationBody(string $transactionId): string
    {
        return $this->tester->encodeJsonApiBody(
            PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENT_CANCELLATIONS,
            $this->buildCancellationAttributes($transactionId),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildCancellationAttributes(string $transactionId): array
    {
        return [
            PreOrderPaymentRequestTransfer::PAYMENT => $this->tester->buildPaymentSelection(),
            PreOrderPaymentRequestTransfer::PRE_ORDER_PAYMENT_DATA => [
                static::ATTRIBUTE_PRE_ORDER_PAYMENT_DATA_KEY => $transactionId,
            ],
        ];
    }
}
