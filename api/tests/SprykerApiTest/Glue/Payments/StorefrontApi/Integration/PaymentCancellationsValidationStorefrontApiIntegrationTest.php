<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\StorefrontApi\Integration;

use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PreOrderPaymentRequestTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the two nested objects on the payment-cancellations resource: the
 * payment selection naming the method to cancel through, and the provider payload carrying the
 * transaction to cancel. Both are reached through an `Assert\Valid` cascade and addressed by
 * dotted path.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentCancellationsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentCancellationsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string URI_PAYMENT_CANCELLATIONS = '/payment-cancellations';

    protected const string RESOURCE = 'payment-cancellations';

    protected const string PATH_PAYMENT = 'payment';

    protected const string PATH_PRE_ORDER_PAYMENT_DATA = 'preOrderPaymentData';

    protected const string LEAF_TRANSACTION_ID = 'transactionId';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string BLANK = '';

    protected const string TRANSACTION_ID = 'tx_abc123';

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', self::URI_PAYMENT_CANCELLATIONS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentMethodName', 'NotBlank')]
    public function testGivenBlankPaymentSelectionNamesWhenPostACancellationThenEachOneIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->postCancellation(
            [
                PaymentTransfer::PAYMENT_PROVIDER_NAME => static::BLANK,
                PaymentTransfer::PAYMENT_METHOD_NAME => static::BLANK,
            ],
            [static::LEAF_TRANSACTION_ID => static::TRANSACTION_ID],
        );

        // Assert
        $this->assertNestedViolations($response, static::PATH_PAYMENT, [
            PaymentTransfer::PAYMENT_PROVIDER_NAME => static::MESSAGE_NOT_BLANK,
            PaymentTransfer::PAYMENT_METHOD_NAME => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_PAYMENT_CANCELLATIONS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'preOrderPaymentData.transactionId', 'NotBlank')]
    public function testGivenABlankTransactionIdWhenPostACancellationThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->postCancellation(
            $this->tester->buildPaymentSelection(),
            [static::LEAF_TRANSACTION_ID => static::BLANK],
        );

        // Assert
        $this->assertNestedViolations($response, static::PATH_PRE_ORDER_PAYMENT_DATA, [
            static::LEAF_TRANSACTION_ID => static::MESSAGE_NOT_BLANK,
        ]);
    }

    /**
     * @param array<string, mixed> $paymentSelection
     * @param array<string, mixed> $preOrderPaymentData
     */
    protected function postCancellation(array $paymentSelection, array $preOrderPaymentData): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENT_CANCELLATIONS,
            $this->tester->encodeJsonApiBody(PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENT_CANCELLATIONS, [
                PreOrderPaymentRequestTransfer::PAYMENT => $paymentSelection,
                PreOrderPaymentRequestTransfer::PRE_ORDER_PAYMENT_DATA => $preOrderPaymentData,
            ]),
        );
    }
}
