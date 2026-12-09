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
 * The validation surface of the nested objects on the checkout-data resource, each addressed by its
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
 * @group CheckoutDataValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutDataValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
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

    protected const string ATTRIBUTE_SERVICE_POINTS = 'servicePoints';

    protected const string SERVICE_POINT_KEY_ID = 'idServicePoint';

    protected const string SERVICE_POINT_KEY_ITEMS = 'items';

    protected const string ITEM_GROUP_KEY = 'any-item-group-key';

    protected const string BLANK_VALUE = '';

    protected const int NON_STRING_IDENTIFIER = 1;

    protected const string MESSAGE_FIELD_MISSING = 'This field is missing.';

    protected const string MESSAGE_NOT_STRING = 'This value should be of type string.';

    protected const string ATTRIBUTE_SHIPMENTS = 'shipments';

    protected const string SHIPMENT_KEY_ITEMS = 'items';

    protected const string SHIPMENT_KEY_ID_SHIPMENT_METHOD = 'idShipmentMethod';

    protected const string SHIPMENT_KEY_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string SHIPMENT_KEY_REQUESTED_DELIVERY_DATE = 'requestedDeliveryDate';

    protected const string NON_NUMERIC_SHIPMENT_METHOD = 'abc';

    protected const string MALFORMED_DATE = 'not-a-date';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_NOT_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_NOT_ITERABLE = 'This value should be of type iterable.';

    protected const string MESSAGE_INVALID_DATE = 'This value is not a valid date.';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'idCart', 'NotBlank')]
    public function testGivenABlankCartIdentifierWhenPostCheckoutDataThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([static::ATTRIBUTE_ID_CART => static::ID_CART_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ID_CART);
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'customer.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'customer.email', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'payments.paymentMethodName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'payments.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.city', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'billingAddress.city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('checkout-data', 'shippingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.city', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shippingAddress.city', Rule::LENGTH_MIN)]
    #[CoversApiValidation('checkout-data', 'servicePoints.idServicePoint', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'servicePoints.items', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shipments.items', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shipments.items', 'Type')]
    #[CoversApiValidation('checkout-data', 'shipments.shippingAddress', 'NotBlank')]
    #[CoversApiValidation('checkout-data', 'shipments.requestedDeliveryDate', 'Date')]
    public function testGivenEveryNestedObjectBlankWhenPostCheckoutDataThenEachLeafIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_CUSTOMER => CheckoutValidationPayload::blankCustomer(),
            static::ATTRIBUTE_BILLING_ADDRESS => CheckoutValidationPayload::blankAddress(),
            static::ATTRIBUTE_SHIPPING_ADDRESS => CheckoutValidationPayload::blankAddress(),
            static::ATTRIBUTE_PAYMENTS => CheckoutValidationPayload::blankPayments(),
            static::ATTRIBUTE_SERVICE_POINTS => [[
                static::SERVICE_POINT_KEY_ID => static::BLANK_VALUE,
                static::SERVICE_POINT_KEY_ITEMS => [static::BLANK_VALUE],
            ]],
            static::ATTRIBUTE_SHIPMENTS => [[
                static::SHIPMENT_KEY_ITEMS => [static::BLANK_VALUE, static::NON_STRING_IDENTIFIER],
                static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::BLANK_VALUE,
                static::SHIPMENT_KEY_SHIPPING_ADDRESS => static::BLANK_VALUE,
                static::SHIPMENT_KEY_REQUESTED_DELIVERY_DATE => static::MALFORMED_DATE,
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
        $this->assertNestedViolations($response, static::ATTRIBUTE_SERVICE_POINTS, [
            '0.' . static::SERVICE_POINT_KEY_ID => 'This value should not be blank.',
            '0.' . static::SERVICE_POINT_KEY_ITEMS . '.0' => 'This value should not be blank.',
        ]);
        // Unlike on checkout, the shipment method is optional here, so a blank one fails only its type.
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENTS, [
            '0.' . static::SHIPMENT_KEY_ITEMS . '.0' => static::MESSAGE_NOT_BLANK,
            '0.' . static::SHIPMENT_KEY_ITEMS . '.1' => static::MESSAGE_NOT_STRING,
            '0.' . static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::MESSAGE_NOT_NUMERIC,
            '0.' . static::SHIPMENT_KEY_SHIPPING_ADDRESS => static::MESSAGE_NOT_BLANK,
            '0.' . static::SHIPMENT_KEY_REQUESTED_DELIVERY_DATE => static::MESSAGE_INVALID_DATE,
        ]);
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'customer.email', 'Email')]
    public function testGivenAMalformedCustomerEmailWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([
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

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'shipment.idShipmentMethod', 'NotNull')]
    public function testGivenAShipmentWithoutAMethodWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([
            static::ATTRIBUTE_ID_CART => static::UNKNOWN_CART_UUID,
            static::ATTRIBUTE_PAYMENTS => $this->tester->buildPaymentAttributes(),
            static::ATTRIBUTE_SHIPMENT => ['idShipmentMethod' => null],
        ]);

        // Assert — the schema overrides the NotNull message to match the legacy contract.
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENT, [
            'idShipmentMethod' => 'This field is missing.',
        ]);
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'shipment.idShipmentMethod', 'Type')]
    public function testGivenANonNumericShipmentMethodWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([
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
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAServicePointWithoutAnIdentifierWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutData(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer)
            + [static::ATTRIBUTE_SERVICE_POINTS => [[static::SERVICE_POINT_KEY_ITEMS => [static::ITEM_GROUP_KEY]]]],
        );

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SERVICE_POINTS, [
            '0.' . static::SERVICE_POINT_KEY_ID => static::MESSAGE_FIELD_MISSING,
        ]);
    }

    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'servicePoints.idServicePoint', 'Type')]
    #[CoversApiValidation('checkout-data', 'servicePoints.items', 'Type')]
    public function testGivenNonStringServicePointIdentifiersWhenPostCheckoutDataThenTheyAreRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCheckoutData([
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
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAShipmentWhoseItemsAreNotAListWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        $attributes = $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer);
        $attributes[static::ATTRIBUTE_SHIPMENTS] = [[
            static::SHIPMENT_KEY_ITEMS => static::ITEM_GROUP_KEY,
            static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => $shipmentMethodTransfer->getIdShipmentMethodOrFail(),
        ]];

        // Act
        $response = $this->tester->postCheckoutData($attributes);

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENTS, [
            '0.' . static::SHIPMENT_KEY_ITEMS => static::MESSAGE_NOT_ITERABLE,
        ]);
    }

    /**
     * A real cart, so the request reaches the Glue shipment expanders: without the rule the
     * non-numeric method fails there as a 500.
     */
    #[CoversApiOperation('POST', '/checkout-data', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('checkout-data', 'shipments.idShipmentMethod', 'Type')]
    public function testGivenAShipmentWithANonNumericMethodWhenPostCheckoutDataThenItIsRejected(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        $attributes = $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer);
        $attributes[static::ATTRIBUTE_SHIPMENTS] = [[
            static::SHIPMENT_KEY_ITEMS => [static::ITEM_GROUP_KEY],
            static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::NON_NUMERIC_SHIPMENT_METHOD,
        ]];

        // Act
        $response = $this->tester->postCheckoutData($attributes);

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENTS, [
            '0.' . static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::MESSAGE_NOT_NUMERIC,
        ]);
    }
}
