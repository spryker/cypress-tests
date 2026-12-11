<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SharedCarts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestSharedCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\SharedCarts\SharedCartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the shared-carts resource: the company user a cart is shared with and
 * the permission group granted, each in the operation whose validation group activates it.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SharedCarts
 * @group StorefrontApi
 * @group Integration
 * @group SharedCartsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class SharedCartsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string BLANK_COMPANY_USER_UUID = '';

    /**
     * The resource types the property as `?int`, so a blank permission group can only be expressed
     * as null — an empty string would fail denormalization before validation ever runs.
     */
    protected const ?int BLANK_CART_PERMISSION_GROUP_ID = null;

    protected SharedCartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shared-carts', 'idCompanyUser', 'NotBlank')]
    public function testGivenABlankCompanyUserWhenPostSharedCartThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => static::BLANK_COMPANY_USER_UUID,
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $this->tester->readFirstCartPermissionGroupId(),
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestSharedCartsAttributesTransfer::ID_COMPANY_USER);
    }

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shared-carts', 'idCartPermissionGroup', 'NotBlank')]
    public function testGivenABlankPermissionGroupWhenPostSharedCartThenItIsRejected(): void
    {
        // Arrange
        [, $colleagueTransfer] = $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => $colleagueTransfer->getUuidOrFail(),
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::BLANK_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP);
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('shared-carts', 'idCartPermissionGroup', 'NotBlank')]
    public function testGivenABlankPermissionGroupWhenPatchSharedCartThenItIsRejected(): void
    {
        // Arrange
        [$sharedCartUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();

        // Act
        $response = $this->tester->patchSharedCart($sharedCartUuid, [
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => static::BLANK_CART_PERMISSION_GROUP_ID,
        ]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP);
    }
}
