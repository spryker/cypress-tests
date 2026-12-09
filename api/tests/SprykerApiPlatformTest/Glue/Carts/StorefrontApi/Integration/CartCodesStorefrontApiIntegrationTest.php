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
 * Full-layer integration for the cart-codes resource: applying and removing a voucher, on both the
 * authenticated cart and the guest cart. A successful write answers with the parent cart, so the
 * assertion follows the cart uuid rather than the code.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartCodesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartCodesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_CODE = 'code-that-was-never-issued';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/cart-codes')]
    public function testGivenAVoucherWhenPostCartCodeThenTheUpdatedCartIsReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();

        // Act
        $response = $this->tester->postCartCode($cartUuid, $code);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}')]
    public function testGivenAnAppliedVoucherWhenDeleteCartCodeThenItIsRemoved(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postCartCode($cartUuid, $code)->getStatusCode());

        // Act
        $response = $this->tester->deleteCartCode($cartUuid, $code);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('POST', '/guest-carts/{guestCartId}/cart-codes')]
    public function testGivenAVoucherWhenPostGuestCartCodeThenTheUpdatedGuestCartIsReturned(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();

        // Act
        $response = $this->tester->postGuestCartCode($cartUuid, $code, $this->tester->getAnonymousCustomerHeaders());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame($cartUuid, $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('DELETE', '/guest-carts/{guestCartId}/cart-codes/{code}')]
    public function testGivenAnAppliedVoucherWhenDeleteGuestCartCodeThenItIsRemoved(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();
        $code = $this->tester->haveValidPercentageVoucherCodeForCurrentStore();
        $headers = $this->tester->getAnonymousCustomerHeaders();
        $this->assertSame(Response::HTTP_CREATED, $this->tester->postGuestCartCode($cartUuid, $code, $headers)->getStatusCode());

        // Act
        $response = $this->tester->deleteGuestCartCode($cartUuid, $code, $headers);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }

    #[CoversApiOperation('DELETE', '/carts/{cartId}/cart-codes/{code}')]
    public function testGivenAnUnknownCodeWhenDeleteCartCodeThenItRespondsNoContent(): void
    {
        // Arrange — unlike `/vouchers`, removing a code through `/cart-codes` does not check that
        // the cart holds it, so a code the cart never had is removed without effect.
        $this->tester->arrangeAuthenticatedCustomer();
        [$cartUuid] = $this->tester->arrangeCartWithItem();

        // Act
        $response = $this->tester->deleteCartCode($cartUuid, static::UNKNOWN_CODE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
    }
}
