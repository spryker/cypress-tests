<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Symfony\Component\HttpFoundation\Response;

/**
 * The cart-item shape is answered by five write operations between them — adding and updating an
 * item of a customer cart, and the three guest-cart twins — so the required response attributes of
 * an item are asserted once, here.
 *
 * Each of those writes answers the **cart**, with the item in the compound document's `included`
 * bag, which is why the assertions go through
 * {@see \SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait::assertIncludedResourceAttributes()}
 * rather than through the `data` pair.
 */
trait CartItemShapeAssertionsTrait
{
    protected const string CART_ITEM_SHAPE_ATTRIBUTE_SKU = 'sku';

    protected const string CART_ITEM_SHAPE_ATTRIBUTE_ABSTRACT_SKU = 'abstractSku';

    protected const string CART_ITEM_SHAPE_ATTRIBUTE_QUANTITY = 'quantity';

    protected const string CART_ITEM_SHAPE_ATTRIBUTE_SELECTED_PRODUCT_OPTIONS = 'selectedProductOptions';

    protected const string CART_ITEM_SHAPE_ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE = 'productConfigurationInstance';

    /**
     * Every calculation the item answers. They are the calculator's rather than the fixture's, and
     * the suite's own assertions compare the money against the configuration and the product price.
     *
     * @var array<string>
     */
    protected const array CART_ITEM_SHAPE_CALCULATION_PATHS = [
        'calculations.unitPrice',
        'calculations.sumPrice',
        'calculations.unitGrossPrice',
        'calculations.sumGrossPrice',
        'calculations.unitNetPrice',
        'calculations.sumNetPrice',
        'calculations.taxRate',
        'calculations.unitSubtotalAggregation',
        'calculations.sumSubtotalAggregation',
        'calculations.unitProductOptionPriceAggregation',
        'calculations.sumProductOptionPriceAggregation',
        'calculations.unitDiscountAmountAggregation',
        'calculations.sumDiscountAmountAggregation',
        'calculations.unitDiscountAmountFullAggregation',
        'calculations.sumDiscountAmountFullAggregation',
        'calculations.unitTaxAmountFullAggregation',
        'calculations.sumTaxAmountFullAggregation',
        'calculations.unitPriceToPayAggregation',
        'calculations.sumPriceToPayAggregation',
    ];

    /**
     * @param array{sku: string, optionValueSku: string, optionPrice: int}|array|null $expectedOption
     */
    protected function assertCartItemShapeIsRecorded(
        Response $response,
        string $resourceType,
        string $sku,
        string $abstractSku,
        int $quantity,
        ?array $expectedOption = null,
    ): void {
        $optionsPath = static::CART_ITEM_SHAPE_ATTRIBUTE_SELECTED_PRODUCT_OPTIONS;

        $this->assertIncludedResourceAttributes($response, $resourceType, [
            static::CART_ITEM_SHAPE_ATTRIBUTE_SKU => $sku,
            static::CART_ITEM_SHAPE_ATTRIBUTE_ABSTRACT_SKU => $abstractSku,
            static::CART_ITEM_SHAPE_ATTRIBUTE_QUANTITY => $quantity,
        ] + ($expectedOption === null ? [$optionsPath => []] : [
            $optionsPath . '[0].sku' => $expectedOption['optionValueSku'],
            // The option answers its price for the whole line, not per unit.
            $optionsPath . '[0].price' => $expectedOption['optionPrice'] * $quantity,
        ]));
        $this->assertIncludedResourceAttributesPresent($response, $resourceType, array_merge(
            [static::CART_ITEM_SHAPE_ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE],
            static::CART_ITEM_SHAPE_CALCULATION_PATHS,
            $expectedOption === null ? [] : [$optionsPath . '[0].optionGroupName', $optionsPath . '[0].optionName'],
        ));
    }
}
