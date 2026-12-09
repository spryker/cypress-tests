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
 * The validation surface of the guest-cart-items resource. The create group activates on both
 * `POST` operations, so each of its rules needs proving twice — once against the collection-level
 * route and once against the nested one.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartItemsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartItemsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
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

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'sku', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'NotBlank')]
    public function testGivenABlankSkuAndNoQuantityWhenPostGuestCartItemThenBothAreRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem([RestCartItemsAttributesTransfer::SKU => static::SKU_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::SKU);
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'Type')]
    public function testGivenANonNumericQuantityWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NON_NUMERIC,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NOT_GREATER_THAN_ZERO,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'sku', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'NotBlank')]
    public function testGivenABlankSkuAndNoQuantityWhenPostGuestCartItemForCartThenBothAreRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart([RestCartItemsAttributesTransfer::SKU => static::SKU_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::SKU);
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'Type')]
    public function testGivenANonNumericQuantityWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NON_NUMERIC,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NOT_GREATER_THAN_ZERO,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'NotBlank')]
    public function testGivenNoQuantityWhenPatchGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchGuestCartItem([]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'Type')]
    public function testGivenANonNumericQuantityWhenPatchGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchGuestCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NON_NUMERIC,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'quantity', 'GreaterThan')]
    public function testGivenAQuantityAtItsLowerBoundWhenPatchGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchGuestCartItem([
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_NOT_GREATER_THAN_ZERO,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.isComplete', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.availableQuantity', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.priceTypeName', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.code', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.name', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.symbol', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenAMalformedProductConfigurationInstanceWhenPostGuestCartItemThenEveryLeafIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem($this->guestCartItemAttributes(ProductConfigurationInstancePayload::malformed()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', ProductConfigurationInstancePayload::expectedMalformedViolations());
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act — null rather than blank: a blank value reaches the numeric type rule instead.
        $response = $this->postGuestCartItem($this->guestCartItemAttributes(ProductConfigurationInstancePayload::withNullAvailableQuantity()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'availableQuantity' => 'This value should not be blank.',
        ]);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenANullIsCompleteWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem($this->guestCartItemAttributes(ProductConfigurationInstancePayload::withNullIsComplete()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'isComplete' => 'This value should not be null.',
        ]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.displayData', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.configuration', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.configuratorKey', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.isComplete', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.availableQuantity', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.priceTypeName', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.code', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.name', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.currency.symbol', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.netAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'Type')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.grossAmount', 'GreaterThanOrEqual')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.quantity', 'NotBlank')]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.prices.volumePrices.quantity', 'Type')]
    public function testGivenAMalformedProductConfigurationInstanceWhenPostGuestCartItemForCartThenEveryLeafIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart($this->guestCartItemAttributes(ProductConfigurationInstancePayload::malformed()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', ProductConfigurationInstancePayload::expectedMalformedViolations());
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.availableQuantity', 'NotBlank')]
    public function testGivenANullAvailableQuantityWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act — null rather than blank: a blank value reaches the numeric type rule instead.
        $response = $this->postGuestCartItemForCart($this->guestCartItemAttributes(ProductConfigurationInstancePayload::withNullAvailableQuantity()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'availableQuantity' => 'This value should not be blank.',
        ]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'productConfigurationInstance.isComplete', 'NotNull')]
    public function testGivenANullIsCompleteWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart($this->guestCartItemAttributes(ProductConfigurationInstancePayload::withNullIsComplete()));

        // Assert
        $this->assertNestedViolations($response, 'productConfigurationInstance', [
            'isComplete' => 'This value should not be null.',
        ]);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_FRACTIONAL]);

        // Assert - rejected, not truncated to a whole item.
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_FRACTIONAL]);

        // Assert - rejected, not truncated to a whole item.
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{cartId}/guest-cart-items/{groupKey}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    public function testGivenAFractionalQuantityWhenPatchGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->patchGuestCartItem([RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_FRACTIONAL]);

        // Assert - rejected, not truncated to a whole item.
        $this->assertValidationFailedForAttribute($response, RestCartItemsAttributesTransfer::QUANTITY);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'salesUnit.amount', 'Type')]
    public function testGivenANonNumericSalesUnitAmountWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act - before the rule existed this answered 500 out of the decimal the amount maps to.
        $response = $this->postGuestCartItem($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NON_NUMERIC));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_TYPE_NUMERIC,
        ]);
    }

    #[CoversApiOperation('POST', '/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'salesUnit.amount', 'GreaterThan')]
    public function testGivenASalesUnitAmountAtItsLowerBoundWhenPostGuestCartItemThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItem($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NOT_GREATER_THAN_ZERO));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_GREATER_THAN_ZERO,
        ]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'salesUnit.amount', 'Type')]
    public function testGivenANonNumericSalesUnitAmountWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act - before the rule existed this answered 500 out of the decimal the amount maps to.
        $response = $this->postGuestCartItemForCart($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NON_NUMERIC));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_TYPE_NUMERIC,
        ]);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-cart-items', 'salesUnit.amount', 'GreaterThan')]
    public function testGivenASalesUnitAmountAtItsLowerBoundWhenPostGuestCartItemForCartThenItIsRejected(): void
    {
        // Act
        $response = $this->postGuestCartItemForCart($this->buildSalesUnitAttributes(static::SALES_UNIT_AMOUNT_NOT_GREATER_THAN_ZERO));

        // Assert
        $this->assertNestedViolations($response, RestCartItemsAttributesTransfer::SALES_UNIT, [
            RestCartItemsSalesUnitAttributesTransfer::AMOUNT => static::MESSAGE_GREATER_THAN_ZERO,
        ]);
    }

    /**
     * @param array<string, mixed> $productConfigurationInstance
     *
     * @return array<string, mixed>
     */
    protected function guestCartItemAttributes(array $productConfigurationInstance): array
    {
        return [
            RestCartItemsAttributesTransfer::QUANTITY => static::ITEM_QUANTITY,
            'productConfigurationInstance' => $productConfigurationInstance,
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postGuestCartItem(array $attributes): Response
    {
        return $this->tester->postGuestCartItem($attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postGuestCartItemForCart(array $attributes): Response
    {
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        return $this->tester->handleApiRequest(
            'POST',
            '/guest-carts/' . $cartUuid . '/guest-cart-items',
            $this->tester->encodeGuestCartItemBody($attributes),
            $this->tester->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchGuestCartItem(array $attributes): Response
    {
        [$cartUuid, $groupKey] = $this->tester->arrangeGuestCartWithItem();

        return $this->tester->patchGuestCartItem($cartUuid, $groupKey, $attributes);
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
