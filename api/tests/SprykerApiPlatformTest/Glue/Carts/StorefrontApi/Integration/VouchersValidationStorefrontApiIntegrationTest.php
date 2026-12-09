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
 * The validation surface of the vouchers resource. Both halves declare the same single rule on
 * their own POST, so each needs its own request.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group VouchersValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class VouchersValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('vouchers', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostCartVoucherThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->postCartVoucher($cartUuid, '');

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('vouchers', 'code', 'NotBlank')]
    public function testGivenABlankCodeWhenPostGuestCartVoucherThenItIsRejected(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->postGuestCartVoucher($cartUuid, '', $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertValidationFailedForAttribute($response, 'code');
    }
}
