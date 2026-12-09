<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\Shared\Price\PriceConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * The cart shape is answered by eight operations between them — the customer carts by uuid and as a
 * collection, their create and update, the three guest-cart reads and the customer's cart list — so
 * the required response attributes of a cart are asserted once, here.
 */
trait CartShapeAssertionsTrait
{
    protected const string CART_SHAPE_PRICE_MODE_GROSS = PriceConfig::PRICE_MODE_GROSS;

    /**
     * A guest cart is created by adding the first item rather than by naming it, so the persistent
     * cart stack gives it the default name.
     */
    protected const string CART_SHAPE_GUEST_CART_NAME = 'Shopping cart';

    protected const string CART_SHAPE_ATTRIBUTE_NAME = 'name';

    protected const string CART_SHAPE_ATTRIBUTE_STORE = 'store';

    protected const string CART_SHAPE_ATTRIBUTE_CURRENCY = 'currency';

    protected const string CART_SHAPE_ATTRIBUTE_PRICE_MODE = 'priceMode';

    protected const string CART_SHAPE_ATTRIBUTE_IS_DEFAULT = 'isDefault';

    protected const string CART_SHAPE_ATTRIBUTE_DISCOUNTS = 'discounts';

    protected const string CART_SHAPE_ATTRIBUTE_THRESHOLDS = 'thresholds';

    protected const string CART_SHAPE_ATTRIBUTE_MESSAGES = 'messages';

    protected const array CART_SHAPE_TOTALS_PATHS = [
        'totals.subtotal',
        'totals.grandTotal',
        'totals.priceToPay',
        'totals.taxTotal',
        'totals.discountTotal',
        'totals.expenseTotal',
    ];

    /**
     * @return array{0: string, 1: array{code: string, displayName: string}, 2: array{type: string, threshold: int, fee: int, message: string}}
     */
    protected function arrangeCartWithItemVoucherAndThreshold(): array
    {
        $threshold = $this->tester->arrangeSoftMinimumSalesOrderThresholdWithFixedFee();
        $voucher = $this->tester->arrangeApplicableVoucher();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        $this->assertRespondsWithStatus($this->tester->postCartVoucher($cartUuid, $voucher['code']), Response::HTTP_CREATED);

        return [$cartUuid, $voucher, $threshold];
    }

    /**
     * @return array{0: string, 1: array{code: string, displayName: string}, 2: array{type: string, threshold: int, fee: int, message: string}}
     */
    protected function arrangeGuestCartWithItemVoucherAndThreshold(): array
    {
        $threshold = $this->tester->arrangeSoftMinimumSalesOrderThresholdWithFixedFee();
        $voucher = $this->tester->arrangeApplicableVoucher();
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        $this->assertRespondsWithStatus(
            $this->tester->postGuestCartVoucher($cartUuid, $voucher['code'], $this->tester->getAnonymousCustomerHeaders()),
            Response::HTTP_CREATED,
        );

        return [$cartUuid, $voucher, $threshold];
    }

    /**
     * The collection is ordered by whatever the cart reader returns, so the member the assertion
     * reads is the one whose resource id is the cart the test arranged.
     */
    protected function cartMemberPath(Response $response, string $cartUuid): string
    {
        $resourceIds = array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID);
        $memberIndex = array_search($cartUuid, $resourceIds, true);

        $this->assertIsInt($memberIndex, sprintf('cart %s is not in the collection', $cartUuid));

        return sprintf('[%d].', $memberIndex);
    }

    /**
     * @param array<string, mixed> $expectedOverride
     * @param array{code: string, displayName: string}|array|null $expectedVoucher
     * @param array{type: string, threshold: int, fee: int, message: string}|array|null $expectedThreshold
     * @param array<int, array{type: string, value: string}>|null $expectedMessages
     */
    protected function assertCartShapeIsRecorded(
        Response $response,
        string $expectedName,
        bool $expectedIsDefault,
        string $memberPath = '',
        bool $expectCalculatedTotals = false,
        array $expectedOverride = [],
        ?array $expectedVoucher = null,
        ?array $expectedThreshold = null,
        ?array $expectedMessages = [],
    ): void {
        $discountsPath = $memberPath . static::CART_SHAPE_ATTRIBUTE_DISCOUNTS;
        $thresholdsPath = $memberPath . static::CART_SHAPE_ATTRIBUTE_THRESHOLDS;

        $this->assertResponseAttributes($response, $expectedOverride + [
            $memberPath . static::CART_SHAPE_ATTRIBUTE_NAME => $expectedName,
            $memberPath . static::CART_SHAPE_ATTRIBUTE_STORE => $this->tester->getCurrentStoreName(),
            $memberPath . static::CART_SHAPE_ATTRIBUTE_CURRENCY => $this->tester->getCurrentCurrencyCode(),
            $memberPath . static::CART_SHAPE_ATTRIBUTE_PRICE_MODE => static::CART_SHAPE_PRICE_MODE_GROSS,
            $memberPath . static::CART_SHAPE_ATTRIBUTE_IS_DEFAULT => $expectedIsDefault,
        ] + ($expectedVoucher === null ? [$discountsPath => []] : [
            $discountsPath . '[0].displayName' => $expectedVoucher['displayName'],
            $discountsPath . '[0].code' => $expectedVoucher['code'],
        ]) + ($expectedThreshold === null ? [$thresholdsPath => []] : [
            $thresholdsPath . '[0].type' => $expectedThreshold['type'],
            $thresholdsPath . '[0].threshold' => $expectedThreshold['threshold'],
            $thresholdsPath . '[0].fee' => $expectedThreshold['fee'],
            $thresholdsPath . '[0].message' => $expectedThreshold['message'],
        ]));

        if ($expectedVoucher !== null) {
            $this->assertResponseAttributesPresent($response, [$discountsPath . '[0].amount']);
        }

        if ($expectedThreshold !== null) {
            $this->assertResponseAttributesPresent($response, [$thresholdsPath . '[0].deltaWithSubtotal']);
        }

        if ($expectedMessages !== null) {
            $this->assertResponseAttributes($response, [$memberPath . static::CART_SHAPE_ATTRIBUTE_MESSAGES => $expectedMessages]);
        }

        if (!$expectCalculatedTotals) {
            return;
        }

        // The totals are the calculator's, which the cart's own assertions compare against its items.
        $this->assertResponseAttributesPresent(
            $response,
            array_map(static fn (string $path): string => $memberPath . $path, static::CART_SHAPE_TOTALS_PATHS),
        );
    }
}
