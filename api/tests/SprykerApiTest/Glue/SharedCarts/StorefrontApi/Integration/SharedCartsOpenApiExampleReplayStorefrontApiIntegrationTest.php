<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SharedCarts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestSharedCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\SharedCarts\SharedCartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every shared-carts operation against an authenticated cart owner
 * whose cart is already shared with a colleague, so the example reaches the share instead of stopping
 * at an unknown id.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SharedCarts
 * @group StorefrontApi
 * @group Integration
 * @group SharedCartsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('shared-carts')]
class SharedCartsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected SharedCartsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        [$sharedCartUuid, $colleagueUuid, $cartUuid] = $this->tester->arrangeSharedCartForAuthenticatedOwner();

        return new OpenApiExampleReplayContext(
            uriVariables: ['cartId' => $cartUuid, 'uuid' => $sharedCartUuid],
            bodyAttributeOverrides: [RestSharedCartsAttributesTransfer::ID_COMPANY_USER => $colleagueUuid],
        );
    }
}
