<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\Helper;

use Codeception\Module;
use Spryker\Zed\CompanyMailConnector\Business\CompanyMailConnectorBusinessFactory;
use Spryker\Zed\CompanyMailConnector\CompanyMailConnectorDependencyProvider;
use Spryker\Zed\CompanyMailConnector\Dependency\Facade\CompanyMailConnectorToMailFacadeBridge;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * Class CompanyMailConnectorDependencyHelper
 *
 * Workaround: a mocked dependency binds by key across modules, so Customer's `FACADE_MAIL` bridge leaks into
 * CompanyMailConnector. Delete this helper once container dependencies are scoped per module.
 */
class CompanyMailConnectorDependencyHelper extends Module
{
    use DependencyHelperTrait;
    use LocatorHelperTrait;

    public function haveCompanyMailConnectorToMailDependency(): void
    {
        $mailFacade = $this->getLocator()->mail()->facade();
        $companyMailConnectorToMailFacadeBridge = new CompanyMailConnectorToMailFacadeBridge($mailFacade);

        $this->getDependencyHelper()->setDependency(
            CompanyMailConnectorDependencyProvider::FACADE_MAIL,
            $companyMailConnectorToMailFacadeBridge,
            CompanyMailConnectorBusinessFactory::class,
        );
    }
}
