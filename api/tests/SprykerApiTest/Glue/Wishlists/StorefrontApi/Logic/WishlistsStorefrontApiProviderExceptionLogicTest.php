<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Logic;

use Generated\Api\Storefront\WishlistsStorefrontResource;
use Spryker\Client\Wishlist\WishlistClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Provider\WishlistsStorefrontProvider;
use SprykerApiTest\Glue\Wishlists\WishlistsApiPlatformTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Logic
 * @group WishlistsStorefrontApiProviderExceptionLogicTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiProviderExceptionLogicTest extends StorefrontApiTestCase
{
    protected const string URI_VARIABLE_UUID = 'uuid';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenAMissingWishlistWhenTheWishlistIsRequestedThenNotFoundIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'getWishlistByFilter' => $this->tester->haveFailedWishlistResponseTransfer(),
            ]),
        );
        $provider = $this->tester->getProvider(WishlistsStorefrontProvider::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $provider->provide(
                $this->tester->getGetOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenALookupThatReturnsNoWishlistWhenTheWishlistIsRequestedThenNotFoundIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'getWishlistByFilter' => $this->tester->haveSuccessNoWishlistResponseTransfer(),
            ]),
        );
        $provider = $this->tester->getProvider(WishlistsStorefrontProvider::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $provider->provide(
                $this->tester->getGetOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }
}
