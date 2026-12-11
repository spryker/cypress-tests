<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SharedCarts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestSharedCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\SharedCarts\SharedCartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the shared-carts resource: the write side of cart sharing, where a
 * company user grants a colleague of the same company a permission group on one of their carts.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SharedCarts
 * @group StorefrontApi
 * @group Integration
 * @group SharedCartsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class SharedCartsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_ID_CART_PERMISSION_GROUP = 'idCartPermissionGroup';

    protected SharedCartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartId}/shared-carts')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAColleagueOfTheSameCompanyWhenPostSharedCartThenTheCartIsShared(): void
    {
        // Arrange
        [, $colleagueTransfer] = $this->tester->arrangeAuthenticatedOwnerAndColleague();
        $cartUuid = $this->tester->arrangeCart();
        $idCartPermissionGroup = $this->tester->readFirstCartPermissionGroupId();

        // Act
        $response = $this->tester->postSharedCart($cartUuid, [
            RestSharedCartsAttributesTransfer::ID_COMPANY_USER => $colleagueTransfer->getUuidOrFail(),
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $idCartPermissionGroup,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertNotEmpty($data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            $idCartPermissionGroup,
            $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_ID_CART_PERMISSION_GROUP],
        );
        $this->assertResponseAttributes($response, [
            'idCompanyUser' => $colleagueTransfer->getUuidOrFail(),
            'idCartPermissionGroup' => $idCartPermissionGroup,
        ]);
    }

    #[CoversApiOperation('PATCH', '/shared-carts/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnExistingShareWhenPatchSharedCartThenThePermissionGroupIsUpdated(): void
    {
        // Arrange
        [$sharedCartUuid, $colleagueUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();
        $idCartPermissionGroup = $this->tester->readLastCartPermissionGroupId();

        // Act
        $response = $this->tester->patchSharedCart($sharedCartUuid, [
            RestSharedCartsAttributesTransfer::ID_CART_PERMISSION_GROUP => $idCartPermissionGroup,
        ]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertResponseAttributes($response, [
            'idCompanyUser' => $colleagueUuid,
            'idCartPermissionGroup' => $idCartPermissionGroup,
        ]);
    }

    #[CoversApiOperation('DELETE', '/shared-carts/{uuid}')]
    public function testGivenAnExistingShareWhenDeleteSharedCartThenItIsRemoved(): void
    {
        // Arrange
        [$sharedCartUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();

        // Act
        $response = $this->tester->deleteSharedCart($sharedCartUuid);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);

        // The resource has no read operation, so the share's absence shows in the only place it
        // can: deleting it again no longer finds it. A delete that answered 204 and removed
        // nothing would answer 204 the second time too.
        $this->assertRespondsWithStatus($this->tester->deleteSharedCart($sharedCartUuid), Response::HTTP_NOT_FOUND);
    }
}
