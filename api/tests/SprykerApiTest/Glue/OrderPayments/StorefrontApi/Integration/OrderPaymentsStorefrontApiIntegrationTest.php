<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\OrderPayments\StorefrontApi\Integration;

use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\GlueJsonApiConvention\GlueJsonApiConventionConfig;
use Spryker\Glue\OrderPaymentsRestApi\OrderPaymentsRestApiConfig;
use SprykerApiTest\Glue\OrderPayments\OrderPaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the order-payments resource: the request crosses the Glue kernel, the
 * in-process Zed request and the real updater plugin stack, so both the success response and the
 * "nothing handled this payment" rejection come from the stack rather than a stubbed processor.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group OrderPayments
 * @group StorefrontApi
 * @group Integration
 * @group OrderPaymentsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class OrderPaymentsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_CODE_BAD_REQUEST = '400';

    protected const string RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID = 'Post data missing or invalid.';

    protected const string PAYMENT_IDENTIFIER = 'pi_3MtwBwLkdIwHu7ix28a3tqPa';

    /**
     * @var array<string, mixed>
     */
    protected const array DATA_PAYLOAD = ['transactionId' => 'tx_abc123'];

    protected const string BLANK_PAYMENT_IDENTIFIER = '';

    /**
     * The property generates as a non-nullable `array $dataPayload = []`, so an explicit null never
     * reaches validation — denormalization rejects it first. An empty array is what `NotBlank` is
     * there to catch.
     *
     * @var array<string, mixed>
     */
    protected const array EMPTY_DATA_PAYLOAD = [];

    protected const string EMPTY_REQUEST_BODY = '';

    protected OrderPaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/order-payments')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnUpdaterHandlingThePaymentWhenPostAnOrderPaymentThenItRespondsCreated(): void
    {
        // Arrange
        $this->tester->arrangeSuccessfulOrderPaymentUpdater();

        // Act
        $response = $this->tester->postOrderPayment(static::PAYMENT_IDENTIFIER, static::DATA_PAYLOAD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            static::PAYMENT_IDENTIFIER,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID] ?? null,
        );
        $this->assertResponseAttributes($response, [
            'paymentIdentifier' => static::PAYMENT_IDENTIFIER,
            'dataPayload' => static::DATA_PAYLOAD,
            'isSuccessful' => true,
        ]);
    }

    #[CoversApiOperation('POST', '/order-payments', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenNoUpdaterHandlingThePaymentWhenPostAnOrderPaymentThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        // Intentionally no updater plugin — the project registers none, so the stack rejects the update.

        // Act
        $response = $this->tester->postOrderPayment(static::PAYMENT_IDENTIFIER, static::DATA_PAYLOAD);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            OrderPaymentsRestApiConfig::RESPONSE_CODE_ORDER_PAYMENT_IS_NOT_UPDATED,
            OrderPaymentsRestApiConfig::RESPONSE_MESSAGE_ORDER_PAYMENT_IS_NOT_UPDATED,
        );
    }

    #[CoversApiOperation('POST', '/order-payments', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('order-payments', 'paymentIdentifier', 'NotBlank')]
    public function testGivenABlankPaymentIdentifierWhenPostAnOrderPaymentThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->postOrderPayment(static::BLANK_PAYMENT_IDENTIFIER, static::DATA_PAYLOAD);

        // Assert
        $this->assertValidationFailedForAttribute($response, UpdateOrderPaymentRequestTransfer::PAYMENT_IDENTIFIER);
    }

    #[CoversApiOperation('POST', '/order-payments', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('order-payments', 'dataPayload', 'NotBlank')]
    public function testGivenAnEmptyDataPayloadWhenPostAnOrderPaymentThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->postOrderPayment(static::PAYMENT_IDENTIFIER, static::EMPTY_DATA_PAYLOAD);

        // Assert
        $this->assertValidationFailedForAttribute($response, UpdateOrderPaymentRequestTransfer::DATA_PAYLOAD);
    }

    #[CoversApiOperation('POST', '/order-payments', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyRequestBodyWhenPostAnOrderPaymentThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postOrderPaymentWithRawBody(static::EMPTY_REQUEST_BODY);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            static::RESPONSE_CODE_BAD_REQUEST,
            static::RESPONSE_DETAIL_POST_DATA_MISSING_OR_INVALID,
        );
    }

    #[CoversApiOperation('POST', '/order-payments', Response::HTTP_BAD_REQUEST)]
    public function testGivenAForeignResourceTypeWhenPostAnOrderPaymentThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->postOrderPaymentAsForeignResource(static::PAYMENT_IDENTIFIER, static::DATA_PAYLOAD);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            GlueJsonApiConventionConfig::ERROR_MESSAGE_INVALID_REQUEST_BODY_RESOURCE_TYPE,
        );
    }
}
