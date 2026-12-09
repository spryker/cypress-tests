<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartsAttributesTransfer;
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
 * Full-layer integration for the guest-carts read and update surface. The guest operations carry no
 * bearer token — the cart owner is the `X-Anonymous-Customer-Unique-Id` header, and a guest cart
 * only comes into existence once an item is added to it.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use CartShapeAssertionsTrait;
    use JsonApiResponseAssertionsTrait;

    protected const string CART_NAME_RENAMED = 'Storefront API renamed cart';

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

    protected const string OTHER_STORE_NAME = 'AT';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/guest-carts')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAGuestCartWhenGetCollectionThenItIsReturned(): void
    {
        // Arrange
        [$cartUuid, $voucher] = $this->arrangeGuestCartWithItemVoucherAndThreshold();

        // Act
        $response = $this->tester->getGuestCarts();

        // Assert - the arranged threshold is not answered here, which contract_coverage_baseline lists.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$cartUuid],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_SHAPE_GUEST_CART_NAME,
            expectedIsDefault: true,
            memberPath: $this->cartMemberPath($response, $cartUuid),
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
        );
    }

    #[CoversApiOperation('GET', '/guest-carts/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAGuestCartWhenGetByUuidThenTheSerializedCartWithSelfLinkIsReturned(): void
    {
        // Arrange
        [$cartUuid, $voucher, $threshold] = $this->arrangeGuestCartWithItemVoucherAndThreshold();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/guest-carts/' . $cartUuid,
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($cartUuid, $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $this->tester->getCurrentStoreName(),
            $data[static::JSON_API_KEY_ATTRIBUTES][RestCartsAttributesTransfer::STORE],
        );

        // The self-link is an absolute IRI the router builds from its RequestContext, whose host is a
        // harness artifact of the reused kernel — assert the uriTemplate path, host-independently.
        $this->assertStringEndsWith(
            '/guest-carts/' . $cartUuid,
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_SHAPE_GUEST_CART_NAME,
            expectedIsDefault: true,
            expectCalculatedTotals: true,
            expectedVoucher: $voucher,
            expectedThreshold: $threshold,
        );
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('name')]
    public function testGivenAGuestCartWhenPatchNameThenItIsRenamed(): void
    {
        // Arrange
        [$cartUuid, $voucher, $threshold] = $this->arrangeGuestCartWithItemVoucherAndThreshold();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/guest-carts/' . $cartUuid,
            $this->tester->encodeGuestCartBody([RestCartsAttributesTransfer::NAME => static::CART_NAME_RENAMED], $cartUuid),
            $this->tester->getAnonymousCustomerHeaders(),
        );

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

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    #[CoversApiRequestAttributes('currency')]
    public function testGivenAnEmptyGuestCartWhenPatchCurrencyThenTheGuestCartUsesTheNewCurrency(): void
    {
        // Arrange
        $cartUuid = $this->tester->arrangeEmptyGuestCart();
        $alternativeCurrencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();

        // Act — the guest update requires no name, so the changed attribute travels alone.
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::CURRENCY => $alternativeCurrencyCode]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_SHAPE_GUEST_CART_NAME,
            expectedIsDefault: true,
            expectedOverride: [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode],
        );
        $this->assertResponseAttributes($this->tester->getGuestCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode]);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    #[CoversApiRequestAttributes('priceMode')]
    public function testGivenAnEmptyGuestCartWhenPatchPriceModeThenTheGuestCartUsesTheNewPriceMode(): void
    {
        // Arrange
        $cartUuid = $this->tester->arrangeEmptyGuestCart();

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_NET]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded(
            $response,
            static::CART_SHAPE_GUEST_CART_NAME,
            expectedIsDefault: true,
            expectedOverride: [static::CART_SHAPE_ATTRIBUTE_PRICE_MODE => PriceConfig::PRICE_MODE_NET],
        );
        $this->assertResponseAttributes($this->tester->getGuestCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_PRICE_MODE => PriceConfig::PRICE_MODE_NET]);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    #[CoversApiRequestAttributes('store')]
    public function testGivenAnotherStoreWhenPatchGuestCartThenTheStoreIsKept(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::STORE => static::OTHER_STORE_NAME]);

        // Assert — a guest cart keeps the store it was created in.
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertCartShapeIsRecorded($response, static::CART_SHAPE_GUEST_CART_NAME, expectedIsDefault: true);
        $this->assertResponseAttributes($this->tester->getGuestCart($cartUuid), [static::CART_SHAPE_ATTRIBUTE_STORE => $this->tester->getCurrentStoreName()]);
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    #[CoversApiRequestAttributes('currency')]
    public function testGivenAGuestCartWithAnItemWhenPatchCurrencyThenTheGuestCartUsesTheNewCurrency(): void
    {
        // Arrange
        $alternativeCurrencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();
        $cartUuid = $this->tester->arrangeGuestCartWithItemPricedInCurrency($alternativeCurrencyCode);

        // Act
        $response = $this->tester->patchGuestCart($cartUuid, [RestCartsAttributesTransfer::CURRENCY => $alternativeCurrencyCode]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [static::CART_SHAPE_ATTRIBUTE_CURRENCY => $alternativeCurrencyCode]);

        $cartDocument = $this->decodeJsonApi($this->tester->getGuestCartIncludingItems($cartUuid));
        $this->assertCount(1, $this->tester->filterIncludedByType($cartDocument, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS));
    }

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}')]
    public function testGivenAGuestCartItemWithoutAPriceInAnotherCurrencyWhenPatchCurrencyThenTheResponseReportsTheRemovedItem(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $currencyCode = $this->tester->getAlternativeCurrencyCodeOfCurrentStore();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/guest-carts/' . $cartUuid,
            $this->tester->encodeGuestCartBody([RestCartsAttributesTransfer::CURRENCY => $currencyCode], $cartUuid),
            $this->tester->getAnonymousCustomerHeaders(),
        );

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
}
