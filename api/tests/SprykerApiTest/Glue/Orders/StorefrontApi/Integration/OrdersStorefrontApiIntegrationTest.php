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
 * Full-layer integration for the orders resource read surface: real firewall, real Sales facade
 * over the in-process Zed RPC, real SQLite persistence.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group OrdersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class OrdersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ITEMS = 'items';

    protected const string ATTRIBUTE_TOTALS = 'totals';

    protected const string ATTRIBUTE_BILLING_ADDRESS = 'billingAddress';

    protected const int ORDER_COLLECTION_COUNT = 2;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_MERCHANT_REFERENCE
     */
    protected const string MERCHANT_REFERENCE = 'MER-STOREFRONT-API';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_EXPENSE_NAME
     */
    protected const string EXPENSE_NAME = 'Storefront API shipping';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_EXPENSE_TYPE
     */
    protected const string EXPENSE_TYPE = 'SHIPMENT_EXPENSE_TYPE';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_PAYMENT_PROVIDER
     */
    protected const string PAYMENT_PROVIDER = 'StorefrontApiProvider';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_PAYMENT_METHOD
     */
    protected const string PAYMENT_METHOD = 'storefrontApiInvoice';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_PAYMENT_AMOUNT
     */
    protected const int PAYMENT_AMOUNT = 1000;

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_DISCOUNT_NAME
     */
    protected const string DISCOUNT_NAME = 'Storefront API discount';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::COLLECTION_BUNDLE_SKU
     */
    protected const string BUNDLE_SKU = 'storefront-api-bundle';

    /**
     * @uses \SprykerApiTest\Glue\Orders\Helper\OrderDataHelper::SHIPMENT_CARRIER_NAME
     */
    protected const string SHIPMENT_CARRIER_NAME = 'Storefront API carrier';

    protected const string ATTRIBUTE_BUNDLE_ITEMS = 'bundleItems';

    protected const string ATTRIBUTE_EXPENSES = 'expenses';

    protected const string ATTRIBUTE_PAYMENTS = 'payments';

    protected const string ATTRIBUTE_SHIPMENTS = 'shipments';

    protected const string ATTRIBUTE_CALCULATED_DISCOUNTS = 'calculatedDiscounts';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_TYPE = 'type';

    protected const string ATTRIBUTE_PAYMENT_PROVIDER = 'paymentProvider';

    protected const string ATTRIBUTE_PAYMENT_METHOD = 'paymentMethod';

    protected const string ATTRIBUTE_AMOUNT = 'amount';

    protected const string ATTRIBUTE_CARRIER_NAME = 'carrierName';

    protected const string ATTRIBUTE_DISPLAY_NAME = 'displayName';

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/orders/{orderReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedOrderWhenGetByOrderReferenceThenTheSerializedOrderIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrderWithEveryCollection($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders/' . $saveOrderTransfer->getOrderReference());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($saveOrderTransfer->getOrderReference(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertCount(count($saveOrderTransfer->getOrderItems()), $attributes[static::ATTRIBUTE_ITEMS]);
        $this->assertArrayHasKey(static::ATTRIBUTE_TOTALS, $attributes);
        $this->assertArrayHasKey(static::ATTRIBUTE_BILLING_ADDRESS, $attributes);
        $this->assertSame(static::BUNDLE_SKU, $attributes[static::ATTRIBUTE_BUNDLE_ITEMS][0][static::ATTRIBUTE_SKU]);
        $this->assertSame(static::EXPENSE_NAME, $attributes[static::ATTRIBUTE_EXPENSES][0][static::ATTRIBUTE_NAME]);
        $this->assertSame(static::EXPENSE_TYPE, $attributes[static::ATTRIBUTE_EXPENSES][0][static::ATTRIBUTE_TYPE]);
        $this->assertSame(static::PAYMENT_PROVIDER, $attributes[static::ATTRIBUTE_PAYMENTS][0][static::ATTRIBUTE_PAYMENT_PROVIDER]);
        $this->assertSame(static::PAYMENT_METHOD, $attributes[static::ATTRIBUTE_PAYMENTS][0][static::ATTRIBUTE_PAYMENT_METHOD]);
        $this->assertSame(static::PAYMENT_AMOUNT, $attributes[static::ATTRIBUTE_PAYMENTS][0][static::ATTRIBUTE_AMOUNT]);
        $this->assertSame(static::SHIPMENT_CARRIER_NAME, $attributes[static::ATTRIBUTE_SHIPMENTS][0][static::ATTRIBUTE_CARRIER_NAME]);
        // The order's discounts are answered keyed by their name, as the legacy contract did.
        $this->assertSame(
            static::DISCOUNT_NAME,
            $attributes[static::ATTRIBUTE_CALCULATED_DISCOUNTS][static::DISCOUNT_NAME][static::ATTRIBUTE_DISPLAY_NAME],
        );
        $this->assertResponseAttributes($response, [
            'merchantReferences' => [static::MERCHANT_REFERENCE],
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'currencyIsoCode',
            'priceMode',
            'items',
            'bundleItems',
            'expenses',
            'payments',
            'shipments',
            'calculatedDiscounts',
            'totals.subtotal',
            'totals.grandTotal',
            'totals.taxTotal',
            'totals.discountTotal',
            'totals.expenseTotal',
            'totals.canceledTotal',
            'totals.remunerationTotal',
            'billingAddress.salutation',
            'billingAddress.firstName',
            'billingAddress.middleName',
            'billingAddress.lastName',
            'billingAddress.address1',
            'billingAddress.address2',
            'billingAddress.address3',
            'billingAddress.company',
            'billingAddress.city',
            'billingAddress.zipCode',
            'billingAddress.poBox',
            'billingAddress.iso2Code',
            'billingAddress.country',
            'billingAddress.phone',
            'billingAddress.cellPhone',
            'billingAddress.email',
            'billingAddress.description',
            'billingAddress.comment',
            'shippingAddress.salutation',
            'shippingAddress.firstName',
            'shippingAddress.middleName',
            'shippingAddress.lastName',
            'shippingAddress.address1',
            'shippingAddress.address2',
            'shippingAddress.address3',
            'shippingAddress.company',
            'shippingAddress.city',
            'shippingAddress.zipCode',
            'shippingAddress.poBox',
            'shippingAddress.iso2Code',
            'shippingAddress.country',
            'shippingAddress.phone',
            'shippingAddress.cellPhone',
            'shippingAddress.email',
            'shippingAddress.description',
            'shippingAddress.comment',
        ]);
    }

    #[CoversApiOperation('GET', '/orders')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedOrdersWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $firstSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $secondSaveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertCount(static::ORDER_COLLECTION_COUNT, $data);

        $returnedOrderReferences = array_column($data, static::JSON_API_KEY_ID);
        $this->assertContains($firstSaveOrderTransfer->getOrderReference(), $returnedOrderReferences);
        $this->assertContains($secondSaveOrderTransfer->getOrderReference(), $returnedOrderReferences);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'currencyIsoCode',
            'priceMode',
            'totals.subtotal',
            'totals.grandTotal',
            'totals.taxTotal',
            'totals.discountTotal',
            'totals.expenseTotal',
            'totals.canceledTotal',
            'totals.remunerationTotal',
            static::ATTRIBUTE_PAGINATION_NUM_FOUND,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    #[CoversApiOperation('GET', '/orders')]
    public function testGivenACustomerWithoutOrdersWhenGetCollectionThenTheCollectionIsEmpty(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', '/orders');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}/orders')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedOrderWhenGetTheCustomersOrderCollectionThenTheOrderIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $saveOrderTransfer = $this->tester->arrangePersistedOrder($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/customers/' . $customerTransfer->getCustomerReference() . '/orders',
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            [$saveOrderTransfer->getOrderReference()],
            array_column($data, static::JSON_API_KEY_ID),
        );
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'currencyIsoCode',
            'priceMode',
            'totals.subtotal',
            'totals.grandTotal',
            'totals.taxTotal',
            'totals.discountTotal',
            'totals.expenseTotal',
            'totals.canceledTotal',
            'totals.remunerationTotal',
            static::ATTRIBUTE_PAGINATION_NUM_FOUND,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }
}
