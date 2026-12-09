<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartItemsSalesUnitAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerApiPlatformTest\Glue\Carts\ProductConfigurationInstancePayload;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the cart-items resource, exercised against both operations whose
 * validation group activates the constraints.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartItemsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartItemsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const int ITEM_QUANTITY = 1;

    protected const string SKU_BLANK = '';

    /**
     * The denormalizer coerces scalars into the resource's declared `int` quantity before
     * validation runs, so only a non-scalar value survives as far as the `Type` constraint.
     *
     * @var array<mixed>
     */
    protected const array QUANTITY_NON_NUMERIC = [];

    protected const int QUANTITY_NOT_GREATER_THAN_ZERO = 0;

    protected const float QUANTITY_FRACTIONAL = 1.5;

    protected const int SALES_UNIT_ID = 1;

    protected const string SALES_UNIT_AMOUNT_NON_NUMERIC = 'not-a-number';

    protected const string SALES_UNIT_AMOUNT_NOT_GREATER_THAN_ZERO = '0';

    protected const string MESSAGE_TYPE_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_GREATER_THAN_ZERO = 'This value should be greater than 0.';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'sku', 'NotBlank')]
    #[CoversApiValidation('items', 'quantity', 'NotBlank')]
    public function testGivenABlankSkuAndNoQuantityWhenPostCartItemThenBothAreRejected(): void
    {
        // Act
        $response = $this->postCartItem([RestCartItemsAttributesTransfer::SKU => static::SKU_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::SKU);
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'quantity', 'Type')]
    public function testGivenANonNumericQuantityWhenPostCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NON_NUMERIC]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPostCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NOT_GREATER_THAN_ZERO,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'quantity', 'NotBlank')]
    public function testGivenNoQuantityWhenPatchCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartItem([]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'quantity', 'Type')]
    public function testGivenANonNumericQuantityWhenPatchCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NON_NUMERIC]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPatchCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NOT_GREATER_THAN_ZERO,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.isComplete', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.availableQuantity', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.priceTypeName', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.netAmount', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.netAmount', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.grossAmount', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.grossAmount', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.currency.code', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.currency.name', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.currency.symbol', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation('items', 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenAMalformedProductConfigurationInstanceWhenPostCartItemThenEveryLeafIsRejected(): void
    {
        // Act
        $response = $this->postCartItemWithConfigurationInstance(ProductConfigurationInstancePayload::malformed());

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', ProductConfigurationInstancePayload::expectedMalformedViolations());
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPostCartItemThenItIsRejected(): void
    {
        // Act — null rather than blank: a blank value reaches the numeric type rule instead.
        $response = $this->postCartItemWithConfigurationInstance(ProductConfigurationInstancePayload::withNullAvailableQuantity());

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'availableQuantity' => 'This value should not be blank.',
        ]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenANullIsCompleteWhenPostCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postCartItemWithConfigurationInstance(ProductConfigurationInstancePayload::withNullIsComplete());

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'isComplete' => 'This value should not be null.',
        ]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPostCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_FRACTIONAL]);

        // Assert - rejected, not truncated to a whole item.
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/carts/{cartId}/items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPatchCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_FRACTIONAL]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'salesUnit.amount', 'Type')]
    public function testGivenANonNumericSalesUnitAmountWhenPostCartItemThenItIsRejected(): void
    {
        // Act - before the rule existed this answered 500 out of the decimal the amount maps to.
        $response = $this->postCartItem($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NON_NUMERIC));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_TYPE_NUMERIC,
        ]);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('items', 'salesUnit.amount', 'GreaterThan')]
    public function testGivenASalesUnitAmountAtItsLowerBoundWhenPostCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postCartItem($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NOT_GREATER_THAN_ZERO));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_GREATER_THAN_ZERO,
        ]);
    }

    /**
     * @param array<string, mixed> $productConfigurationInstance
     */
    protected function postCartItemWithConfigurationInstance(array $productConfigurationInstance): Response
    {
        return $this->postCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::ITEM_QUANTITY,
            'productConfigurationInstance' => $productConfigurationInstance,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postCartItem(array $attributes): Response
    {
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        return $this->tester->postCartItem($cartUuid, $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchCartItem(array $attributes): Response
    {
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $groupKey] = $this->tester->arrangeCartWithItem();

        return $this->tester->patchCartItem($cartUuid, $groupKey, $attributes);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSalesUnitAttributes(string $amount): array
    {
        return [
            RestCartItemsAttributesTransfer::QUANTITY => static::ITEM_QUANTITY,
            RestCartItemsAttributesTransfer::SALES_UNIT => [
                RestCartItemsSalesUnitAttributesTransfer::ID => static::SALES_UNIT_ID,
                RestCartItemsSalesUnitAttributesTransfer::AMOUNT => $amount,
            ],
        ];
    }
}
