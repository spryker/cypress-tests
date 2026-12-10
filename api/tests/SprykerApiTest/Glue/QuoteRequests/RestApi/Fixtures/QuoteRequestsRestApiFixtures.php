<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\RestApi\Fixtures;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiTester;
use SprykerTest\Shared\Testify\Fixtures\FixturesBuilderInterface;
use SprykerTest\Shared\Testify\Fixtures\FixturesContainerInterface;

class QuoteRequestsRestApiFixtures implements FixturesBuilderInterface, FixturesContainerInterface
{
    /**
     * @var string
     */
    protected const TEST_USERNAME = 'QuoteRequestsRestApiFixtures';

    protected StoreTransfer $storeTransfer;

    protected CustomerTransfer $customerTransfer;

    protected CompanyUserTransfer $companyUser;

    protected ProductConcreteTransfer $productConcreteTransfer1;

    protected ProductConcreteTransfer $productConcreteTransfer2;

    public function getCustomerTransfer(): CustomerTransfer
    {
        return $this->customerTransfer;
    }

    public function getCompanyUser(): CompanyUserTransfer
    {
        return $this->companyUser;
    }

    public function getProductConcreteTransfer1(): ProductConcreteTransfer
    {
        return $this->productConcreteTransfer1;
    }

    public function getProductConcreteTransfer2(): ProductConcreteTransfer
    {
        return $this->productConcreteTransfer2;
    }

    public function buildFixtures(QuoteRequestsApiTester $I): FixturesContainerInterface
    {
        $this->storeTransfer = $I->getCurrentStore();
        $this->customerTransfer = $I->createCustomer(static::TEST_USERNAME);
        $this->companyUser = $I->createCompanyUserTransfer($this->customerTransfer);

        $this->productConcreteTransfer1 = $I->createProductWithPriceAndStock($this->storeTransfer);
        $this->productConcreteTransfer2 = $I->createProductWithPriceAndStock($this->storeTransfer);

        return $this;
    }
}
