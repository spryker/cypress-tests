<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Unit;

use Codeception\Test\Unit;
use LogicException;
use Spryker\Glue\GlueApplication\GlueApplicationFactory;
use Spryker\Glue\GlueStorefrontApiApplication\GlueStorefrontApiApplicationFactory;
use SprykerApiPlatformTest\Glue\ApiPlatform\StorefrontApiApplicationResolver;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ApiPlatform
 * @group Unit
 * @group StorefrontApiApplicationResolverTest
 * Add your own group annotations below this line
 */
class StorefrontApiApplicationResolverTest extends Unit
{
    protected const string ENTRY_POINT_GLUE_STOREFRONT = 'public/GlueStorefront/index.php';

    protected const string ENTRY_POINT_GLUE = 'public/Glue/index.php';

    protected const string APPLICATION_GLUE_STOREFRONT = 'GLUE_STOREFRONT';

    protected const string APPLICATION_GLUE = 'GLUE';

    protected const string KEY_APPLICATION = 'application';

    protected const string KEY_APPLICATION_PLUGIN_PROVIDER = 'applicationPluginProvider';

    protected const string KEY_CLASS = 'class';

    protected const string KEY_METHOD = 'method';

    protected const string METHOD_GET_APPLICATION_PLUGINS = 'getApplicationPlugins';

    protected string $projectRootDirectory;

    protected function _before(): void
    {
        $this->projectRootDirectory = sprintf('%s/storefront-api-application-resolver-%s', sys_get_temp_dir(), uniqid());
        (new Filesystem())->mkdir($this->projectRootDirectory);
    }

    protected function _after(): void
    {
        (new Filesystem())->remove($this->projectRootDirectory);
    }

    public function testGivenAProjectServingTheStorefrontApplicationWhenResolvingThenItIsBooted(): void
    {
        // Arrange
        $this->createEntryPoint(static::ENTRY_POINT_GLUE_STOREFRONT);

        // Act
        $moduleConfiguration = (new StorefrontApiApplicationResolver())->resolveModuleConfiguration($this->projectRootDirectory);

        // Assert
        $this->assertSame([
            static::KEY_APPLICATION => static::APPLICATION_GLUE_STOREFRONT,
            static::KEY_APPLICATION_PLUGIN_PROVIDER => [
                static::KEY_CLASS => GlueStorefrontApiApplicationFactory::class,
                static::KEY_METHOD => static::METHOD_GET_APPLICATION_PLUGINS,
            ],
        ], $moduleConfiguration);
    }

    public function testGivenAProjectServingOnlyTheGlueApplicationWhenResolvingThenItIsBooted(): void
    {
        // Arrange
        $this->createEntryPoint(static::ENTRY_POINT_GLUE);

        // Act
        $moduleConfiguration = (new StorefrontApiApplicationResolver())->resolveModuleConfiguration($this->projectRootDirectory);

        // Assert
        $this->assertSame([
            static::KEY_APPLICATION => static::APPLICATION_GLUE,
            static::KEY_APPLICATION_PLUGIN_PROVIDER => [
                static::KEY_CLASS => GlueApplicationFactory::class,
                static::KEY_METHOD => static::METHOD_GET_APPLICATION_PLUGINS,
            ],
        ], $moduleConfiguration);
    }

    public function testGivenAProjectServingBothApplicationsWhenResolvingThenTheStorefrontApplicationIsBooted(): void
    {
        // Arrange
        $this->createEntryPoint(static::ENTRY_POINT_GLUE);
        $this->createEntryPoint(static::ENTRY_POINT_GLUE_STOREFRONT);

        // Act
        $moduleConfiguration = (new StorefrontApiApplicationResolver())->resolveModuleConfiguration($this->projectRootDirectory);

        // Assert
        $this->assertSame(static::APPLICATION_GLUE_STOREFRONT, $moduleConfiguration[static::KEY_APPLICATION]);
    }

    /**
     * The shop keeps assets in `public/GlueStorefront/` without serving the application from there.
     */
    public function testGivenAStorefrontDirectoryWithoutAnEntryPointWhenResolvingThenTheGlueApplicationIsBooted(): void
    {
        // Arrange
        $this->createEntryPoint(static::ENTRY_POINT_GLUE);
        (new Filesystem())->mkdir(sprintf('%s/public/GlueStorefront/assets', $this->projectRootDirectory));

        // Act
        $moduleConfiguration = (new StorefrontApiApplicationResolver())->resolveModuleConfiguration($this->projectRootDirectory);

        // Assert
        $this->assertSame(static::APPLICATION_GLUE, $moduleConfiguration[static::KEY_APPLICATION]);
    }

    public function testGivenAProjectServingNoGlueApplicationWhenResolvingThenItFails(): void
    {
        // Expect
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($this->projectRootDirectory);

        // Act
        (new StorefrontApiApplicationResolver())->resolveModuleConfiguration($this->projectRootDirectory);
    }

    protected function createEntryPoint(string $relativePath): void
    {
        (new Filesystem())->dumpFile(sprintf('%s/%s', $this->projectRootDirectory, $relativePath), '<?php');
    }
}
