<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequestAgents\RestApi\Fixtures;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Generated\Shared\Transfer\UserTransfer;
use SprykerApiTest\Glue\QuoteRequestAgents\QuoteRequestAgentsApiTester;
use SprykerTest\Shared\Testify\Fixtures\FixturesBuilderInterface;
use SprykerTest\Shared\Testify\Fixtures\FixturesContainerInterface;

class QuoteRequestAgentsRestApiFixtures implements FixturesBuilderInterface, FixturesContainerInterface
{
    /**
     * @var string
     */
    protected const TEST_USERNAME = 'QuoteRequestAgentsRestApiFixtures';

    protected StoreTransfer $storeTransfer;

    protected CustomerTransfer $customerTransfer;

    protected CompanyUserTransfer $companyUser;

    protected ProductConcreteTransfer $productConcreteTransfer1;

    protected ProductConcreteTransfer $productConcreteTransfer2;

    protected UserTransfer $userTransfer;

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

    public function getUserTransfer(): UserTransfer
    {
        return $this->userTransfer;
    }

    public function buildFixtures(QuoteRequestAgentsApiTester $I): FixturesContainerInterface
    {
        $this->storeTransfer = $I->getCurrentStore();
        $this->customerTransfer = $I->createCustomer(static::TEST_USERNAME);
        $this->companyUser = $I->createCompanyUserTransfer($this->customerTransfer);

        $this->productConcreteTransfer1 = $I->createProductWithPriceAndStock($this->storeTransfer);
        $this->productConcreteTransfer2 = $I->createProductWithPriceAndStock($this->storeTransfer);

        $this->userTransfer = $I->createAgentUser();

        return $this;
    }
}
