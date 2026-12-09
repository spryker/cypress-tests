<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Helper;

use Codeception\Lib\ModuleContainer;
use Composer\InstalledVersions;
use SprykerApiPlatformTest\Glue\ApiPlatform\StorefrontApiApplicationResolver;
use SprykerTest\ApiPlatform\Helper\StorefrontApiIntegrationHelper;

/**
 * Boots the Glue application the consuming project serves the storefront API from, see
 * {@see \SprykerApiPlatformTest\Glue\ApiPlatform\StorefrontApiApplicationResolver}. A suite
 * configuration that names `application` or `applicationPluginProvider` itself still wins.
 */
class ServedStorefrontApiIntegrationHelper extends StorefrontApiIntegrationHelper
{
    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(ModuleContainer $moduleContainer, ?array $config = null)
    {
        $servedApplicationConfiguration = (new StorefrontApiApplicationResolver())
            ->resolveModuleConfiguration($this->getProjectRootDirectory());

        parent::__construct($moduleContainer, array_merge($servedApplicationConfiguration, $config ?? []));
    }

    /**
     * The suites run from the consuming project, whose root package is the one Composer installed.
     * This repository's own path says nothing: it is cloned into the project or linked from elsewhere.
     */
    protected function getProjectRootDirectory(): string
    {
        $installPath = InstalledVersions::getRootPackage()['install_path'];

        return realpath($installPath) ?: $installPath;
    }
}
