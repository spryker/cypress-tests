<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Logic;

use Generated\Api\Storefront\WishlistItemsStorefrontResource;
use Generated\Shared\Transfer\RestWishlistItemsAttributesTransfer;
use Spryker\Client\WishlistsRestApi\WishlistsRestApiClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Processor\WishlistItemsStorefrontProcessor;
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
 * @group WishlistItemsStorefrontApiProcessorLogicTest
 * Add your own group annotations below this line
 */
class WishlistItemsStorefrontApiProcessorLogicTest extends StorefrontApiTestCase
{
    protected const string URI_VARIABLE_WISHLIST_UUID = 'wishlistUuid';

    protected const string URI_VARIABLE_UUID = 'uuid';

    /**
     * Fixture uuids for the parent wishlist and the item under test; the value is opaque to the
     * processor (it forwards them to the stubbed client).
     */
    protected const string WISHLIST_UUID = 'wishlist-uuid';

    protected const string WISHLIST_ITEM_UUID = 'wishlist-item-uuid';

    /**
     * A JSON body that decodes to a non-array (a bare integer), exercising the request-parser's
     * "not an array" guard in {@see WishlistItemsStorefrontProcessor}.
     */
    protected const string NON_ARRAY_REQUEST_BODY = '123';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenAnItemWhenItIsPostedToAWishlistThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $wishlistItemTransfer = $this->tester->haveWishlistItemTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer($wishlistItemTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistItemsStorefrontResource::class, [
                RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
            ]),
            $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
            [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
            $this->tester->getAuthenticatedContextWithAttributes([
                RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
            ]),
        );

        // Assert
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlistItem($result);
    }

    public function testGivenAnItemWithAProductConfigurationWhenItIsPostedToAWishlistThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $wishlistItemTransfer = $this->tester->haveWishlistItemTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer($wishlistItemTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistItemsStorefrontResource::class, [
                RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
            ]),
            $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
            [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
            $this->tester->getAuthenticatedContextWithAttributes([
                RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
                RestWishlistItemsAttributesTransfer::PRODUCT_CONFIGURATION_INSTANCE => [
                    RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
                ],
            ]),
        );

        // Assert
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlistItem($result);
    }

    public function testGivenARequestWithoutABodyWhenAnItemIsPostedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistItemsStorefrontResource::class),
            $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
            [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $result);
    }

    public function testGivenARequestWithANonArrayBodyWhenAnItemIsPostedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistItemsStorefrontResource::class),
            $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
            [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
            $this->tester->getAuthenticatedContextWithRawContent(static::NON_ARRAY_REQUEST_BODY),
        );

        // Assert
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $result);
    }

    public function testGivenAnItemWhenItIsPatchedThenTheMappedResourceIsReturned(): void
    {
        // Arrange
        $wishlistItemTransfer = $this->tester->haveWishlistItemTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer($wishlistItemTransfer),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            $this->tester->getResource(WishlistItemsStorefrontResource::class),
            $this->tester->getPatchOperation(WishlistItemsStorefrontResource::class),
            [
                static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
            ],
            $this->tester->getAuthenticatedContextWithAttributes([
                RestWishlistItemsAttributesTransfer::SKU => $wishlistItemTransfer->getSku(),
            ]),
        );

        // Assert
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $result);
        $this->tester->assertResourceMatchesWishlistItem($result);
    }

    public function testGivenAnExistingItemWhenItIsDeletedThenNoContentIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'deleteWishlistItem' => $this->tester->haveSuccessfulWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act
        $result = $processor->process(
            null,
            $this->tester->getDeleteOperation(WishlistItemsStorefrontResource::class),
            [
                static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
            ],
            $this->tester->getAuthenticatedContext(),
        );

        // Assert
        $this->assertNull($result);
    }
}
