<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistItemTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group WishlistsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('wishlists', 'wishlist-items')]
class WishlistsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_UUID = 'uuid';

    protected const string URI_VARIABLE_WISHLIST_UUID = 'wishlistUuid';

    protected const string URI_TEMPLATE_WISHLIST_ITEMS = '/wishlist-items';

    protected WishlistsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->actingAsCustomer($customerTransfer);
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            WishlistTransfer::NAME => WishlistApiTestHelper::WISHLIST_NAME_LIST_WITH_ITEMS,
        ]);
        $sku = $this->tester->haveProduct()->getSkuOrFail();
        $this->persistItem($wishlistTransfer->getUuidOrFail(), $sku);

        $addressesItem = str_contains($operation->uriTemplate, static::URI_TEMPLATE_WISHLIST_ITEMS);

        return new OpenApiExampleReplayContext(
            uriVariables: [
                static::URI_VARIABLE_WISHLIST_UUID => $wishlistTransfer->getUuidOrFail(),
                static::URI_VARIABLE_UUID => $addressesItem ? $sku : $wishlistTransfer->getUuidOrFail(),
            ],
            bodyAttributeOverrides: $addressesItem ? [WishlistItemTransfer::SKU => $sku] : [],
        );
    }

    protected function persistItem(string $wishlistUuid, string $sku): void
    {
        $response = $this->handleApiRequest(
            'POST',
            '/wishlists/' . $wishlistUuid . static::URI_TEMPLATE_WISHLIST_ITEMS,
            (string)json_encode([
                static::JSON_API_KEY_DATA => [
                    static::JSON_API_KEY_TYPE => WishlistsRestApiConfig::RESOURCE_WISHLIST_ITEMS,
                    static::JSON_API_KEY_ATTRIBUTES => [WishlistItemTransfer::SKU => $sku],
                ],
            ]),
        );

        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());
    }
}
