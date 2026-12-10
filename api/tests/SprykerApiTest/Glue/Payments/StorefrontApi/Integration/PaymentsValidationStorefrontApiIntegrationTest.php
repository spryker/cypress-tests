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
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\PaymentsRestApi\PaymentsRestApiConfig;
use SprykerApiTest\Glue\Payments\PaymentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the two nested objects on the payments resource: the payment selection
 * and the quote context, both reached through an `Assert\Valid` cascade and addressed by dotted
 * path.
 *
 * The blank and the malformed scenarios are separate because `Email`, `Country` and `Currency` all
 * skip an empty value — a blank leaf only ever reports `NotBlank`, so the format rules need a
 * well-formed-but-wrong value of their own.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Payments
 * @group StorefrontApi
 * @group Integration
 * @group PaymentsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PaymentsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string URI_PAYMENTS = '/payments';

    protected const string RESOURCE = 'payments';

    protected const string PATH_PAYMENT = 'payment';

    protected const string PATH_QUOTE = 'quote';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_TYPE_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_INVALID_EMAIL = 'This value is not a valid email address.';

    protected const string MESSAGE_INVALID_COUNTRY = 'This value is not a valid country.';

    protected const string MESSAGE_INVALID_CURRENCY = 'This value is not a valid currency.';

    protected const string BLANK = '';

    protected const string MALFORMED_EMAIL = 'not-an-email-address';

    protected const string NON_NUMERIC = 'abc';

    /**
     * Well-formed two-letter codes that no country and no currency carries, so `Country` and
     * `Currency` are reached and fail rather than being skipped as blank.
     */
    protected const string UNKNOWN_COUNTRY_CODE = 'ZZ';

    protected const string UNKNOWN_CURRENCY_CODE = 'ZZZ';

    protected const string CUSTOMER_FIRST_NAME = 'Sonia';

    protected const string CUSTOMER_LAST_NAME = 'Wagner';

    protected const string CUSTOMER_EMAIL = 'sonia@acme.com';

    protected const string COUNTRY_CODE = 'DE';

    protected const string CURRENCY_CODE = 'EUR';

    protected const int PAYMENT_AMOUNT = 1000;

    protected PaymentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'payment.paymentMethodName', 'NotBlank')]
    public function testGivenBlankPaymentSelectionNamesWhenPostAPaymentThenEachOneIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act — the amount stays valid: a value the generated `?int` cannot take collapses the whole
        // object into one unprefixed type error and the sibling rules never run.
        $response = $this->postPayment(
            [
                PaymentTransfer::PAYMENT_PROVIDER_NAME => static::BLANK,
                PaymentTransfer::PAYMENT_METHOD_NAME => static::BLANK,
                PaymentTransfer::AMOUNT => static::PAYMENT_AMOUNT,
            ],
            $this->validQuote(),
        );

        // Assert
        $this->assertNestedViolations($response, static::PATH_PAYMENT, [
            PaymentTransfer::PAYMENT_PROVIDER_NAME => static::MESSAGE_NOT_BLANK,
            PaymentTransfer::PAYMENT_METHOD_NAME => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'payment.amount', 'NotBlank')]
    public function testGivenANullPaymentAmountWhenPostAPaymentThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act — null rather than blank: null assigns to the generated `?int` and reaches NotBlank,
        // where a blank string fails to assign and only ever produces the type error.
        $response = $this->postPayment(
            $this->tester->buildPaymentSelection() + [PaymentTransfer::AMOUNT => null],
            $this->validQuote(),
        );

        // Assert
        $this->assertNestedViolations($response, static::PATH_PAYMENT, [
            PaymentTransfer::AMOUNT => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'payment.amount', 'Type')]
    public function testGivenANonNumericPaymentAmountWhenPostAPaymentThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->postPayment(
            $this->tester->buildPaymentSelection() + [PaymentTransfer::AMOUNT => static::NON_NUMERIC],
            $this->validQuote(),
        );

        // Assert — a leaf whose value cannot be assigned to the generated property is reported
        // without the object's path prefix, unlike every other leaf violation.
        $this->assertUnprefixedNestedViolation($response, PaymentTransfer::AMOUNT, static::MESSAGE_TYPE_NUMERIC);
    }

    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'quote.customer.firstName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'quote.customer.lastName', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'quote.customer.email', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'quote.billingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation(self::RESOURCE, 'quote.currency.code', 'NotBlank')]
    public function testGivenABlankQuoteContextWhenPostAPaymentThenEveryLeafIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->postPayment($this->validPaymentSelection(), [
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME => static::BLANK,
                CustomerTransfer::LAST_NAME => static::BLANK,
                CustomerTransfer::EMAIL => static::BLANK,
            ],
            QuoteTransfer::BILLING_ADDRESS => [AddressTransfer::ISO2_CODE => static::BLANK],
            QuoteTransfer::CURRENCY => [CurrencyTransfer::CODE => static::BLANK],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_QUOTE, [
            'customer.firstName' => static::MESSAGE_NOT_BLANK,
            'customer.lastName' => static::MESSAGE_NOT_BLANK,
            'customer.email' => static::MESSAGE_NOT_BLANK,
            'billingAddress.iso2Code' => static::MESSAGE_NOT_BLANK,
            'currency.code' => static::MESSAGE_NOT_BLANK,
        ]);
    }

    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, 'quote.customer.email', 'Email')]
    #[CoversApiValidation(self::RESOURCE, 'quote.billingAddress.iso2Code', 'Country')]
    #[CoversApiValidation(self::RESOURCE, 'quote.currency.code', 'Currency')]
    public function testGivenAMalformedQuoteContextWhenPostAPaymentThenEveryFormatRuleIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act
        $response = $this->postPayment($this->validPaymentSelection(), [
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME => static::CUSTOMER_FIRST_NAME,
                CustomerTransfer::LAST_NAME => static::CUSTOMER_LAST_NAME,
                CustomerTransfer::EMAIL => static::MALFORMED_EMAIL,
            ],
            QuoteTransfer::BILLING_ADDRESS => [AddressTransfer::ISO2_CODE => static::UNKNOWN_COUNTRY_CODE],
            QuoteTransfer::CURRENCY => [CurrencyTransfer::CODE => static::UNKNOWN_CURRENCY_CODE],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::PATH_QUOTE, [
            'customer.email' => static::MESSAGE_INVALID_EMAIL,
            'billingAddress.iso2Code' => static::MESSAGE_INVALID_COUNTRY,
            'currency.code' => static::MESSAGE_INVALID_CURRENCY,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validPaymentSelection(): array
    {
        return $this->tester->buildPaymentSelection() + [PaymentTransfer::AMOUNT => static::PAYMENT_AMOUNT];
    }

    /**
     * @return array<string, mixed>
     */
    #[CoversApiOperation('POST', self::URI_PAYMENTS, Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation(self::RESOURCE, self::PATH_QUOTE, 'NotBlank')]
    public function testGivenANullQuoteContextWhenPostAPaymentThenTheQuoteItselfIsRejected(): void
    {
        // Arrange
        $this->tester->arrangePaymentMethod();

        // Act — the quote is present and null: an omitted field is caught earlier as a missing
        // field, so the property's own `NotBlank` only runs once the field is there. The
        // `Assert\Valid` cascade says nothing about either case.
        $response = $this->postPaymentAttributes([
            PreOrderPaymentRequestTransfer::PAYMENT => $this->validPaymentSelection(),
            PreOrderPaymentRequestTransfer::QUOTE => null,
        ]);

        // Assert
        $this->assertViolation($response, static::PATH_QUOTE, static::MESSAGE_NOT_BLANK);
    }

    protected function validQuote(): array
    {
        return [
            QuoteTransfer::CUSTOMER => [
                CustomerTransfer::FIRST_NAME => static::CUSTOMER_FIRST_NAME,
                CustomerTransfer::LAST_NAME => static::CUSTOMER_LAST_NAME,
                CustomerTransfer::EMAIL => static::CUSTOMER_EMAIL,
            ],
            QuoteTransfer::BILLING_ADDRESS => [AddressTransfer::ISO2_CODE => static::COUNTRY_CODE],
            QuoteTransfer::CURRENCY => [CurrencyTransfer::CODE => static::CURRENCY_CODE],
        ];
    }

    /**
     * @param array<string, mixed> $paymentSelection
     * @param array<string, mixed> $quote
     */
    protected function postPayment(array $paymentSelection, array $quote): Response
    {
        return $this->postPaymentAttributes([
            PreOrderPaymentRequestTransfer::PAYMENT => $paymentSelection,
            PreOrderPaymentRequestTransfer::QUOTE => $quote,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postPaymentAttributes(array $attributes): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            static::URI_PAYMENTS,
            $this->tester->encodeJsonApiBody(PaymentsRestApiConfig::RESOURCE_TYPE_PAYMENTS, $attributes),
        );
    }
}
