<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressCollectionTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper;
use SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper;

/**
 * The company-scoped data the companies suites arrange around an already-authenticated company
 * user. The authentication itself and the request shapes stay on the test case.
 */
class CompanyDataHelper extends Module
{
    /**
     * An address of the company user's own business unit — the only kind
     * `GET /company-business-unit-addresses/{uuid}` serves, since it compares the address's company
     * against the authenticated one.
     */
    public function arrangeCompanyBusinessUnitAddress(CompanyUserTransfer $companyUserTransfer): CompanyUnitAddressTransfer
    {
        $companyBusinessUnitTransfer = $companyUserTransfer->getCompanyBusinessUnitOrFail();

        return $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddress([
            CompanyUnitAddressTransfer::FK_COMPANY => $companyUserTransfer->getFkCompany(),
            CompanyUnitAddressTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnit(),
            // The builder defaults this to true, and the writer then updates the business unit from
            // a transfer carrying nothing but the id and the new default address — which nulls out
            // every other column and violates `spy_company_business_unit.fk_company NOT NULL`. Which
            // address is the default billing one is no part of this resource's contract.
            CompanyUnitAddressTransfer::IS_DEFAULT_BILLING => false,
        ]);
    }

    public function arrangeCompanyBusinessUnitAddressAssignedToBusinessUnit(CompanyUserTransfer $companyUserTransfer): CompanyUnitAddressTransfer
    {
        $companyUnitAddressTransfer = $this->arrangeCompanyBusinessUnitAddress($companyUserTransfer);

        $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddressToCompanyBusinessUnitRelation(
            (new CompanyBusinessUnitTransfer())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getCompanyBusinessUnitOrFail()->getIdCompanyBusinessUnitOrFail())
                ->setAddressCollection((new CompanyUnitAddressCollectionTransfer())->addCompanyUnitAddress($companyUnitAddressTransfer)),
        );

        return $companyUnitAddressTransfer;
    }

    public function arrangeCompanyRole(CompanyUserTransfer $companyUserTransfer): CompanyRoleTransfer
    {
        return $this->getCompanyRoleHelper()->haveCompanyRole([
            CompanyRoleTransfer::FK_COMPANY => $companyUserTransfer->getFkCompany(),
        ]);
    }

    /**
     * The state a company user is left in when its business unit is deleted - the FK is
     * `ON DELETE SET NULL` - and what `GET /company-business-units/mine` answers `404` for. Written
     * straight onto the row because no facade exposes "detach", and deleting the business unit
     * instead would depend on SQLite enforcing the FK action.
     */
    public function detachCompanyBusinessUnit(CompanyUserTransfer $companyUserTransfer): void
    {
        $companyUserEntity = SpyCompanyUserQuery::create()
            ->filterByIdCompanyUser($companyUserTransfer->getIdCompanyUser())
            ->findOne();

        $companyUserEntity->setFkCompanyBusinessUnit(null)->save();
    }

    protected function getCompanyUnitAddressDataHelper(): CompanyUnitAddressDataHelper
    {
        /** @var \SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper $companyUnitAddressDataHelper */
        $companyUnitAddressDataHelper = $this->getModule('\\' . CompanyUnitAddressDataHelper::class);

        return $companyUnitAddressDataHelper;
    }

    protected function getCompanyRoleHelper(): CompanyRoleHelper
    {
        /** @var \SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper $companyRoleHelper */
        $companyRoleHelper = $this->getModule('\\' . CompanyRoleHelper::class);

        return $companyRoleHelper;
    }
}
