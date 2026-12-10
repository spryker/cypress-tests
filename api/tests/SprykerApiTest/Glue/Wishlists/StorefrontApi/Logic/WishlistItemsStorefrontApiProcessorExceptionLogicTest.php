<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Logic;

use Generated\Api\Storefront\WishlistItemsStorefrontResource;
use Spryker\Client\WishlistsRestApi\WishlistsRestApiClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Processor\WishlistItemsStorefrontProcessor;
use Spryker\Shared\WishlistsRestApi\WishlistsRestApiConfig as SharedWishlistsRestApiConfig;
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
 * @group WishlistItemsStorefrontApiProcessorExceptionLogicTest
 * Add your own group annotations below this line
 */
class WishlistItemsStorefrontApiProcessorExceptionLogicTest extends StorefrontApiTestCase
{
    protected const string URI_VARIABLE_WISHLIST_UUID = 'wishlistUuid';

    protected const string URI_VARIABLE_UUID = 'uuid';

    /**
     * Fixture uuids for the parent wishlist and the item under test; the value is opaque to the
     * processor (it forwards them to the stubbed client), only its emptiness matters.
     */
    protected const string WISHLIST_UUID = 'wishlist-uuid';

    protected const string WISHLIST_ITEM_UUID = 'wishlist-item-uuid';

    protected const string EMPTY_WISHLIST_UUID = '';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenARequestWithoutAWishlistUuidWhenAnItemIsPostedThenNotFoundIsReturned(): void
    {
        // Arrange
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
                [static::URI_VARIABLE_WISHLIST_UUID => static::EMPTY_WISHLIST_UUID],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnItemThatCannotBeAddedWhenItIsPostedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveFailedWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
                [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnAddThatReturnsNoItemWhenAnItemIsPostedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'addWishlistItem' => $this->tester->haveSuccessNoWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPostOperation(WishlistItemsStorefrontResource::class),
                [static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnUpdateFailureWithoutAnIdentifierWhenAnItemIsPatchedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlistItem' => $this->tester->haveFailedWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPatchOperation(WishlistItemsStorefrontResource::class),
                [
                    static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                    static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
                ],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAMissingItemWhenAnItemIsPatchedThenNotFoundIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlistItem' => $this->tester->haveFailedWishlistItemResponseTransfer(
                    SharedWishlistsRestApiConfig::ERROR_IDENTIFIER_ITEM_WITH_SKU_NOT_FOUND_IN_WISHLIST,
                ),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPatchOperation(WishlistItemsStorefrontResource::class),
                [
                    static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                    static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
                ],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnUpdateThatReturnsNoItemWhenAnItemIsPatchedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlistItem' => $this->tester->haveSuccessNoWishlistItemResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistItemsStorefrontResource::class),
                $this->tester->getPatchOperation(WishlistItemsStorefrontResource::class),
                [
                    static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                    static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
                ],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAMissingItemWhenAnItemIsDeletedThenNotFoundIsReturned(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'deleteWishlistItem' => $this->tester->haveFailedWishlistItemResponseTransfer(
                    SharedWishlistsRestApiConfig::ERROR_IDENTIFIER_ITEM_WITH_SKU_NOT_FOUND_IN_WISHLIST,
                ),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistItemsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $processor->process(
                null,
                $this->tester->getDeleteOperation(WishlistItemsStorefrontResource::class),
                [
                    static::URI_VARIABLE_WISHLIST_UUID => static::WISHLIST_UUID,
                    static::URI_VARIABLE_UUID => static::WISHLIST_ITEM_UUID,
                ],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }
}
