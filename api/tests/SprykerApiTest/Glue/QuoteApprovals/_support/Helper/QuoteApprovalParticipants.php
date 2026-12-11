<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\Helper;

use Generated\Shared\Transfer\CompanyUserTransfer;

final readonly class QuoteApprovalParticipants
{
    public function __construct(
        private CompanyUserTransfer $buyerCompanyUserTransfer,
        private CompanyUserTransfer $approverCompanyUserTransfer,
    ) {
    }

    public function getBuyer(): CompanyUserTransfer
    {
        return $this->buyerCompanyUserTransfer;
    }

    public function getApprover(): CompanyUserTransfer
    {
        return $this->approverCompanyUserTransfer;
    }
}
