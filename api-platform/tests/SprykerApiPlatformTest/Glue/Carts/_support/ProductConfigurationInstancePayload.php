<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts;

/**
 * The malformed `productConfigurationInstance` payloads and the violations each produces, shared by
 * the cart-item and guest-cart-item validation suites.
 *
 * A static table rather than a Codeception helper: it arranges nothing and sends nothing, so a
 * module registration would buy the suites a lifecycle they have no use for.
 *
 * On these resources the property is declared `mixed` and carries its whole rule set as one inline
 * `Assert\Collection`, rather than cascading into a generated value object the way wishlist-items
 * and shopping-list-items do. Violations therefore come back on plain dotted paths, and a leaf that
 * cannot be assigned reports against its own path instead of collapsing the object.
 *
 * Every scenario omits the SKU. A legacy Glue request-validator plugin
 * ({@see \Spryker\Glue\ProductConfigurationsRestApi\Processor\Validator\CartItemProductConfigurationRestRequestValidator})
 * runs on the request event, before API Platform validation, and answers 422 on its own whenever it
 * can resolve a SKU whose stored configuration key differs from the submitted one. With a SKU
 * present it therefore shadows every rule below; with none to resolve it skips, and the declared
 * rules are what answer. The absent SKU trips its own `NotBlank`, which is asserted elsewhere and
 * harmless here.
 */
final class ProductConfigurationInstancePayload
{
    private const string BLANK = '';

    private const string NON_NUMERIC = 'abc';

    private const string NON_BOOLEAN = 'yes';

    private const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    private const string MESSAGE_TYPE_BOOLEAN = 'This value should be of type boolean.';

    private const string MESSAGE_TYPE_NUMERIC = 'This value should be of type numeric.';

    private const string MESSAGE_GREATER_THAN_OR_EQUAL_ZERO = 'This value should be greater than or equal to 0.';

    /**
     * Every leaf blank or of the wrong type at once. The rules guard different leaves and none
     * short-circuits another, so one payload fires all of them - except the two that need a value
     * this payload cannot carry at the same time: `availableQuantity` blank reaches its type rule
     * rather than `NotBlank`, and `isComplete` present reaches its type rule rather than `NotNull`.
     *
     * @return array<string, mixed>
     */
    public static function malformed(): array
    {
        return [
            'displayData' => static::BLANK,
            'configuration' => static::BLANK,
            'configuratorKey' => static::BLANK,
            'isComplete' => static::NON_BOOLEAN,
            'availableQuantity' => static::NON_NUMERIC,
            'prices' => [[
                'priceTypeName' => static::BLANK,
                'netAmount' => static::BLANK,
                'grossAmount' => static::BLANK,
                'currency' => [
                    'code' => static::BLANK,
                    'name' => static::BLANK,
                    'symbol' => static::BLANK,
                ],
                // Blank rather than non-numeric: a blank amount trips the type rule and the lower
                // bound together, where a non-numeric one only ever reaches the type rule.
                'volumePrices' => [[
                    'netAmount' => static::BLANK,
                    'grossAmount' => static::BLANK,
                    'quantity' => static::BLANK,
                ]],
            ]],
        ];
    }

    /**
     * The violations {@see malformed()} answers, keyed by the path each one is reported against.
     * The first price and volume price carry an index because their rules sit behind an `All` over
     * the collection.
     *
     * @return array<string, array<string>>
     */
    public static function expectedMalformedViolations(): array
    {
        return [
            'displayData' => [static::MESSAGE_NOT_BLANK],
            'configuration' => [static::MESSAGE_NOT_BLANK],
            'configuratorKey' => [static::MESSAGE_NOT_BLANK],
            'isComplete' => [static::MESSAGE_TYPE_BOOLEAN],
            'availableQuantity' => [static::MESSAGE_TYPE_NUMERIC],
            'prices.0.priceTypeName' => [static::MESSAGE_NOT_BLANK],
            'prices.0.netAmount' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.grossAmount' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.currency.code' => [static::MESSAGE_NOT_BLANK],
            'prices.0.currency.name' => [static::MESSAGE_NOT_BLANK],
            'prices.0.currency.symbol' => [static::MESSAGE_NOT_BLANK],
            'prices.0.volumePrices.0.netAmount' => [
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.volumePrices.0.grossAmount' => [
                static::MESSAGE_TYPE_NUMERIC,
                static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
            ],
            'prices.0.volumePrices.0.quantity' => [
                static::MESSAGE_NOT_BLANK,
                static::MESSAGE_TYPE_NUMERIC,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function withNullAvailableQuantity(): array
    {
        return ['availableQuantity' => null];
    }

    /**
     * `isComplete` present but null, which is what reaches `NotNull`. Omitting the leaf instead
     * makes the surrounding `Collection` report its own "This field is missing." for the absent
     * required field and `NotNull` never runs - unlike the resources that override the `NotNull`
     * message to say the same thing.
     *
     * @return array<string, mixed>
     */
    public static function withNullIsComplete(): array
    {
        return ['isComplete' => null];
    }
}
