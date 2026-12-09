<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout;

/**
 * The malformed checkout payloads and the violations each produces, shared by the checkout and
 * checkout-data suites, whose rule sets are identical apart from the `shipments` collection that
 * only checkout carries.
 *
 * A static table rather than a Codeception helper: it arranges nothing and sends nothing, so a
 * module registration would buy the suites a lifecycle they have no use for.
 *
 * `customer`, `billingAddress`, `shippingAddress` and `shipment` are generated value objects reached
 * through an `Assert\Valid` cascade; `payments` and `shipments` are plain arrays carrying their rules
 * as an inline `All`/`Collection`, so their violations come back indexed.
 *
 * The shipment is never part of the blanket payload: `idShipmentMethod` is typed, and a value it
 * cannot take collapses the whole request into one unprefixed type error, so the sibling rules never
 * run. It gets its own scenarios instead.
 */
final class CheckoutValidationPayload
{
    private const string BLANK = '';

    private const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    private const string MESSAGE_CITY_TOO_SHORT = 'This value is too short. It should have 3 characters or more.';

    /**
     * @return array<string, mixed>
     */
    public static function blankAddress(): array
    {
        return [
            'salutation' => static::BLANK,
            'firstName' => static::BLANK,
            'lastName' => static::BLANK,
            'address1' => static::BLANK,
            'address2' => static::BLANK,
            'zipCode' => static::BLANK,
            'city' => static::BLANK,
            'iso2Code' => static::BLANK,
        ];
    }

    /**
     * A blank city trips its length rule as well as `NotBlank`, so both are asserted here.
     *
     * @return array<string, array<string>>
     */
    public static function expectedBlankAddressViolations(): array
    {
        return [
            'salutation' => [static::MESSAGE_NOT_BLANK],
            'firstName' => [static::MESSAGE_NOT_BLANK],
            'lastName' => [static::MESSAGE_NOT_BLANK],
            'address1' => [static::MESSAGE_NOT_BLANK],
            'address2' => [static::MESSAGE_NOT_BLANK],
            'zipCode' => [static::MESSAGE_NOT_BLANK],
            'city' => [static::MESSAGE_NOT_BLANK, static::MESSAGE_CITY_TOO_SHORT],
            'iso2Code' => [static::MESSAGE_NOT_BLANK],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function blankCustomer(): array
    {
        return ['salutation' => static::BLANK, 'email' => static::BLANK];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function blankPayments(): array
    {
        return [[
            'paymentMethodName' => static::BLANK,
            'paymentProviderName' => static::BLANK,
        ]];
    }
}
