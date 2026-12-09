<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the cart-reorder resource: one POST that rebuilds a cart out of an
 * order the authenticated customer placed earlier.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartReorderStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartReorderStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_CODE_ORDER_NOT_FOUND = '5801';

    protected const string RESPONSE_DETAIL_ORDER_NOT_FOUND = 'cart_reorder.validation.order_not_found';

    /**
     * @uses \Spryker\Glue\CartReorderRestApi\CartReorderRestApiConfig::ERROR_CODE_QUOTE_NOT_PROVIDED
     */
    protected const string RESPONSE_CODE_QUOTE_NOT_PROVIDED = '5802';

    /**
     * @uses \Spryker\Zed\CartReorder\Business\Creator\CartReorderCreator::GLOSSARY_KEY_QUOTE_NOT_PROVIDED
     */
    protected const string RESPONSE_DETAIL_QUOTE_NOT_PROVIDED = 'cart_reorder.validation.quote_not_provided';

    protected const string REORDER_STRATEGY_UNKNOWN = 'non-existing-reorder-strategy';

    /**
     * @uses \Spryker\Zed\MultiCart\Communication\Plugin\CartReorder\NewPersistentCartReorderQuoteProviderStrategyPlugin::REORDER_STRATEGY_NEW
     */
    protected const string REORDER_STRATEGY_NEW = 'new';

    protected const string ATTRIBUTE_REORDER_STRATEGY = 'reorderStrategy';

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected const string ATTRIBUTE_IS_AMENDMENT = 'isAmendment';

    protected const string ATTRIBUTE_AMENDMENT_ORDER_REFERENCE = 'amendmentOrderReference';

    protected const string RESOURCE_TYPE_CARTS = 'carts';

    protected const string UNKNOWN_ORDER_REFERENCE = 'DE--order-that-was-never-placed';

    protected const string ORDER_REFERENCE_BLANK = '';

    /**
     * @uses \Spryker\Glue\CartReorderRestApi\CartReorderRestApiConfig::ERROR_CODE_ORDER_NOT_FOUND
     */
    protected const string ERROR_CODE_ORDER_NOT_FOUND = '5801';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/cart-reorder')]
    #[CoversApiRequestAttributes]
    public function testGivenAPlacedOrderWhenPostCartReorderThenANewCartIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $orderReference = $this->tester->arrangeReorderableOrder($customerTransfer);

        // Act
        $response = $this->tester->postCartReorder([
            static::ATTRIBUTE_ORDER_REFERENCE => $orderReference,
            static::ATTRIBUTE_REORDER_STRATEGY => static::REORDER_STRATEGY_NEW,
            static::ATTRIBUTE_IS_AMENDMENT => false,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertNotEmpty($data[static::JSON_API_KEY_ID]);
        $this->assertSame(static::RESOURCE_TYPE_CARTS, $data[static::JSON_API_KEY_TYPE]);
        $this->assertNull($data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_AMENDMENT_ORDER_REFERENCE] ?? null);

        $cartResponse = $this->tester->getCartIncludingItems($data[static::JSON_API_KEY_ID]);
        $this->assertRespondsWithStatus($cartResponse, Response::HTTP_OK);
        $this->assertCount(1, $this->findIncludedResources($cartResponse, CartsRestApiConfig::RESOURCE_CART_ITEMS));
    }

    #[CoversApiOperation('POST', '/cart-reorder')]
    public function testGivenAPlacedOrderWhenPostCartReorderTwiceWithTheNewStrategyThenEachReorderCreatesItsOwnCart(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $orderReference = $this->tester->arrangeReorderableOrder($customerTransfer);
        $attributes = [
            static::ATTRIBUTE_ORDER_REFERENCE => $orderReference,
            static::ATTRIBUTE_REORDER_STRATEGY => static::REORDER_STRATEGY_NEW,
        ];
        $firstResponse = $this->tester->postCartReorder($attributes);

        // Act
        $secondResponse = $this->tester->postCartReorder($attributes);

        // Assert
        $this->assertRespondsWithStatus($firstResponse, Response::HTTP_CREATED);
        $this->assertRespondsWithStatus($secondResponse, Response::HTTP_CREATED);
        $this->assertNotSame(
            $this->decodeJsonApi($firstResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
            $this->decodeJsonApi($secondResponse)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
        );
    }

    #[CoversApiOperation('POST', '/cart-reorder', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownReorderStrategyWhenPostCartReorderThenItRespondsQuoteNotProvided(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $orderReference = $this->tester->arrangeReorderableOrder($customerTransfer);

        // Act
        $response = $this->tester->postCartReorder([
            static::ATTRIBUTE_ORDER_REFERENCE => $orderReference,
            static::ATTRIBUTE_REORDER_STRATEGY => static::REORDER_STRATEGY_UNKNOWN,
        ]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            static::RESPONSE_CODE_QUOTE_NOT_PROVIDED,
            static::RESPONSE_DETAIL_QUOTE_NOT_PROVIDED,
        );
    }

    #[CoversApiOperation('POST', '/cart-reorder')]
    public function testGivenAnAmendableOrderWhenPostCartReorderAsAmendmentThenTheAmendmentCartIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $orderReference = $this->tester->arrangeAmendableOrder($customerTransfer);

        // Act
        $response = $this->tester->postCartReorder([
            static::ATTRIBUTE_ORDER_REFERENCE => $orderReference,
            static::ATTRIBUTE_IS_AMENDMENT => true,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame(static::RESOURCE_TYPE_CARTS, $data[static::JSON_API_KEY_TYPE]);
        $this->assertSame($orderReference, $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_AMENDMENT_ORDER_REFERENCE]);
    }

    #[CoversApiOperation('POST', '/cart-reorder', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCartReorderThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postCartReorder([static::ATTRIBUTE_ORDER_REFERENCE => static::UNKNOWN_ORDER_REFERENCE]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/cart-reorder', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCartReorderThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postCartReorder([static::ATTRIBUTE_ORDER_REFERENCE => static::UNKNOWN_ORDER_REFERENCE]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/cart-reorder', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnUnknownOrderReferenceWhenPostCartReorderThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCartReorder([static::ATTRIBUTE_ORDER_REFERENCE => static::UNKNOWN_ORDER_REFERENCE]);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            static::RESPONSE_CODE_ORDER_NOT_FOUND,
            static::RESPONSE_DETAIL_ORDER_NOT_FOUND,
        );
        $this->assertSame(
            static::ERROR_CODE_ORDER_NOT_FOUND,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_CODE],
        );
    }

    #[CoversApiOperation('POST', '/cart-reorder', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('cart-reorder', 'orderReference', 'NotBlank')]
    public function testGivenABlankOrderReferenceWhenPostCartReorderThenTheValidationFails(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCartReorder([static::ATTRIBUTE_ORDER_REFERENCE => static::ORDER_REFERENCE_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_ORDER_REFERENCE);
    }
}
