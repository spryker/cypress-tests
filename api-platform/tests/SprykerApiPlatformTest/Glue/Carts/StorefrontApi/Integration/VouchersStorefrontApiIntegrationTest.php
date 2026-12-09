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
 * Full-layer integration for the vouchers resource: applying and removing a discount voucher on
 * both the authenticated cart and the guest cart. A successful write answers with the parent cart,
 * so the assertion follows the cart uuid rather than the code.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group VouchersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class VouchersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/vouchers')]
    public function testGivenAVoucherWhenPostCartVoucherThenTheUpdatedCartIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();

        // Act
        $response = $this->tester->postCartVoucher($cartUuid, $code);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/vouchers/{code}')]
    public function testGivenAnAppliedVoucherWhenDeleteCartVoucherThenItIsRemoved(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postCartVoucher($cartUuid, $code)->getStatusCode());

        // Act
        $response = $this->tester->deleteCartVoucher($cartUuid, $code);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/vouchers')]
    public function testGivenAVoucherWhenPostGuestCartVoucherThenTheUpdatedGuestCartIsReturned(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();

        // Act
        $response = $this->tester->postGuestCartVoucher($cartUuid, $code, $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/vouchers/{code}')]
    public function testGivenAnAppliedVoucherWhenDeleteGuestCartVoucherThenItIsRemoved(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $headers = $this->tester->getAnonymousCustomerHeaders();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postGuestCartVoucher($cartUuid, $code, $headers)->getStatusCode());

        // Act
        $response = $this->tester->deleteGuestCartVoucher($cartUuid, $code, $headers);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }
}
