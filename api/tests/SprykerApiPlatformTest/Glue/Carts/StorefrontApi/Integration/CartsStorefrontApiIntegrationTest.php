<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Generated\Shared\Transfer\RestCartsTotalsTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Shared\Price\PriceConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the carts resource CRUD surface.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use CartShapeAssertionsTrait;
    use JsonApiResponseAssertionsTrait;

    protected const string CART_NAME = 'Storefront API cart';

    protected const string CART_NAME_OTHER = 'Storefront API second cart';

    protected const string CART_NAME_RENAMED = 'Storefront API renamed cart';

    protected const string OTHER_STORE_NAME = 'AT';

    /**
     * The keys `carts.resource.yml` declares on each `discounts` element, sorted.
     *
     * @var array<string>
     */
    protected const array DISCOUNT_ELEMENT_KEYS = ['amount', 'code', 'displayName'];

    /**
     * The keys `carts.resource.yml` declares on each `thresholds` element, sorted.
     *
     * @var array<string>
     */
    protected const array THRESHOLD_ELEMENT_KEYS = ['deltaWithSubtotal', 'fee', 'message', 'threshold', 'type'];

    /**
     * @uses \Spryker\Glue\CartsRestApi\Api\Storefront\Reader\CartUpdateMessageReader::MESSAGE_TYPE_INFO
     */
    protected const string MESSAGE_TYPE_INFO = 'info';

    /**
     * @uses \Spryker\Zed\PriceCartConnector\Business\Filter\ItemsWithoutPriceFilter::MESSAGE_INFO_CONCRETE_PRODUCT_WITHOUT_PRICE_REMOVED
     */
    protected const string MESSAGE_ITEM_WITHOUT_PRICE_REMOVED = 'price-cart-connector.info.concrete-product-without-price.removed';

    protected const string ATTRIBUTE_MESSAGES = 'messages';

    /**
     * @uses \Spryker\Glue\CartsRestApi\Api\Storefront\Reader\CartUpdateMessageReader::KEY_TYPE
     */
    protected const string MESSAGE_KEY_TYPE = 'type';

    /**
     * @uses \Spryker\Glue\CartsRestApi\Api\Storefront\Reader\CartUpdateMessageReader::KEY_VALUE
     */
    protected const string MESSAGE_KEY_VALUE = 'value';

    /**
     * The members `carts.resource.yml` declares on the readable `totals` object.
     *
     * @var array<string>
     */
    protected const array DECLARED_TOTALS_MEMBERS = [
        RestCartsTotalsTransfer::SUBTOTAL,
        RestCartsTotalsTransfer::DISCOUNT_TOTAL,
        RestCartsTotalsTransfer::TAX_TOTAL,
        RestCartsTotalsTransfer::EXPENSE_TOTAL,
        RestCartsTotalsTransfer::GRAND_TOTAL,
        RestCartsTotalsTransfer::PRICE_TO_PAY,
    ];

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedCustomerWhenPostCartThenItIsCreatedAndReadableAgain(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS, RestCartsAttributesTransfer::CURRENCY => $this->tester->getCurrentCurrencyCode(), RestCartsAttributesTransfer::STORE => $this->tester->getCurrentStoreName(), RestCartsAttributesTransfer::NAME => static::CART_NAME]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(static::CART_NAME, $data[static::JSON_API_KEY_ATTRIBUTES][RestCartsAttributesTransfer::NAME]);

        $followUpResponse = $this->tester->getCart($data[static::JSON_API_KEY_ID]);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);

        // A cart is created as the customer's default one, and holds nothing yet - so it has no
        // calculated totals.
        $this->assertCartShapeIsRecorded($response, static::CART_NAME, expectedIsDefault: true);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAPersistedCartWhenGetByUuidThenTheSerializedCartWithSelfLinkIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->getCart($cartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($cartUuid, $data[static::JSON_API_KEY_ID]);

        $this->assertCartShapeIsRecorded($response, static::CART_NAME, expectedIsDefault: true);

        // The self-link is an absolute IRI the router builds from its RequestContext, whose host is a
        // harness artifact of the reused kernel — assert the uriTemplate path, host-independently.
        $this->assertStringEndsWith(
            '/carts/' . $cartUuid,
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACartHoldingAnItemWhenGetByUuidThenEveryDeclaredTotalIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $voucher, $threshold] = $this->arrangeCartWithItemVoucherAndThreshold();

        // Act
        $response = $this->tester->getCart($cartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertArrayHasKey(RestCartsAttributesTransfer::TOTALS, $attributes);
        $this->assertEqualsCanonicalizing(
            static::DECLARED_TOTALS_MEMBERS,
            array_keys($attributes[RestCartsAttributesTransfer::TOTALS]),
        );
        $this->assertGreaterThan(0, $attributes[RestCartsAttributesTransfer::TOTALS][RestCartsTotalsTransfer::GRAND_TOTAL]);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME,
            expectedIsDefault: true,
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
            expectedThreshold: $threshold,
        );
    }

    #[CoversApiOperation('GET', '/carts')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedCartsWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$firstCartUuid, $voucher] = $this->arrangeCartWithItemVoucherAndThreshold();
        $secondCartUuid = $this->tester->arrangeCart(static::CART_NAME_OTHER);

        // Act
        $response = $this->tester->getCarts();

        // Assert - the arranged threshold is not answered here, which contract_coverage_baseline lists.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $this->assertEqualsCanonicalizing(
            [$firstCartUuid, $secondCartUuid],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
        // The cart created last is the customer's default one.
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME,
            expectedIsDefault: false,
            memberPath: $this->cartMemberPath($response, $firstCartUuid),
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAPersistedCartWhenPatchNameThenItIsRenamed(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid, $voucher, $threshold] = $this->arrangeCartWithItemVoucherAndThreshold();

        // Act
        $response = $this->tester->patchCart($cartUuid, [RestCartsAttributesTransfer::NAME => static::CART_NAME_RENAMED]);

        // Assert - the arranged threshold is not answered here, which contract_coverage_baseline lists.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME_RENAMED,
            expectedIsDefault: true,
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
            expectedMessages: [[static::MESSAGE_KEY_TYPE => static::MESSAGE_TYPE_INFO, static::MESSAGE_KEY_VALUE => $threshold['message']]],
        );
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    public function testGivenACartItemWithoutAPriceInAnotherCurrencyWhenPatchCurrencyThenTheResponseReportsTheRemovedItem(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $currencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();

        // Act
        $response = $this->tester->patchCart($cartUuid, [RestCartsAttributesTransfer::CURRENCY => $currencyCode]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            RestCartsAttributesTransfer::CURRENCY => $currencyCode,
            static::ATTRIBUTE_MESSAGES . '[0].type' => static::MESSAGE_TYPE_INFO,
            static::ATTRIBUTE_MESSAGES . '[0].value' => static::MESSAGE_ITEM_WITHOUT_PRICE_REMOVED,
        ]);
        $this->assertCount(
            1,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_MESSAGES],
        );
    }

    #[CoversApiOperation('DELETE', '/carts/{uuid}')]
    public function testGivenTwoPersistedCartsWhenDeleteOneThenItRespondsNoContentAndTheCartIsGone(): void
    {
        // Arrange — a customer always keeps one cart, so the deletable one is the second.
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeCart();
        $deletedCartUuid = $this->tester->arrangeCart(static::CART_NAME_OTHER);

        // Act
        $response = $this->tester->deleteCart($deletedCartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame('', (string)$response->getContent());

        $followUpResponse = $this->tester->getCart($deletedCartUuid);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_NOT_FOUND);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    #[CoversApiRequestAttributes('currency')]
    public function testGivenAnEmptyCartWhenPatchCurrencyThenTheCartUsesTheNewCurrency(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();
        $alternativeCurrencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::CURRENCY => $alternativeCurrencyCode,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME,
            expectedIsDefault: true,
            expectedOverride: [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode],
        );
        $this->assertResponseAttributes($this->tester->getCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode]);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    #[CoversApiRequestAttributes('priceMode')]
    public function testGivenAnEmptyCartWhenPatchPriceModeThenTheCartUsesTheNewPriceMode(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_NET,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_NAME,
            expectedIsDefault: true,
            expectedOverride: [static::CART_SHAPE_ATTRIBUTE_PRICE_MODE => PriceConfig::PRICE_MODE_NET],
        );
        $this->assertResponseAttributes($this->tester->getCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_PRICE_MODE => PriceConfig::PRICE_MODE_NET]);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    #[CoversApiRequestAttributes('store')]
    public function testGivenAnotherStoreWhenPatchCartThenTheStoreIsKept(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::STORE => static::OTHER_STORE_NAME,
        ]);

        // Assert — a cart keeps the store it was created in.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded($response, static::CART_NAME, expectedIsDefault: true);
        $this->assertResponseAttributes($this->tester->getCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_STORE => $this->tester->getCurrentStoreName()]);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}')]
    #[CoversApiRequestAttributes('currency')]
    public function testGivenACartWithAnItemWhenPatchCurrencyThenTheCartUsesTheNewCurrency(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $alternativeCurrencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();
        $cartUuid = $this->tester->arrangeCartWithItemPricedInCurrency($alternativeCurrencyCode);

        // Act
        $response = $this->tester->patchCart($cartUuid, [
            RestCartsAttributesTransfer::NAME => static::CART_NAME,
            RestCartsAttributesTransfer::CURRENCY => $alternativeCurrencyCode,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode]);

        $cartDocument = $this->decodeJsonApi($this->tester->getCartIncludingItems($cartUuid));
        $this->assertCount(1, $this->tester->filterIncludedByType($cartDocument, CartsRestApiConfig::RESOURCE_CART_ITEMS));
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenACartWithAnAppliedDiscountWhenGetCartThenEachDiscountCarriesTheDeclaredKeys(): void
    {
        // Arrange — a cart rule and a voucher, so both a rule-based and a code-based entry appear.
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeCartRuleDiscount();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $this->assertSame(
            Response::HTTP_CREATED,
            $this->tester->postCartVoucher($cartUuid, $this->tester->haveValidPercentageVoucherCodeForCurrentStore())->getStatusCode(),
        );

        // Act
        $response = $this->tester->getCart($cartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryElementCarriesTheKeys(
            $this->readAttribute($response, static::CART_SHAPE_ATTRIBUTE_DISCOUNTS),
            static::DISCOUNT_ELEMENT_KEYS,
        );
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAConfiguredSalesOrderThresholdWhenGetCartThenEachThresholdCarriesTheDeclaredKeys(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeSoftMinimumSalesOrderThreshold();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->getCart($cartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryElementCarriesTheKeys(
            $this->readAttribute($response, static::CART_SHAPE_ATTRIBUTE_THRESHOLDS),
            static::THRESHOLD_ELEMENT_KEYS,
        );
    }

    /**
     * @return array<mixed>
     */
    protected function readAttribute(Response $response, string $attributeName): array
    {
        return $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][$attributeName];
    }

    /**
     * @param array<mixed> $elements
     * @param array<string> $expectedKeys
     */
    protected function assertEveryElementCarriesTheKeys(array $elements, array $expectedKeys): void
    {
        $this->assertNotEmpty($elements);

        foreach ($elements as $element) {
            $actualKeys = array_keys($element);
            sort($actualKeys);

            $this->assertSame($expectedKeys, $actualKeys);
        }
    }
}
