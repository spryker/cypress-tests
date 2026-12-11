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

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Logic
 * @group WishlistsStorefrontApiProviderLogicTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiProviderLogicTest extends StorefrontApiTestCase
{
    protected const string URI_VARIABLE_UUID = 'uuid';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenAWishlistWithAnItemWhenTheWishlistIsRequestedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransferWithItem();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'getWishlistByFilter' => $this->tester->haveSuccessfulWishlistResponseTransfer($wishlistTransfer),
            ]),
        );
        $provider = $this->tester->getProvider(WishlistsStorefrontProvider::class);

        // Act
        $result = $provider->provide(
            $this->tester->getGetOperation(WishlistsStorefrontResource::class),
            [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertInstanceOf(WishlistsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlist($result);
    }

    public function testGivenStoredWishlistsWhenTheWishlistCollectionIsRequestedThenTheMappedResourceCollectionIsReturned(): void
    {
        // Arrange
        $this->tester->haveWishlistTransfer();
        $this->tester->haveEmptyWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'getWishlistCollection' => $this->tester->haveWishlistCollectionTransfer(),
            ]),
        );
        $provider = $this->tester->getProvider(WishlistsStorefrontProvider::class);

        // Act
        $result = $provider->provide(
            $this->tester->getGetCollectionOperation(WishlistsStorefrontResource::class),
            [],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertIsArray($result);
        $this->assertContainsOnlyInstancesOf(WishlistsStorefrontResource::class, $result);
        $this->tester->assertResourceCollectionMatchesWishlists($result);
    }
}
