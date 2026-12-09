<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The cart-rules resource serves no operation of its own — it exists only as an `?include=` target
 * on carts and guest-carts. What is proven here is therefore the compound document: that a cart rule
 * the discount engine actually applied during calculation reaches the response as a fully-formed
 * JSON:API resource.
 *
 * The two promotion-derived attributes — `discountPromotionAbstractSku` and
 * `discountPromotionQuantity` — are deliberately not asserted. They are contributed by the resolver's
 * discount-mapper plugin stack, which this lane resolves to an empty array, so a test claiming them
 * would prove the defect rather than the contract.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartRulesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartRulesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \Spryker\Shared\Discount\DiscountConstants::TYPE_CART_RULE
     */
    protected const string DISCOUNT_TYPE_CART_RULE = 'cart_rule';

    protected const string RESOURCE_TYPE_CART_RULES = 'cart-rules';

    protected const string RELATIONSHIP_CART_RULES = 'cart-rules';

    protected const string URI_CART_RULES = '/cart-rules';

    protected const string ATTRIBUTE_DISPLAY_NAME = 'displayName';

    protected const string ATTRIBUTE_DISCOUNT_TYPE = 'discountType';

    protected const string ATTRIBUTE_AMOUNT = 'amount';

    protected const int CART_RULE_COUNT = 1;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAnAppliedCartRuleWhenTheCartIsRequestedWithTheCartRulesIncludeThenTheRuleIsInTheCompoundDocument(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $displayName = $this->tester->arrangeCartRuleDiscount()['displayName'];
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithCartRulesUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $includedCartRules = $this->filterIncludedCartRules($this->decodeJsonApi($response));

        $this->assertCount(static::CART_RULE_COUNT, $includedCartRules, (string)$response->getContent());

        $cartRule = current($includedCartRules);
        $attributes = $cartRule[static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($displayName, $attributes[static::ATTRIBUTE_DISPLAY_NAME]);
        $this->assertSame(static::DISCOUNT_TYPE_CART_RULE, $attributes[static::ATTRIBUTE_DISCOUNT_TYPE]);
        $this->assertGreaterThan(0, $attributes[static::ATTRIBUTE_AMOUNT]);
        $this->assertSame(
            static::DEFAULT_BASE_URL . static::URI_CART_RULES . '/' . $cartRule[static::JSON_API_KEY_ID],
            $cartRule[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenAnAppliedCartRuleWhenTheCartIsRequestedWithTheCartRulesIncludeThenTheCartLinksToTheRule(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeCartRuleDiscount();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithCartRulesUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $cart = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $relationship = $cart[static::JSON_API_KEY_RELATIONSHIPS][static::RELATIONSHIP_CART_RULES][static::JSON_API_KEY_DATA];
        $includedCartRules = $this->filterIncludedCartRules($this->decodeJsonApi($response));

        $this->assertCount(static::CART_RULE_COUNT, $relationship);
        $this->assertArrayHasKey($relationship[0][static::JSON_API_KEY_ID], $includedCartRules);
    }

    #[CoversApiOperation('GET', '/carts/{uuid}')]
    public function testGivenNoCartRuleWhenTheCartIsRequestedWithTheCartRulesIncludeThenTheCompoundDocumentCarriesNoRules(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildCartWithCartRulesUri($cartUuid));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->filterIncludedCartRules($this->decodeJsonApi($response)));
    }

    protected function buildCartWithCartRulesUri(string $cartUuid): string
    {
        return sprintf('/carts/%s?include=%s', $cartUuid, static::RELATIONSHIP_CART_RULES);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, mixed>> The included cart-rule resources, keyed by their JSON:API id.
     */
    protected function filterIncludedCartRules(array $document): array
    {
        $includedCartRules = [];

        foreach ($document[static::JSON_API_KEY_INCLUDED] ?? [] as $includedResource) {
            if ($includedResource[static::JSON_API_KEY_TYPE] !== static::RESOURCE_TYPE_CART_RULES) {
                continue;
            }

            $includedCartRules[$includedResource[static::JSON_API_KEY_ID]] = $includedResource;
        }

        return $includedCartRules;
    }
}
