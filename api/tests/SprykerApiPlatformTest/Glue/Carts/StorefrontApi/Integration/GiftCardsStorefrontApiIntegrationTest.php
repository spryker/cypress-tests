<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\GiftCardTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\GiftCardsRestApi\GiftCardsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=gift-cards` on the carts resource — the gift-cards
 * resource has no operations of its own and is reachable only as a compound-document member of a
 * cart that has a gift card applied.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GiftCardsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GiftCardsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_VALUE = 'value';

    protected const string ATTRIBUTE_CURRENCY_ISO_CODE = 'currencyIsoCode';

    protected const string ATTRIBUTE_IS_ACTIVE = 'isActive';

    protected const string GIFT_CARD_NAME = 'Storefront API gift card';

    protected const int GIFT_CARD_VALUE = 5000;

    protected const int GIFT_CARD_COUNT = 1;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenACartWithAnAppliedGiftCardWhenGetWithGiftCardsIncludeThenTheGiftCardIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $giftCardTransfer = $this->arrangeAppliedGiftCard($cartUuid);

        // Act
        $response = $this->tester->getCart($cartUuid . '?include=' . GiftCardsRestApiConfig::RESOURCE_GIFT_CARDS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][GiftCardsRestApiConfig::RESOURCE_GIFT_CARDS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::GIFT_CARD_COUNT, $linkage);
        $this->assertSame($giftCardTransfer->getCodeOrFail(), $linkage[0][static::JSON_API_KEY_ID]);
        $this->assertSame(GiftCardsRestApiConfig::RESOURCE_GIFT_CARDS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $includedResource = $this->findIncludedResource($response, GiftCardsRestApiConfig::RESOURCE_GIFT_CARDS);
        $this->assertSame($giftCardTransfer->getCodeOrFail(), $includedResource[static::JSON_API_KEY_ID]);

        $attributes = $includedResource[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(static::GIFT_CARD_NAME, $attributes[static::ATTRIBUTE_NAME]);
        $this->assertSame(static::GIFT_CARD_VALUE, $attributes[static::ATTRIBUTE_VALUE]);
        $this->assertSame($this->tester->getCurrentCurrencyCode(), $attributes[static::ATTRIBUTE_CURRENCY_ISO_CODE]);
        $this->assertTrue($attributes[static::ATTRIBUTE_IS_ACTIVE]);

        $this->assertStringEndsWith(
            '/' . GiftCardsRestApiConfig::RESOURCE_GIFT_CARDS . '/' . $giftCardTransfer->getCodeOrFail(),
            $includedResource[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    /**
     * The gift card reaches the quote as a cart code, the same way a customer redeems one — the
     * cart-code stack looks the code up and puts the gift card on the quote the cart resource reads.
     */
    protected function arrangeAppliedGiftCard(string $cartUuid): GiftCardTransfer
    {
        $giftCardTransfer = $this->tester->haveActiveGiftCard(
            static::GIFT_CARD_NAME,
            static::GIFT_CARD_VALUE,
            $this->tester->getCurrentCurrencyCode(),
        );

        $response = $this->tester->postCartCode($cartUuid, $giftCardTransfer->getCodeOrFail());
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        return $giftCardTransfer;
    }
}
