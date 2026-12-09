<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CartPermissionGroupsRestApi\CartPermissionGroupsRestApiConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the cart-permission-groups resource: a read-only catalogue of the
 * permission groups a shared cart can grant. The groups come from the installer, not from a test
 * fixture, so the collection is asserted as non-empty and the item read follows the identifier the
 * collection hands out.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartPermissionGroupsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartPermissionGroupsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CART_PERMISSION_GROUPS = '/cart-permission-groups';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_IS_DEFAULT = 'isDefault';

    protected const int UNKNOWN_CART_PERMISSION_GROUP_ID = 999999;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/cart-permission-groups')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenGetCartPermissionGroupsThenTheInstalledGroupsAreReturned(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertNotEmpty($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
        // The installed groups come from the module's own installer, so their names are not the
        // test's to decide - only that each element carries one, and its default flag.
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_NAME, static::ATTRIBUTE_IS_DEFAULT]);
        $this->assertIsBool($this->readFirstElementAttribute($response, static::ATTRIBUTE_IS_DEFAULT));
    }

    #[CoversApiOperation('GET', '/cart-permission-groups/{idQuotePermissionGroup}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenGetCartPermissionGroupThenItIsReturnedWithItsName(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $idQuotePermissionGroup = $this->readFirstCartPermissionGroupId();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS . '/' . $idQuotePermissionGroup);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($idQuotePermissionGroup, $data[static::JSON_API_KEY_ID]);
        // The names belong to the installer just as they do in the collection read, so presence is
        // everything the test can honestly claim; the identifier is what pins the item to the group
        // the collection handed out.
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_NAME, static::ATTRIBUTE_IS_DEFAULT]);
        $this->assertNotEmpty($data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME]);
        $this->assertIsBool($data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_DEFAULT]);
    }

    protected function readFirstElementAttribute(Response $response, string $attributeName): mixed
    {
        return $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES][$attributeName];
    }

    #[CoversApiOperation('GET', '/cart-permission-groups', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCartPermissionGroupsThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/cart-permission-groups', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCartPermissionGroupsThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/cart-permission-groups/{idQuotePermissionGroup}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCartPermissionGroupThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS . '/' . static::UNKNOWN_CART_PERMISSION_GROUP_ID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/cart-permission-groups/{idQuotePermissionGroup}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCartPermissionGroupThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS . '/' . static::UNKNOWN_CART_PERMISSION_GROUP_ID);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/cart-permission-groups/{idQuotePermissionGroup}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownIdentifierWhenGetCartPermissionGroupThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS . '/' . static::UNKNOWN_CART_PERMISSION_GROUP_ID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CartPermissionGroupsRestApiConfig::RESPONSE_CODE_CART_PERMISSION_GROUP_NOT_FOUND,
            CartPermissionGroupsRestApiConfig::RESPONSE_DETAIL_CART_PERMISSION_GROUP_NOT_FOUND,
        );
    }

    /**
     * The identifier as the API reports it. JSON:API carries `data.id` as a string even where the
     * column behind it is an integer, and the item read addresses it in that form.
     */
    protected function readFirstCartPermissionGroupId(): string
    {
        $response = $this->tester->handleApiRequest('GET', static::URI_CART_PERMISSION_GROUPS);

        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        return (string)$this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ID];
    }
}
