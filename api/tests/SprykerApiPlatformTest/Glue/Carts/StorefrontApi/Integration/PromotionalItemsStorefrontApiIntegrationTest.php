<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The promotional-items resource serves no operation of its own — it exists only as an `?include=`
 * target on carts and guest-carts. What is proven here is therefore the compound document: that a
 * promotion the discount engine offered against the cart during calculation reaches the response as
 * a fully-formed JSON:API resource - and that a client claims the offer by adding the promotional
 * product with the promotion's id, which applies the promotion's own discount.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group PromotionalItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class PromotionalItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE_PROMOTIONAL_ITEMS = 'promotional-items';

    protected const string RELATIONSHIP_PROMOTIONAL_ITEMS = 'promotional-items';

    protected const string URI_PROMOTIONAL_ITEMS = '/promotional-items';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const int PROMOTION_QUANTITY = 2;

    protected const int PROMOTIONAL_ITEM_COUNT = 1;

    protected const int QUANTITY_ONE = 1;

    protected const string ATTRIBUTE_ID_PROMOTIONAL_ITEM = 'idPromotionalItem';

    protected const string ATTRIBUTE_DISCOUNTS = 'discounts';

    protected const string ATTRIBUTE_DISPLAY_NAME = 'displayName';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAnOfferedPromotionWhenTheCartIsRequestedWithThePromotionalItemsIncludeThenThePromotionIsInTheCompoundDocument(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $promotionFixture = $this->tester->arrangePromotionalItem(static::PROMOTION_QUANTITY);
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithPromotionalItemsUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $includedPromotionalItems = $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_PROMOTIONAL_ITEMS);

        $this->assertCount(static::PROMOTIONAL_ITEM_COUNT, $includedPromotionalItems, (string)$response->getContent());
        $this->assertArrayHasKey($promotionFixture['uuid'], $includedPromotionalItems, (string)$response->getContent());

        $promotionalItem = $includedPromotionalItems[$promotionFixture['uuid']];
        $attributes = $promotionalItem[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($promotionFixture['abstractSku'], $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame(static::PROMOTION_QUANTITY, $attributes[static::ATTRIBUTE_QUANTITY]);
        $this->assertSame(
            static::DEFAULT_BASE_URL . static::URI_PROMOTIONAL_ITEMS . '/' . $promotionFixture['uuid'],
            $promotionalItem[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAnOfferedPromotionWhenTheCartIsRequestedWithThePromotionalItemsIncludeThenTheCartLinksToThePromotion(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $promotionFixture = $this->tester->arrangePromotionalItem(static::PROMOTION_QUANTITY);
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithPromotionalItemsUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $cart = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $relationship = $cart[static::JSON_API_KEY_RELATIONSHIPS][static::RELATIONSHIP_PROMOTIONAL_ITEMS][static::JSON_API_KEY_DATA];

        $this->assertCount(static::PROMOTIONAL_ITEM_COUNT, $relationship);
        $this->assertSame($promotionFixture['uuid'], $relationship[0][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenNoPromotionWhenTheCartIsRequestedWithThePromotionalItemsIncludeThenTheCompoundDocumentCarriesNoPromotions(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithPromotionalItemsUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->tester->filterIncludedByType($this->decodeJsonApi($response), static::RESOURCE_TYPE_PROMOTIONAL_ITEMS));
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/items')]
    #[CoversApiRequestAttributes('idPromotionalItem')]
    public function testGivenAnOfferedPromotionWhenPostItsProductWithThePromotionIdThenThePromotionDiscountIsApplied(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $promotionFixture = $this->tester->arrangePromotionalItem(static::PROMOTION_QUANTITY);
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartItem($cartUuid, $this->buildPromotionalItemAttributes($promotionFixture));

        // Assert
        $this->assertThePromotionDiscountIsApplied($response, $promotionFixture);
    }

    #[CoversApiOperation('POST', '/guest-cart-items')]
    #[CoversApiRequestAttributes('idPromotionalItem')]
    public function testGivenAGuestCartWithAnOfferedPromotionWhenPostItsProductWithThePromotionIdThenThePromotionDiscountIsApplied(): void
    {
        // Arrange
        $promotionFixture = $this->tester->arrangePromotionalItem(static::PROMOTION_QUANTITY);
        $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartItem($this->buildPromotionalItemAttributes($promotionFixture));

        // Assert
        $this->assertThePromotionDiscountIsApplied($response, $promotionFixture);
    }

    #[CoversApiOperation('POST', '/guest-carts/{cartId}/guest-cart-items')]
    #[CoversApiRequestAttributes('idPromotionalItem')]
    public function testGivenAGuestCartWithAnOfferedPromotionWhenPostItsProductWithThePromotionIdToTheCartThenThePromotionDiscountIsApplied(): void
    {
        // Arrange
        $promotionFixture = $this->tester->arrangePromotionalItem(static::PROMOTION_QUANTITY);
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf('/guest-carts/%s/%s', $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
            $this->tester->encodeGuestCartItemBody($this->buildPromotionalItemAttributes($promotionFixture)),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertThePromotionDiscountIsApplied($response, $promotionFixture);
    }

    /**
     * @param array<string, string> $promotionFixture
     *
     * @return array<string, mixed>
     */
    protected function buildPromotionalItemAttributes(array $promotionFixture): array
    {
        return [
            RestCartItemsAttributesTransfer::SKU => $promotionFixture['sku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
            static::ATTRIBUTE_ID_PROMOTIONAL_ITEM => $promotionFixture['uuid'],
        ];
    }

    /**
     * @param array<string, string> $promotionFixture
     */
    protected function assertThePromotionDiscountIsApplied(Response $response, array $promotionFixture): void
    {
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            [$promotionFixture['displayName']],
            array_column(
                $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_DISCOUNTS],
                static::ATTRIBUTE_DISPLAY_NAME,
            ),
        );
    }

    protected function buildCartWithPromotionalItemsUri(string $cartUuid): string
    {
        return sprintf('/carts/%s?include=%s', $cartUuid, static::RELATIONSHIP_PROMOTIONAL_ITEMS);
    }
}
