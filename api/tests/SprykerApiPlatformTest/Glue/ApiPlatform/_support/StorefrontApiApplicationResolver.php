<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform;

use LogicException;
use Spryker\Glue\GlueApplication\GlueApplicationFactory;
use Spryker\Glue\GlueStorefrontApiApplication\GlueStorefrontApiApplicationFactory;

/**
 * Picks the Glue application a project serves the storefront API from, so the suites boot the
 * configuration and the application plugins its customers reach. A project that deploys the
 * dedicated storefront application serves it from `public/GlueStorefront/index.php`. Otherwise the
 * `GLUE` application serves the API Platform resources through its Symfony router.
 */
class StorefrontApiApplicationResolver
{
    protected const string ENTRY_POINT_GLUE_STOREFRONT = 'public/GlueStorefront/index.php';

    protected const string ENTRY_POINT_GLUE = 'public/Glue/index.php';

    protected const string APPLICATION_GLUE_STOREFRONT = 'GLUE_STOREFRONT';

    protected const string APPLICATION_GLUE = 'GLUE';

    protected const string METHOD_GET_APPLICATION_PLUGINS = 'getApplicationPlugins';

    /**
     * @throws \LogicException
     *
     * @return array{application: string, applicationPluginProvider: array{class: class-string, method: string}}
     */
    public function resolveModuleConfiguration(string $projectRootDirectory): array
    {
        if ($this->hasEntryPoint($projectRootDirectory, static::ENTRY_POINT_GLUE_STOREFRONT)) {
            return $this->buildModuleConfiguration(static::APPLICATION_GLUE_STOREFRONT, GlueStorefrontApiApplicationFactory::class);
        }

        if ($this->hasEntryPoint($projectRootDirectory, static::ENTRY_POINT_GLUE)) {
            return $this->buildModuleConfiguration(static::APPLICATION_GLUE, GlueApplicationFactory::class);
        }

        throw new LogicException(sprintf(
            'The project at "%s" has neither %s nor %s, so the storefront API suites cannot tell which Glue application to boot.',
            $projectRootDirectory,
            static::ENTRY_POINT_GLUE_STOREFRONT,
            static::ENTRY_POINT_GLUE,
        ));
    }

    protected function hasEntryPoint(string $projectRootDirectory, string $entryPoint): bool
    {
        return is_file(sprintf('%s/%s', $projectRootDirectory, $entryPoint));
    }

    /**
     * @param class-string $applicationFactoryClass
     *
     * @return array{application: string, applicationPluginProvider: array{class: class-string, method: string}}
     */
    protected function buildModuleConfiguration(string $application, string $applicationFactoryClass): array
    {
        return [
            'application' => $application,
            'applicationPluginProvider' => [
                'class' => $applicationFactoryClass,
                'method' => static::METHOD_GET_APPLICATION_PLUGINS,
            ],
        ];
    }
}
