<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Categories\RestApi;

use SprykerApiTest\Glue\Categories\CategoriesRestApiTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Categories
 * @group RestApi
 * @group CategoriesRestApiCest
 * Add your own group annotations below this line
 */
class CategoriesRestApiCest
{
    /**
     * @var \SprykerApiTest\Glue\Categories\RestApi\CategoriesRestApiFixtures
     */
    protected $fixtures;

    public function loadFixtures(CategoriesRestApiTester $I): void
    {
        /** @var \SprykerApiTest\Glue\Categories\RestApi\CategoriesRestApiFixtures $fixtures */
        $fixtures = $I->loadFixtures(CategoriesRestApiFixtures::class);

        $this->fixtures = $fixtures;
    }

    /**
     * @depends loadFixtures
     */
    public function requestCategoryNodeHasUrlAttribute(CategoriesRestApiTester $I): void
    {
        //act
        $I->sendGET(
            $I->formatUrl(
                'category-nodes/{CategoryNodeId}',
                [
                    'CategoryNodeId' => $this->fixtures->getCategoryTransfer()->getCategoryNode()->getIdCategoryNode(),
                ],
            ),
        );

        //assert
        $I->amSure('Returned resource contains `url` attribute')
            ->whenI()
            ->seeSingleResourceHasAttribute('url');
    }

    /**
     * @depends loadFixtures
     *
     * @param mixed $scenario
     */
    public function requestCategoryTreeHasUrlAttribute(CategoriesRestApiTester $I, $scenario): void
    {
        $scenario->skip('Refactoring require.');

        //act
        $I->sendGET($I->formatUrl('category-trees'));

        //assert
        $I->amSure('Returned resource contains `url` attribute')
            ->whenI()
            ->seeResourceCollectionHasAttribute('categoryNodesStorage[*].url');
    }
}
