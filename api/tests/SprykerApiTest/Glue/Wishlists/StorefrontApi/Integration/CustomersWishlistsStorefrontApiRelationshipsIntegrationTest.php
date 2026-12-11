<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\StorefrontApi\Integration;

use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\CustomersRestApi\CustomersRestApiConfig;
use Spryker\Glue\WishlistsRestApi\WishlistsRestApiConfig;
use SprykerApiTest\Glue\Wishlists\WishlistsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the wishlists relationship of the customers resource. It lives in the
 * Wishlists module, so a shop without wishlists skips it together with the rest of the module.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Wishlists
 * @group StorefrontApi
 * @group Integration
 * @group CustomersWishlistsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class CustomersWishlistsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected WishlistsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customers')]
    #[CoversApiIncludes(WishlistsRestApiConfig::RESOURCE_WISHLISTS)]
    public function testGivenACustomerWithAWishlistWhenGetTheCollectionWithWishlistsIncludedThenTheWishlistIsIncludedAndLinked(): void
    {
        // Arrange
        [$customerTransfer, $wishlistTransfer] = $this->arrangeCustomerWithWishlist();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->withWishlistsIncluded($this->getCustomerCollectionUri()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            [$customerTransfer->getCustomerReference()],
            array_column($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA], static::JSON_API_KEY_ID),
        );
        $this->assertIncludedRelationship($response, WishlistsRestApiConfig::RESOURCE_WISHLISTS, [$wishlistTransfer->getUuidOrFail()]);
    }

    #[CoversApiOperation('GET', '/customers/{customerReference}')]
    #[CoversApiIncludes(WishlistsRestApiConfig::RESOURCE_WISHLISTS)]
    public function testGivenACustomerWithAWishlistWhenGetItsProfileWithWishlistsIncludedThenTheWishlistIsIncludedAndLinked(): void
    {
        // Arrange
        [$customerTransfer, $wishlistTransfer] = $this->arrangeCustomerWithWishlist();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->withWishlistsIncluded(sprintf('%s/%s', $this->getCustomerCollectionUri(), $customerTransfer->getCustomerReference())),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame(
            $customerTransfer->getCustomerReference(),
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID],
        );
        $this->assertIncludedRelationship($response, WishlistsRestApiConfig::RESOURCE_WISHLISTS, [$wishlistTransfer->getUuidOrFail()]);
    }

    /**
     * @return array{\Generated\Shared\Transfer\CustomerTransfer, \Generated\Shared\Transfer\WishlistTransfer}
     */
    protected function arrangeCustomerWithWishlist(): array
    {
        $customerTransfer = $this->tester->haveCustomer();
        $wishlistTransfer = $this->tester->haveWishlist([
            WishlistTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
        ]);
        $this->tester->actingAsCustomer($customerTransfer);

        return [$customerTransfer, $wishlistTransfer];
    }

    protected function getCustomerCollectionUri(): string
    {
        return sprintf('/%s', CustomersRestApiConfig::RESOURCE_CUSTOMERS);
    }

    protected function withWishlistsIncluded(string $uri): string
    {
        return sprintf('%s?include=%s', $uri, WishlistsRestApiConfig::RESOURCE_WISHLISTS);
    }
}
