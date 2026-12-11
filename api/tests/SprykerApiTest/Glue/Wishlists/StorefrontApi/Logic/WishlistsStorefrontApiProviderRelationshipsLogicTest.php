<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Logic;

use Generated\Api\Storefront\CustomersStorefrontResource;
use Generated\Api\Storefront\WishlistItemsStorefrontResource;
use Generated\Api\Storefront\WishlistsStorefrontResource;
use Spryker\Client\Wishlist\WishlistClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Relationship\CustomersWishlistsRelationshipResolver;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Relationship\WishlistsWishlistItemsRelationshipResolver;
use Spryker\Service\Serializer\SerializerServiceInterface;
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
 * @group WishlistsStorefrontApiProviderRelationshipsLogicTest
 * Add your own group annotations below this line
 */
class WishlistsStorefrontApiProviderRelationshipsLogicTest extends StorefrontApiTestCase
{
    protected const string WISHLIST_UUID = 'wishlist-uuid';

    protected const string WISHLIST_ITEM_SKU = 'item-sku';

    protected const string ROW_KEY_UUID = 'uuid';

    protected const string ROW_KEY_ID = 'id';

    protected const int EXPECTED_RESOURCE_COUNT = 1;

    protected const int EMPTY_RESOURCE_COUNT = 0;

    protected WishlistsApiPlatformTester $tester;

    public function testGivenACustomerWithWishlistsWhenTheCustomerIsRequestedWithIncludeWishlistsThenTheWishlistsAreIncludedInTheResponse(): void
    {
        // Arrange
        $wishlistTransfer = $this->tester->haveWishlistTransfer();
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class, [
                'getWishlistCollection' => $this->tester->haveWishlistCollectionTransfer($wishlistTransfer),
            ]),
        );
        $relationshipResolver = $this->tester->getRelationshipResolver(CustomersWishlistsRelationshipResolver::class);
        $parentResource = new CustomersStorefrontResource();
        $parentResource->customerReference = $this->tester->haveCustomerTransfer()->getCustomerReference();

        // Act
        $resources = $relationshipResolver->resolve([$parentResource], $this->tester->getContext()->toArray());

        // Assert
        $this->assertCount(static::EXPECTED_RESOURCE_COUNT, $resources);
        $this->assertInstanceOf(WishlistsStorefrontResource::class, $resources[0]);
        $this->tester->assertResourceMatchesWishlist($resources[0], $wishlistTransfer);
    }

    public function testGivenACustomerWithoutAReferenceWhenTheCustomerIsRequestedWithIncludeWishlistsThenNoWishlistsAreIncluded(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class),
        );
        $relationshipResolver = $this->tester->getRelationshipResolver(CustomersWishlistsRelationshipResolver::class);

        // Act
        $resources = $relationshipResolver->resolve(
            [new CustomersStorefrontResource()],
            $this->tester->getContext()->toArray(),
        );

        // Assert
        $this->assertCount(static::EMPTY_RESOURCE_COUNT, $resources);
    }

    public function testGivenANonCustomerParentWhenIncludeWishlistsIsResolvedThenNoWishlistsAreIncluded(): void
    {
        // Arrange
        $this->tester->setService(
            WishlistClientInterface::class,
            $this->tester->createClientStub(WishlistClientInterface::class),
        );
        $relationshipResolver = $this->tester->getRelationshipResolver(CustomersWishlistsRelationshipResolver::class);

        // Act
        $resources = $relationshipResolver->resolve(
            [new WishlistsStorefrontResource()],
            $this->tester->getContext()->toArray(),
        );

        // Assert
        $this->assertCount(static::EMPTY_RESOURCE_COUNT, $resources);
    }

    public function testGivenAWishlistWithItemsWhenTheWishlistIsRequestedWithIncludeWishlistItemsThenTheItemsAreIncludedInTheResponse(): void
    {
        // Arrange
        $this->tester->setService(
            SerializerServiceInterface::class,
            $this->tester->createClientStub(SerializerServiceInterface::class, [
                'denormalize' => fn () => new WishlistItemsStorefrontResource(),
            ]),
        );
        $relationshipResolver = $this->tester->getRelationshipResolver(WishlistsWishlistItemsRelationshipResolver::class);
        $parentResource = new WishlistsStorefrontResource();
        $parentResource->uuid = static::WISHLIST_UUID;
        $parentResource->wishlistItemsRelationshipData = [
            [static::ROW_KEY_UUID => static::WISHLIST_ITEM_SKU, static::ROW_KEY_ID => static::WISHLIST_ITEM_SKU],
        ];

        // Act
        $resources = $relationshipResolver->resolve([$parentResource], $this->tester->getContext()->toArray());

        // Assert
        $this->assertCount(static::EXPECTED_RESOURCE_COUNT, $resources);
        $this->assertInstanceOf(WishlistItemsStorefrontResource::class, $resources[0]);
        $this->assertSame(static::WISHLIST_ITEM_SKU, $resources[0]->uuid);
        $this->assertSame($parentResource, $resources[0]->wishlist);
    }

    public function testGivenANonWishlistParentWhenIncludeWishlistItemsIsResolvedThenNoItemsAreIncluded(): void
    {
        // Arrange
        $this->tester->setService(
            SerializerServiceInterface::class,
            $this->tester->createClientStub(SerializerServiceInterface::class),
        );
        $relationshipResolver = $this->tester->getRelationshipResolver(WishlistsWishlistItemsRelationshipResolver::class);

        // Act
        $resources = $relationshipResolver->resolve(
            [new CustomersStorefrontResource()],
            $this->tester->getContext()->toArray(),
        );

        // Assert
        $this->assertCount(static::EMPTY_RESOURCE_COUNT, $resources);
    }
}
