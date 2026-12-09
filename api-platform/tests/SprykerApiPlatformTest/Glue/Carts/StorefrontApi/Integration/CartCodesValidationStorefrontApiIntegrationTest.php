<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the cart-codes resource. Both halves declare the same single rule on
 * their own POST, so each needs its own request.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartCodesValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartCodesValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('cart-codes', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostCartCodeThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartCode($cartUuid, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/cart-codes', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('cart-codes', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostGuestCartCodeThenItIsRejected(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartCode($cartUuid, '', $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }
}
