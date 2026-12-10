<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the order-items resource read surface: real firewall, real Sales facade
 * over the in-process Zed RPC, real SQLite persistence.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrderItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class OrderItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_TAX_RATE
     */
    protected const float ITEM_TAX_RATE = 19.5;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_REFUNDABLE_AMOUNT
     */
    protected const int ITEM_REFUNDABLE_AMOUNT = 79900;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_CANCELED_AMOUNT
     */
    protected const int ITEM_CANCELED_AMOUNT = 0;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_TAX_AMOUNT_AFTER_CANCELLATION
     */
    protected const int ITEM_TAX_AMOUNT_AFTER_CANCELLATION = 12757;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_EXPENSE_PRICE_AGGREGATION
     */
    protected const int ITEM_EXPENSE_PRICE_AGGREGATION = 0;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_PRODUCT_OPTION_PRICE_AGGREGATION
     */
    protected const int ITEM_PRODUCT_OPTION_PRICE_AGGREGATION = 0;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_SUPER_ATTRIBUTE_KEY
     */
    protected const string ITEM_SUPER_ATTRIBUTE_KEY = 'storefront_api_color';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_SUPER_ATTRIBUTE_VALUE
     */
    protected const string ITEM_SUPER_ATTRIBUTE_VALUE = 'Graphite';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::ITEM_IMAGE_URL_SMALL
     */
    protected const string ITEM_IMAGE_URL_SMALL = 'https://images.spryker.local/storefront-api-item-small.jpg';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_DISCOUNT_NAME
     */
    protected const string ITEM_DISCOUNT_DISPLAY_NAME = 'Storefront API discount';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_DISCOUNT_AMOUNT
     */
    protected const int ITEM_DISCOUNT_AMOUNT = 100;

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/orders/{orderReference}/order-items/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedOrderItemWhenGetByUuidThenTheSerializedOrderItemIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $itemTransfer = $this->tester->arrangeFirstOrderItem($saveOrderTransfer);
        $salesShipmentEntity = $this->tester->arrangeSalesShipmentForOrderItem($saveOrderTransfer, $itemTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            '/orders/%s/order-items/%s',
            $saveOrderTransfer->getOrderReference(),
            $itemTransfer->getUuid(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($itemTransfer->getUuid(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($itemTransfer->getSku(), $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame($itemTransfer->getQuantity(), $attributes[static::ATTRIBUTE_QUANTITY]);
        $this->assertSame($saveOrderTransfer->getOrderReference(), $attributes[static::ATTRIBUTE_ORDER_REFERENCE]);
        $this->assertResponseAttributes($response, [
            'sku' => $itemTransfer->getSku(),
            'name' => $itemTransfer->getName(),
            'quantity' => $itemTransfer->getQuantity(),
            'orderReference' => $saveOrderTransfer->getOrderReference(),
            'taxRate' => static::ITEM_TAX_RATE,
            'taxRateAverageAggregation' => static::ITEM_TAX_RATE,
            'refundableAmount' => static::ITEM_REFUNDABLE_AMOUNT,
            'canceledAmount' => static::ITEM_CANCELED_AMOUNT,
            'taxAmountAfterCancellation' => static::ITEM_TAX_AMOUNT_AFTER_CANCELLATION,
            'sumExpensePriceAggregation' => static::ITEM_EXPENSE_PRICE_AGGREGATION,
            'unitExpensePriceAggregation' => static::ITEM_EXPENSE_PRICE_AGGREGATION,
            'sumProductOptionPriceAggregation' => static::ITEM_PRODUCT_OPTION_PRICE_AGGREGATION,
            'unitProductOptionPriceAggregation' => static::ITEM_PRODUCT_OPTION_PRICE_AGGREGATION,
            'metadata.image' => static::ITEM_IMAGE_URL_SMALL,
            'metadata.superAttributes' => [static::ITEM_SUPER_ATTRIBUTE_KEY => static::ITEM_SUPER_ATTRIBUTE_VALUE],
            'idShipment' => $salesShipmentEntity->getIdSalesShipment(),
            'isReturnable' => false,
            'calculatedDiscounts' => [],
        ]);
        $this->assertResponseAttributesPresent($response, [
            'sumPrice',
            'sumGrossPrice',
            'sumNetPrice',
            'sumSubtotalAggregation',
            'sumDiscountAmountAggregation',
            'sumDiscountAmountFullAggregation',
            'sumTaxAmountFullAggregation',
            'sumPriceToPayAggregation',
            'unitPrice',
            'unitGrossPrice',
            'unitNetPrice',
            'unitSubtotalAggregation',
            'unitDiscountAmountAggregation',
            'unitDiscountAmountFullAggregation',
            'unitTaxAmountFullAggregation',
            'unitPriceToPayAggregation',
        ]);
    }

    #[CoversApiOperation('GET', '/orders/{orderReference}/order-items/{uuid}')]
    public function testGivenAnOrderItemWithAnAppliedDiscountWhenGetByUuidThenTheItemCarriesTheCalculatedDiscount(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $itemTransfer = $this->tester->arrangeFirstOrderItem($saveOrderTransfer);
        $this->tester->arrangeSalesDiscountForOrderItem($saveOrderTransfer, $itemTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            '/orders/%s/order-items/%s',
            $saveOrderTransfer->getOrderReference(),
            $itemTransfer->getUuid(),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'calculatedDiscounts[0].displayName' => static::ITEM_DISCOUNT_DISPLAY_NAME,
            'calculatedDiscounts[0].sumAmount' => static::ITEM_DISCOUNT_AMOUNT,
        ]);
    }
}
