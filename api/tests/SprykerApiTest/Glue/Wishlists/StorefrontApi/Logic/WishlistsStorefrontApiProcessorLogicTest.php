<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Logic;

use Generated\Api\Storefront\WishlistsStorefrontResource;
use Spryker\Client\Wishlist\WishlistClientInterface;
use Spryker\Client\WishlistsRestApi\WishlistsRestApiClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Processor\WishlistsStorefrontProcessor;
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
 * @group WishlistsStorefrontApiProcessorLogicTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiProcessorLogicTest extends StorefrontApiTestCase
{
    protected const string RESOURCE_FIELD_NAME = 'name';

    protected const string URI_VARIABLE_UUID = 'uuid';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenACreatableWishlistWhenTheWishlistIsPostedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveSuccessfulWishlistResponseTransfer($wishlistTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistsStorefrontResource::class, [
                static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
            ]),
            $this->tester->getPostOperation(WishlistsStorefrontResource::class),
            [],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertInstanceOf(WishlistsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlist($result);
    }

    public function testGivenAnUpdatableWishlistWhenTheWishlistIsPatchedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $renamedWishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlist' => $this->tester->haveSuccessfulWishlistResponseTransfer($renamedWishlistTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistsStorefrontResource::class, [
                static::RESOURCE_FIELD_NAME => $renamedWishlistTransfer->getName(),
            ]),
            $this->tester->getPatchOperation(WishlistsStorefrontResource::class),
            [static::URI_VARIABLE_UUID => $renamedWishlistTransfer->getUuid()],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertInstanceOf(WishlistsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlist($result);
    }

    public function testGivenAnExistingWishlistWhenTheWishlistIsDeletedThenNoContentIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'deleteWishlist' => $this->tester->haveSuccessfulWishlistResponseTransfer($wishlistTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            null,
            $this->tester->getDeleteOperation(WishlistsStorefrontResource::class),
            [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertNull($result);
    }
}
