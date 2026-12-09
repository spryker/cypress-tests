<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutValidationPayload;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the nested objects on the checkout resource, each addressed by its
 * dotted path.
 *
 * The rules guard different leaves and none short-circuits another, so one blanket payload fires
 * almost all of them. The three that need a value that payload cannot carry at the same time — a
 * well-formed-but-wrong email, and the shipment method's presence and type rules — get their own
 * scenarios.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string ATTRIBUTE_ID_CART = 'idCart';

    protected const string ATTRIBUTE_PAYMENTS = 'payments';

    protected const string ATTRIBUTE_SHIPMENT = 'shipment';

    protected const string ATTRIBUTE_BILLING_ADDRESS = 'billingAddress';

    protected const string ATTRIBUTE_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string ATTRIBUTE_CUSTOMER = 'customer';

    protected const string UNKNOWN_CART_UUID = '11111111-2222-3333-4444-555555555555';

    protected const string ID_CART_BLANK = '';

    /**
     * @var array<mixed>
     */
    protected const array PAYMENTS_BLANK = [];

    protected const string MALFORMED_DATE = 'not-a-date';

    protected const string MESSAGE_INVALID_DATE = 'This value is not a valid date.';

    protected const string ATTRIBUTE_SERVICE_POINTS = 'servicePoints';

    protected const string SERVICE_POINT_KEY_ID = 'idServicePoint';

    protected const string SERVICE_POINT_KEY_ITEMS = 'items';

    protected const string ITEM_GROUP_KEY = 'any-item-group-key';

    protected const string BLANK_VALUE = '';

    protected const int NON_STRING_IDENTIFIER = 1;

    protected const string MESSAGE_FIELD_MISSING = 'This field is missing.';

    protected const string MESSAGE_NOT_STRING = 'This value should be of type string.';

    protected const string MESSAGE_NOT_ITERABLE = 'This value should be of type iterable.';

    protected const string ATTRIBUTE_SHIPMENTS = 'shipments';

    protected const string SHIPMENT_KEY_ITEMS = 'items';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'idCart', 'NotBlank')]
    public function testGivenABlankCartIdentifierWhenPostCheckoutThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::ID_CART_BLANK,
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ID_CART);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'payments', 'NotBlank')]
    public function testGivenNoPaymentsWhenPostCheckoutThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_PAYMENTS => static::PAYMENTS_BLANK,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_PAYMENTS);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'customer.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout', 'customer.email', 'NotBlank')]
    #[CoversApiValidation('checkout', 'payments.paymentMethodName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'payments.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.city', 'NotBlank')]
    #[CoversApiValidation('checkout', 'billingAddress.city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('checkout', 'shippingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.city', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shippingAddress.city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('checkout', 'shipments.items', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shipments.items', 'Type')]
    #[CoversApiValidation('checkout', 'shipments.idShipmentMethod', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shipments.idShipmentMethod', 'Type')]
    #[CoversApiValidation('checkout', 'shipments.shippingAddress', 'NotBlank')]
    #[CoversApiValidation('checkout', 'shipments.requestedDeliveryDate', 'Date')]
    #[CoversApiValidation('checkout', 'servicePoints.idServicePoint', 'NotBlank')]
    #[CoversApiValidation('checkout', 'servicePoints.items', 'NotBlank')]
    public function testGivenEveryNestedObjectBlankWhenPostCheckoutThenEachLeafIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_CUSTOMER => CheckoutValidationPayload::blankCustomer(),
            static::ATTRIBUTE_BILLING_ADDRESS => CheckoutValidationPayload::blankAddress(),
            static::ATTRIBUTE_SHIPPING_ADDRESS => CheckoutValidationPayload::blankAddress(),
            static::ATTRIBUTE_PAYMENTS => CheckoutValidationPayload::blankPayments(),
            'shipments' => [[
                'items' => [static::BLANK_VALUE, static::NON_STRING_IDENTIFIER],
                'idShipmentMethod' => '',
                'shippingAddress' => '',
                'requestedDeliveryDate' => static::MALFORMED_DATE,
            ]],
            static::ATTRIBUTE_SERVICE_POINTS => [[
                static::SERVICE_POINT_KEY_ID => static::BLANK_VALUE,
                static::SERVICE_POINT_KEY_ITEMS => [static::BLANK_VALUE],
            ]],
        ]);

        // Assert — a blank email reaches NotBlank; the Email rule skips an empty value.
        $this->assertNestedViolations($response, 'customer', [
            'salutation' => 'This value should not be blank.',
            'email' => 'Email is invalid.',
        ]);
        $this->assertNestedViolations($response, 'billingAddress', CheckoutValidationPayload::expectedBlankAddressViolations());
        $this->assertNestedViolations($response, 'shippingAddress', CheckoutValidationPayload::expectedBlankAddressViolations());
        $this->assertNestedViolations($response, 'payments', [
            '0.' . 'paymentMethodName' => 'This value should not be blank.',
            '0.' . 'paymentProviderName' => 'This value should not be blank.',
        ]);

        $this->assertNestedViolations($response, 'shipments', [
            '0.items.0' => 'This value should not be blank.',
            '0.items.1' => static::MESSAGE_NOT_STRING,
            '0.idShipmentMethod' => ['This value should not be blank.', 'This value should be of type numeric.'],
            '0.shippingAddress' => 'This value should not be blank.',
            '0.requestedDeliveryDate' => static::MESSAGE_INVALID_DATE,
        ]);
        $this->assertNestedViolations($response, static::ATTRIBUTE_SERVICE_POINTS, [
            '0.' . static::SERVICE_POINT_KEY_ID => 'This value should not be blank.',
            '0.' . static::SERVICE_POINT_KEY_ITEMS . '.0' => 'This value should not be blank.',
        ]);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'customer.email', 'Email')]
    public function testGivenAMalformedCustomerEmailWhenPostCheckoutThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_CUSTOMER => [
                'salutation' => 'Ms',
                'email' => 'not-an-email-address',
            ],
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
        ]);

        // Assert
        $this->assertNestedViolations($response, 'customer', [
            'email' => 'Email is invalid.',
        ]);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'shipment.idShipmentMethod', 'NotNull')]
    public function testGivenAShipmentWithoutAMethodWhenPostCheckoutThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
            static::ATTRIBUTE_SHIPMENT => ['idShipmentMethod' => null],
        ]);

        // Assert — the schema overrides the NotNull message to match the legacy contract.
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENT, [
            'idShipmentMethod' => 'This field is missing.',
        ]);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'shipment.idShipmentMethod', 'Type')]
    public function testGivenANonNumericShipmentMethodWhenPostCheckoutThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
            static::ATTRIBUTE_SHIPMENT => ['idShipmentMethod' => 'abc'],
        ]);

        // Assert — a leaf whose value cannot be assigned to the generated property is reported
        // without the object's path prefix, unlike every other leaf violation.
        $this->assertUnprefixedNestedViolation($response, 'idShipmentMethod', 'This value should be of type numeric.');
    }

    /**
     * A real cart, so the request reaches the Zed quote mapper that reads the identifier: without the
     * rule the missing identifier fails there as a 500.
     */
    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAServicePointWithoutAnIdentifierWhenPostCheckoutThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();
        $this->tester->arrangePlaceableInvoicePaymentMethod();

        // Act
        $response = $this->tester->postCheckout(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer)
            + [static::ATTRIBUTE_SERVICE_POINTS => [[static::SERVICE_POINT_KEY_ITEMS => [static::ITEM_GROUP_KEY]]]],
        );

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SERVICE_POINTS, [
            '0.' . static::SERVICE_POINT_KEY_ID => static::MESSAGE_FIELD_MISSING,
        ]);
    }

    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout', 'servicePoints.idServicePoint', 'Type')]
    #[CoversApiValidation('checkout', 'servicePoints.items', 'Type')]
    public function testGivenNonStringServicePointIdentifiersWhenPostCheckoutThenTheyAreRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckout([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
            static::ATTRIBUTE_SERVICE_POINTS => [[
                static::SERVICE_POINT_KEY_ID => static::NON_STRING_IDENTIFIER,
                static::SERVICE_POINT_KEY_ITEMS => [static::NON_STRING_IDENTIFIER],
            ]],
        ]);

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SERVICE_POINTS, [
            '0.' . static::SERVICE_POINT_KEY_ID => static::MESSAGE_NOT_STRING,
            '0.' . static::SERVICE_POINT_KEY_ITEMS . '.0' => static::MESSAGE_NOT_STRING,
        ]);
    }

    /**
     * A real cart, so the request reaches the Glue shipment expanders: without the rule an item list
     * that is not a list fails there as a 500.
     */
    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAShipmentWhoseItemsAreNotAListWhenPostCheckoutThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        $attributes = $this->tester->buildSplitShipmentCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer, static::ITEM_GROUP_KEY);
        $attributes[static::ATTRIBUTE_SHIPMENTS][0][static::SHIPMENT_KEY_ITEMS] = static::ITEM_GROUP_KEY;

        // Act
        $response = $this->tester->postCheckout($attributes);

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENTS, [
            '0.' . static::SHIPMENT_KEY_ITEMS => static::MESSAGE_NOT_ITERABLE,
        ]);
    }
}
