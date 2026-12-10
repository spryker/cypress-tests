<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Urls\RestApi;

use Generated\Shared\Transfer\ProductAbstractTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductUrlTransfer;
use Generated\Shared\Transfer\UrlTransfer;
use Spryker\Zed\Locale\Business\LocaleFacade;
use Spryker\Zed\Url\Business\UrlFacade;
use SprykerApiTest\Glue\Urls\UrlsRestApiTester;
use SprykerTest\Shared\Testify\Fixtures\FixturesBuilderInterface;
use SprykerTest\Shared\Testify\Fixtures\FixturesContainerInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Urls
 * @group RestApi
 * @group UrlsRestApiFixtures
 * Add your own group annotations below this line
 */
class UrlsRestApiFixtures implements FixturesBuilderInterface, FixturesContainerInterface
{
    /**
     * @var \Generated\Shared\Transfer\ProductConcreteTransfer
     */
    protected $productConcreteTransfer;

    /**
     * @var \Generated\Shared\Transfer\ProductUrlTransfer
     */
    protected $productUrlTransfer;

    /**
     * @var \Generated\Shared\Transfer\UrlTransfer
     */
    protected $categoryUrlTransfer;

    public function getProductConcreteTransfer(): ProductConcreteTransfer
    {
        return $this->productConcreteTransfer;
    }

    public function getProductUrlTransfer(): ProductUrlTransfer
    {
        return $this->productUrlTransfer;
    }

    public function getCategoryUrlTransfer(): UrlTransfer
    {
        return $this->categoryUrlTransfer;
    }

    public function buildFixtures(UrlsRestApiTester $I): FixturesContainerInterface
    {
        $this->createProductConcrete($I);
        $this->createProductUrl($I);
        $this->createCategoryUrl($I);

        return $this;
    }

    protected function createProductConcrete(UrlsRestApiTester $I): void
    {
        $this->productConcreteTransfer = $I->haveFullProduct();
    }

    protected function createProductUrl(UrlsRestApiTester $I): void
    {
        $productAbstractTransfer = (new ProductAbstractTransfer())
            ->setIdProductAbstract($this->productConcreteTransfer->getFkProductAbstract());

        $this->productUrlTransfer = $I->getProductFacade()->getProductUrl($productAbstractTransfer);
    }

    protected function createCategoryUrl(UrlsRestApiTester $I): void
    {
        $categoryTransfer = $I->haveLocalizedCategory();

        $storeTransfer = $I->getLocator()->store()->facade()->getCurrentStore();

        $I->haveCategoryStoreRelation(
            $categoryTransfer->getIdCategory(),
            $storeTransfer->getIdStore(),
        );

        $this->categoryUrlTransfer = (new UrlFacade())
            ->getResourceUrlByCategoryNodeIdAndLocale(
                $categoryTransfer->getCategoryNode()->getIdCategoryNode(),
                (new LocaleFacade())->getCurrentLocale(),
            );
    }
}
