<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Orm\Zed\SalesProductConfiguration\Persistence\SpySalesOrderItemConfiguration;
use Orm\Zed\SalesProductConfiguration\Persistence\SpySalesOrderItemConfigurationQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CheckoutRestApi\CheckoutRestApiConfig;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * What placing an order does with a configurable cart item: the configuration the customer
 * submitted has to reach the order, and an incomplete one must not reach it at all.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group ProductConfigurationCheckoutStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductConfigurationCheckoutStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string CONFIGURATION_SUBMITTED = '{"time_of_day":"2"}';

    protected const string DISPLAY_DATA_SUBMITTED = '{"Preferred time of the day":"Afternoon"}';

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected CheckoutApiIntegrationTester $tester;

    /**
     * The cart's configuration is not part of the order's request body, so it reaches the order only
     * because {@see \Spryker\Zed\SalesProductConfiguration\Communication\Plugin\Sales\ProductConfigurationOrderItemsPostSavePlugin::execute()}
     * writes it out of the quote item after the order is saved. What is asserted is the persisted
     * row rather than the response: the checkout response carries the order, not its item
     * configurations.
     */
    #[CoversApiOperation('POST', '/checkout')]
    public function testGivenACompleteConfigurableCartItemWhenPostCheckoutThenItsConfigurationReachesTheOrder(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCartWithConfigurableItem();

        // Act
        $response = $this->tester->postCheckout(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $orderReference = (string)$attributes[static::ATTRIBUTE_ORDER_REFERENCE];

        $salesOrderItemConfigurationEntity = $this->findFirstOrderItemConfiguration($orderReference);
        $this->assertNotNull(
            $salesOrderItemConfigurationEntity,
            sprintf('The order under reference "%s" carries no item configuration.', $orderReference),
        );
        $this->assertSame(static::CONFIGURATION_SUBMITTED, $salesOrderItemConfigurationEntity->getConfiguration());
        $this->assertSame(static::DISPLAY_DATA_SUBMITTED, $salesOrderItemConfigurationEntity->getDisplayData());
        $this->assertSame($this->tester->configuratorKey(), $salesOrderItemConfigurationEntity->getConfiguratorKey());
    }

    /**
     * An item whose configuration the configurator never finished has a price and a quantity like
     * any other, and is stopped by
     * {@see \Spryker\Zed\ProductConfigurationCart\Communication\Plugin\Checkout\ProductConfigurationCheckoutPreConditionPlugin::checkCondition()}
     * alone — the one branch on this path with money behind it.
     */
    #[CoversApiOperation('POST', '/checkout', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: CheckoutRestApiConfig::RESPONSE_CODE_ORDER_NOT_PLACED)]
    public function testGivenAnIncompleteConfigurableCartItemWhenPostCheckoutThenNoOrderIsPlaced(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCartWithIncompleteConfigurableItem();

        // Act
        $response = $this->tester->postCheckout(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
        );

        // Assert
        $this->assertRespondsWithErrorCode($response, Response::HTTP_UNPROCESSABLE_ENTITY, CheckoutRestApiConfig::RESPONSE_CODE_ORDER_NOT_PLACED);
        $this->assertSame(0, $this->countOrderItemConfigurationsOfCustomer($customerTransfer));
    }

    /**
     * Scoped to the customer this test created rather than counting the whole table, so a seeded or
     * concurrently written configuration cannot decide the result.
     */
    protected function countOrderItemConfigurationsOfCustomer(CustomerTransfer $customerTransfer): int
    {
        return SpySalesOrderItemConfigurationQuery::create()
            ->useSpySalesOrderItemQuery()
                ->useOrderQuery()
                    ->filterByCustomerReference($customerTransfer->getCustomerReferenceOrFail())
                ->endUse()
            ->endUse()
            ->count();
    }

    protected function findFirstOrderItemConfiguration(string $orderReference): ?SpySalesOrderItemConfiguration
    {
        return SpySalesOrderItemConfigurationQuery::create()
            ->useSpySalesOrderItemQuery()
                ->useOrderQuery()
                    ->filterByOrderReference($orderReference)
                ->endUse()
            ->endUse()
            ->findOne();
    }
}
