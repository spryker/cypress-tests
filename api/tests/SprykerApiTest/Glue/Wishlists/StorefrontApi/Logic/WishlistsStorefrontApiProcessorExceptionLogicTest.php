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
use Spryker\Shared\WishlistsRestApi\WishlistsRestApiConfig as SharedWishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiPlatformTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives every arm of {@see \Spryker\Glue\WishlistsRestApi\Api\Storefront\Exception\WishlistsExceptionFactory}
 * that the wishlist write operations reach, through the processor's public `process()` seam — so the
 * factory needs no dedicated collaborator test.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Logic
 * @group WishlistsStorefrontApiProcessorExceptionLogicTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiProcessorExceptionLogicTest extends StorefrontApiTestCase
{
    protected const string RESOURCE_FIELD_NAME = 'name';

    protected const string URI_VARIABLE_UUID = 'uuid';

    /**
     * A raw validation string the factory does not map, so `createExceptionFromRawError()` takes its
     * default arm (unknown error). Deliberately not one of the module's contract strings.
     */
    protected const string RAW_ERROR_UNMAPPED = 'wishlist.validation.error.unmapped';

    /**
     * An error identifier absent from the config mapping, so `createExceptionFromErrorIdentifier()`
     * takes its unknown-error fallback. Deliberately not one of the module's `ERROR_IDENTIFIER_*`.
     */
    protected const string ERROR_IDENTIFIER_UNMAPPED = 'ERROR_IDENTIFIER_UNMAPPED';

    protected WishlistsApiPlatformTester $tester;

    public function testGivenAnAlreadyUsedWishlistNameWhenTheWishlistIsPostedThenBadRequestIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveDuplicateNameWishlistResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_BAD_REQUEST,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPostOperation(WishlistsStorefrontResource::class),
                [],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAMalformedWishlistNameWhenTheWishlistIsPostedThenBadRequestIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveWrongFormatNameWishlistResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_BAD_REQUEST,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPostOperation(WishlistsStorefrontResource::class),
                [],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnUnmappedValidationErrorWhenTheWishlistIsPostedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveWishlistResponseWithRawError(static::RAW_ERROR_UNMAPPED),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPostOperation(WishlistsStorefrontResource::class),
                [],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenACreateThatFailsWithoutErrorsWhenTheWishlistIsPostedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveFailedWishlistResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPostOperation(WishlistsStorefrontResource::class),
                [],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenACreateThatReturnsNoWishlistWhenTheWishlistIsPostedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'validateAndCreateWishlist' => $this->tester->haveSuccessNoWishlistResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPostOperation(WishlistsStorefrontResource::class),
                [],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnAlreadyUsedWishlistNameWhenTheWishlistIsPatchedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlist' => $this->tester->haveFailedWishlistResponseTransfer(
                    SharedWishlistsRestApiConfig::ERROR_IDENTIFIER_WISHLIST_NAME_ALREADY_EXIST,
                ),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPatchOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnUpdateThatReturnsNoWishlistWhenTheWishlistIsPatchedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'updateWishlist' => $this->tester->haveSuccessNoWishlistResponseTransfer(),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                $this->tester->getResource(WishlistsStorefrontResource::class, [
                    static::RESOURCE_FIELD_NAME => $wishlistTransfer->getName(),
                ]),
                $this->tester->getPatchOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAMissingWishlistWhenTheWishlistIsDeletedThenNotFoundIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'deleteWishlist' => $this->tester->haveFailedWishlistResponseTransfer(
                    SharedWishlistsRestApiConfig::ERROR_IDENTIFIER_WISHLIST_NOT_FOUND,
                ),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_NOT_FOUND,
            fn () => $processor->process(
                null,
                $this->tester->getDeleteOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }

    public function testGivenAnUnmappedErrorIdentifierWhenTheWishlistIsDeletedThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistsRestApiClientInterface::class,
            $this->tester->createClientStub(WishlistsRestApiClientInterface::class, [
                'deleteWishlist' => $this->tester->haveFailedWishlistResponseTransfer(static::ERROR_IDENTIFIER_UNMAPPED),
            ]),
        );
        $processor = $this->tester->getProcessor(WishlistsStorefrontProcessor::class);

        // Act & Assert
        $this->tester->assertThrowsGlueApiExceptionWithStatus(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            fn () => $processor->process(
                null,
                $this->tester->getDeleteOperation(WishlistsStorefrontResource::class),
                [static::URI_VARIABLE_UUID => $wishlistTransfer->getUuid()],
                $this->tester->getAuthenticatedContext(),
            ),
        );
    }
}
