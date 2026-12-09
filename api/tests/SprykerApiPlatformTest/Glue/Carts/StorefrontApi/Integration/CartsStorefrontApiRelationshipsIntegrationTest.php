<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\DiscountPromotionTransfer;
use Generated\Shared\Transfer\GiftCardTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every relationship a customer cart and a guest cart render on request, read off one cart that
 * carries each of them: a plain item, a product bundle, an applied cart rule, an offered
 * promotion, a redeemed voucher and a redeemed gift card - and, for a customer cart, a share with
 * a company user under a permission group.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CartsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RELATIONSHIP_ITEMS = 'items';

    protected const string RELATIONSHIP_GUEST_CART_ITEMS = 'guest-cart-items';

    protected const string RELATIONSHIP_BUNDLE_ITEMS = 'bundle-items';

    protected const string RELATIONSHIP_CART_RULES = 'cart-rules';

    protected const string RELATIONSHIP_GIFT_CARDS = 'gift-cards';

    protected const string RELATIONSHIP_PROMOTIONAL_ITEMS = 'promotional-items';

    protected const string RELATIONSHIP_VOUCHERS = 'vouchers';

    protected const string RELATIONSHIP_SHARED_CARTS = 'shared-carts';

    protected const string RELATIONSHIP_CART_PERMISSION_GROUPS = 'cart-permission-groups';

    protected const string INCLUDE_CART_RELATIONSHIPS = 'items,bundle-items,cart-rules,gift-cards,promotional-items,vouchers,shared-carts,cart-permission-groups';

    protected const string INCLUDE_GUEST_CART_RELATIONSHIPS = 'guest-cart-items,bundle-items,cart-rules,gift-cards,promotional-items,vouchers';

    protected const string KEY_CART_UUID = 'cartUuid';

    protected const string KEY_ITEM_GROUP_KEY = 'itemGroupKey';

    protected const string KEY_BUNDLE_SKU = 'bundleSku';

    protected const string KEY_CART_RULE_ID = 'cartRuleId';

    protected const string KEY_PROMOTION_UUID = 'promotionUuid';

    protected const string KEY_VOUCHER_CODE = 'voucherCode';

    protected const string KEY_GIFT_CARD_CODE = 'giftCardCode';

    protected const string KEY_SHARED_CART_UUID = 'sharedCartUuid';

    protected const string KEY_CART_PERMISSION_GROUP_ID = 'cartPermissionGroupId';

    protected const int QUANTITY_ONE = 1;

    protected const string GIFT_CARD_NAME = 'Storefront API gift card';

    protected const int GIFT_CARD_VALUE = 5000;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    #[CoversApiIncludes('items', 'bundle-items', 'cart-rules', 'gift-cards', 'promotional-items', 'vouchers', 'shared-carts', 'cart-permission-groups')]
    public function testGivenACartCarryingEveryRelationshipWhenGetItWithEveryIncludeThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $fixture = $this->arrangeCartCarryingEveryRelationship();

        // Act
        $response = $this->tester->getCart($fixture[static::KEY_CART_UUID] . '?include=' . static::INCLUDE_CART_RELATIONSHIPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_ITEMS, [$fixture[static::KEY_ITEM_GROUP_KEY]]);
        $this->assertCartCodeAndBundleRelationshipsAreIncluded($response, $fixture);
        $this->assertSharingRelationshipsAreIncluded($response, $fixture);
    }

    #[CoversApiOperation('GET', '/carts')]
    #[CoversApiIncludes('items', 'bundle-items', 'cart-rules', 'gift-cards', 'promotional-items', 'vouchers', 'shared-carts', 'cart-permission-groups')]
    public function testGivenACartCarryingEveryRelationshipWhenGetTheCollectionWithEveryIncludeThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $fixture = $this->arrangeCartCarryingEveryRelationship();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/carts?include=' . static::INCLUDE_CART_RELATIONSHIPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_ITEMS, [$fixture[static::KEY_ITEM_GROUP_KEY]]);
        $this->assertCartCodeAndBundleRelationshipsAreIncluded($response, $fixture);
        $this->assertSharingRelationshipsAreIncluded($response, $fixture);
    }

    #[CoversApiOperation('GET', '/guest-carts/{uuid}')]
    #[CoversApiIncludes('guest-cart-items', 'bundle-items', 'cart-rules', 'gift-cards', 'promotional-items', 'vouchers')]
    public function testGivenAGuestCartCarryingEveryRelationshipWhenGetItWithEveryIncludeThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $fixture = $this->arrangeGuestCartCarryingEveryRelationship();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf('/guest-carts/%s?include=%s', $fixture[static::KEY_CART_UUID], static::INCLUDE_GUEST_CART_RELATIONSHIPS),
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_GUEST_CART_ITEMS, [$fixture[static::KEY_ITEM_GROUP_KEY]]);
        $this->assertCartCodeAndBundleRelationshipsAreIncluded($response, $fixture);
    }

    #[CoversApiOperation('GET', '/guest-carts')]
    #[CoversApiIncludes('guest-cart-items', 'bundle-items', 'cart-rules', 'gift-cards', 'promotional-items', 'vouchers')]
    public function testGivenAGuestCartCarryingEveryRelationshipWhenGetTheCollectionWithEveryIncludeThenEachRelatedResourceIsIncluded(): void
    {
        // Arrange
        $fixture = $this->arrangeGuestCartCarryingEveryRelationship();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/guest-carts?include=' . static::INCLUDE_GUEST_CART_RELATIONSHIPS,
            null,
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_GUEST_CART_ITEMS, [$fixture[static::KEY_ITEM_GROUP_KEY]]);
        $this->assertCartCodeAndBundleRelationshipsAreIncluded($response, $fixture);
    }

    /**
     * @param array<string, string> $fixture
     */
    protected function assertCartCodeAndBundleRelationshipsAreIncluded(Response $response, array $fixture): void
    {
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_BUNDLE_ITEMS, [$fixture[static::KEY_BUNDLE_SKU]]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CART_RULES, [$fixture[static::KEY_CART_RULE_ID]]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_GIFT_CARDS, [$fixture[static::KEY_GIFT_CARD_CODE]]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_PROMOTIONAL_ITEMS, [$fixture[static::KEY_PROMOTION_UUID]]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_VOUCHERS, [$fixture[static::KEY_VOUCHER_CODE]]);
    }

    /**
     * @param array<string, string> $fixture
     */
    protected function assertSharingRelationshipsAreIncluded(Response $response, array $fixture): void
    {
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_SHARED_CARTS, [$fixture[static::KEY_SHARED_CART_UUID]]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CART_PERMISSION_GROUPS, [$fixture[static::KEY_CART_PERMISSION_GROUP_ID]]);
    }

    /**
     * @return array<string, string>
     */
    protected function arrangeCartCarryingEveryRelationship(): array
    {
        $discountFixture = $this->arrangeCartRuleAndPromotion();
        $bundleSku = $this->tester->arrangeProductBundle()['bundleSku'];
        [$cartUuid, $itemGroupKey] = $this->tester->arrangeCartWithItem();

        $this->assertRespondsWithStatus(
            $this->tester->postCartItem($cartUuid, [
                RestCartItemsAttributesTransfer::SKU => $bundleSku,
                RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            ]),
            Response::HTTP_CREATED,
        );

        $voucherCode = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertRespondsWithStatus($this->tester->postCartVoucher($cartUuid, $voucherCode), Response::HTTP_CREATED);

        $giftCardCode = $this->haveActiveGiftCard()->getCodeOrFail();
        $this->assertRespondsWithStatus($this->tester->postCartCode($cartUuid, $giftCardCode), Response::HTTP_CREATED);

        $share = $this->tester->arrangeShareOfCart($cartUuid);

        return $discountFixture + [
            static::KEY_SHARED_CART_UUID => $share['sharedCartUuid'],
            static::KEY_CART_PERMISSION_GROUP_ID => (string)$share['idCartPermissionGroup'],
            static::KEY_CART_UUID => $cartUuid,
            static::KEY_ITEM_GROUP_KEY => $itemGroupKey,
            static::KEY_BUNDLE_SKU => $bundleSku,
            static::KEY_VOUCHER_CODE => $voucherCode,
            static::KEY_GIFT_CARD_CODE => $giftCardCode,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function arrangeGuestCartCarryingEveryRelationship(): array
    {
        $discountFixture = $this->arrangeCartRuleAndPromotion();
        $bundleSku = $this->tester->arrangeProductBundle()['bundleSku'];
        [$cartUuid, $itemGroupKey] = $this->tester->arrangeGuestCartWithItem();
        $anonymousCustomerHeaders = $this->tester->getAnonymousCustomerHeaders();

        $this->assertRespondsWithStatus(
            $this->tester->handleApiRequest(
                'POST',
                sprintf('/guest-carts/%s/%s', $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
                $this->tester->encodeGuestCartItemBody([
                    RestCartItemsAttributesTransfer::SKU => $bundleSku,
                    RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
                ]),
                $anonymousCustomerHeaders,
            ),
            Response::HTTP_CREATED,
        );

        $voucherCode = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertRespondsWithStatus(
            $this->tester->postGuestCartVoucher($cartUuid, $voucherCode, $anonymousCustomerHeaders),
            Response::HTTP_CREATED,
        );

        $giftCardCode = $this->haveActiveGiftCard()->getCodeOrFail();
        $this->assertRespondsWithStatus(
            $this->tester->postGuestCartCode($cartUuid, $giftCardCode, $anonymousCustomerHeaders),
            Response::HTTP_CREATED,
        );

        return $discountFixture + [
            static::KEY_CART_UUID => $cartUuid,
            static::KEY_ITEM_GROUP_KEY => $itemGroupKey,
            static::KEY_BUNDLE_SKU => $bundleSku,
            static::KEY_VOUCHER_CODE => $voucherCode,
            static::KEY_GIFT_CARD_CODE => $giftCardCode,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function arrangeCartRuleAndPromotion(): array
    {
        $cartRuleId = (string)$this->tester->arrangeCartRuleDiscount()['id'];
        $promotionalAbstractSku = $this->tester->arrangeSellableProduct()->getAbstractSkuOrFail();

        $discountPromotionTransfer = $this->tester->haveDiscountPromotion([
            DiscountPromotionTransfer::FK_DISCOUNT => $this->tester->arrangeCartRuleDiscount()['id'],
            DiscountPromotionTransfer::ABSTRACT_SKU => $promotionalAbstractSku,
            DiscountPromotionTransfer::ABSTRACT_SKUS => [$promotionalAbstractSku],
            DiscountPromotionTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        return [
            static::KEY_CART_RULE_ID => $cartRuleId,
            static::KEY_PROMOTION_UUID => $discountPromotionTransfer->getUuidOrFail(),
        ];
    }

    protected function haveActiveGiftCard(): GiftCardTransfer
    {
        return $this->tester->haveActiveGiftCard(
            static::GIFT_CARD_NAME,
            static::GIFT_CARD_VALUE,
            $this->tester->getCurrentCurrencyCode(),
        );
    }
}
