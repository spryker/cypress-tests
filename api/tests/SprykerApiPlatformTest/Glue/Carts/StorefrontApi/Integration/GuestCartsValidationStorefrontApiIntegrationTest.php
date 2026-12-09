<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the guest-carts resource. Unlike the authenticated cart the name is
 * optional here, so the update group carries the length bound alone.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group GuestCartsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class GuestCartsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('PATCH', '/guest-carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('guest-carts', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameOverItsMaximumWhenPatchGuestCartThenItIsRejected(): void
    {
        // Arrange
        [$cartUuid] = $this->tester->arrangeGuestCartWithItem();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/guest-carts/' . $cartUuid,
            $this->tester->encodeGuestCartBody(
                [RestCartsAttributesTransfer::NAME => $this->tester->buildOverlongCartName()],
                $cartUuid,
            ),
            $this->tester->getAnonymousCustomerHeaders(),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::NAME);
    }
}
