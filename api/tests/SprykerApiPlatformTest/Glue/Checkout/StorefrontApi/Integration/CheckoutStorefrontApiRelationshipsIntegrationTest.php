<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\OrdersRestApi\OrdersRestApiConfig;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` rendering on the checkout resource: the order the
 * request placed, compounded into the document.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected CheckoutApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/checkout')]
    #[CoversApiIncludes('orders')]
    public function testGivenACheckoutReadyCartWhenPostCheckoutWithOrdersIncludeThenThePlacedOrderIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $this->tester->arrangeRedisFreeCheckoutLocks();
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $shipmentMethodTransfer = $this->tester->arrangeShipmentMethod();
        $this->tester->arrangePlaceableInvoicePaymentMethod();
        $cartUuid = $this->tester->arrangeCheckoutReadyCart();

        // Act
        $response = $this->tester->postCheckoutWithInclude(
            $this->tester->buildCheckoutAttributes($cartUuid, $customerTransfer, $shipmentMethodTransfer),
            OrdersRestApiConfig::RESOURCE_ORDERS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $orderReference = $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ORDER_REFERENCE];

        $this->assertIncludedRelationship($response, OrdersRestApiConfig::RESOURCE_ORDERS, [$orderReference]);
        $this->assertIncludedResourceAttributesPresent($response, OrdersRestApiConfig::RESOURCE_ORDERS, [
            'createdAt',
            'currencyIsoCode',
            'priceMode',
            'totals',
            'items',
            'billingAddress',
            'payments',
        ]);
    }
}
