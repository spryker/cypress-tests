<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiPlatformTest\Glue\ShoppingLists\ShoppingListsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ShoppingLists
 * @group StorefrontApi
 * @group Integration
 * @group ShoppingListsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('shopping-lists', 'shopping-list-items')]
class ShoppingListsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_UUID = 'uuid';

    protected const string URI_VARIABLE_SHOPPING_LIST_UUID = 'shoppingListUuid';

    protected const string URI_SEGMENT_SHOPPING_LIST_ITEMS = '/shopping-list-items';

    protected ShoppingListsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        [$shoppingListTransfer, $shoppingListItemTransfer] = $this->tester->arrangeShoppingListWithItemForAuthenticatedCompanyUser();
        $shoppingListUuid = $shoppingListTransfer->getUuidOrFail();

        $isItemOperation = str_contains($operation->uriTemplate, static::URI_SEGMENT_SHOPPING_LIST_ITEMS);

        return new OpenApiExampleReplayContext([
            static::URI_VARIABLE_SHOPPING_LIST_UUID => $shoppingListUuid,
            static::URI_VARIABLE_UUID => $isItemOperation ? $shoppingListItemTransfer->getUuidOrFail() : $shoppingListUuid,
        ]);
    }
}
