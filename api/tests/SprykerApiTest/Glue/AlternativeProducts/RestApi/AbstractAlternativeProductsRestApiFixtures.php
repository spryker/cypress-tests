<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\AlternativeProducts\RestApi;

use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use SprykerApiTest\Glue\AlternativeProducts\AlternativeProductsRestApiTester;
use SprykerTest\Shared\Testify\Fixtures\FixturesBuilderInterface;
use SprykerTest\Shared\Testify\Fixtures\FixturesContainerInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group AlternativeProducts
 * @group RestApi
 * @group AbstractAlternativeProductsRestApiFixtures
 * Add your own group annotations below this line
 */
class AbstractAlternativeProductsRestApiFixtures implements FixturesBuilderInterface, FixturesContainerInterface
{
    /**
     * @var \Generated\Shared\Transfer\ProductConcreteTransfer
     */
    protected $productConcreteTransfer;

    /**
     * @var \Generated\Shared\Transfer\ProductConcreteTransfer
     */
    protected $alternativeProductConcreteTransfer;

    public function getProductConcreteTransfer(): ProductConcreteTransfer
    {
        return $this->productConcreteTransfer;
    }

    public function getAlternativeProductConcreteTransfer(): ProductConcreteTransfer
    {
        return $this->alternativeProductConcreteTransfer;
    }

    public function buildFixtures(AlternativeProductsRestApiTester $I): FixturesContainerInterface
    {
        $this->createAlternativeRelationBetweenProducts($I);

        return $this;
    }

    protected function createAlternativeRelationBetweenProducts(AlternativeProductsRestApiTester $I): void
    {
        $this->productConcreteTransfer = $I->haveFullProduct();
        $I->haveProductInStock([StockProductTransfer::SKU => $this->productConcreteTransfer->getSku()]);

        $this->alternativeProductConcreteTransfer = $I->haveFullProduct();
        $I->haveProductInStock([StockProductTransfer::SKU => $this->alternativeProductConcreteTransfer->getSku()]);

        $I->haveProductAlternative($this->productConcreteTransfer, $this->alternativeProductConcreteTransfer->getAbstractSku());
    }
}
