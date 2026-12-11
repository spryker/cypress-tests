<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Vertex\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Generated\Shared\Transfer\ConfigurationValueCollectionRequestTransfer;
use Generated\Shared\Transfer\ConfigurationValueTransfer;
use ReflectionProperty;
use RuntimeException;
use Spryker\Shared\Configuration\ConfigurationConstants;
use Spryker\Shared\Configuration\Reader\AbstractConfigurationValueResolver;
use Spryker\Zed\Configuration\Business\Cache\ConfigurationCacheManager;
use Spryker\Zed\Configuration\Business\ConfigurationFacadeInterface;
use Spryker\Zed\Kernel\Locator;
use SprykerEco\Shared\Vertex\VertexConfig as VertexSharedConfig;
use SprykerEco\Shared\Vertex\VertexConstants;
use SprykerEco\Zed\Vertex\VertexConfig as VertexZedConfig;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;

/**
 * Puts the Back Office configuration a live Vertex integration would carry into place, so the tax
 * service is reachable rather than reported as disabled.
 *
 * The project routes Vertex configuration through the Configuration module
 * ({@see \Pyz\Shared\Vertex\VertexConfig::isConfigurationModuleUsed()}), which resolves values
 * against a settings map generated from the modules' configuration schemas. That map is a build
 * artefact rather than a repository file, and a missing one silently degrades every setting to its
 * default — which is how Vertex reads as disabled — so it is generated here and its presence
 * asserted.
 */
class VertexConfigurationHelper extends Module
{
    use ConfigHelperTrait;

    protected const string SCOPE_GLOBAL = ConfigurationConstants::SCOPE_GLOBAL;

    /**
     * Secret settings are stored encrypted. A deployment takes the key and the vector from the
     * environment, which the host lane has nothing to supply, so the lane provides its own.
     */
    protected const string ENCRYPTION_KEY = 'vertex-host-lane-configuration-key';

    /**
     * Exactly the block size the default cipher expects.
     */
    protected const string ENCRYPTION_INIT_VECTOR = '0123456789abcdef';

    protected const string SECURITY_URI = 'https://auth.vertex.test/';

    protected const string TRANSACTION_CALLS_URI = 'https://api.vertex.test/';

    protected const string CLIENT_ID = 'vertex-client-id';

    protected const string CLIENT_SECRET = 'vertex-client-secret';

    protected const string TAXAMO_API_URL = 'https://api.taxamo.test';

    protected const string TAXAMO_TOKEN = 'taxamo-token';

    protected static bool $areConfigurationSchemasSynchronized = false;

    public function _before(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->resetConfigurationValueCaches();
    }

    public function _after(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->resetConfigurationValueCaches();
    }

    /**
     * Selects Vertex as the tax provider and stores the credentials its configuration validator
     * demands, which is what makes the Zed leg call the tax service instead of short-circuiting.
     */
    public function haveVertexSelectedAsTaxProvider(): void
    {
        $this->synchronizeConfigurationSchemas();
        $this->haveConfigurationEncryptionMaterial();

        // Credentials first: the tax provider pre-save validator rejects Vertex while its
        // configuration is still incomplete.
        $this->saveConfigurationValues([
            VertexZedConfig::CONFIGURATION_KEY_SECURITY_URI => static::SECURITY_URI,
            VertexZedConfig::CONFIGURATION_KEY_TRANSACTION_CALLS_URI => static::TRANSACTION_CALLS_URI,
            VertexZedConfig::CONFIGURATION_KEY_CLIENT_ID => static::CLIENT_ID,
            VertexZedConfig::CONFIGURATION_KEY_CLIENT_SECRET => static::CLIENT_SECRET,
            VertexZedConfig::CONFIGURATION_KEY_TAXAMO_API_URL => static::TAXAMO_API_URL,
            VertexZedConfig::CONFIGURATION_KEY_TAXAMO_TOKEN => static::TAXAMO_TOKEN,
        ]);

        // The tax provider pre-save validator reads the credentials back through the resolver, whose
        // static cache still holds the empty values it saw before they were written.
        $this->resetConfigurationValueCaches();

        $this->saveConfigurationValues([
            VertexSharedConfig::CONFIGURATION_KEY_TAX_PROVIDER => VertexSharedConfig::TAX_PROVIDER_VERTEX,
        ]);

        $this->resetConfigurationValueCaches();
    }

    /**
     * The Glue leg reads its own activation flag from the environment configuration: the tax
     * provider setting is not published to storefront storage, so the Configuration client cannot
     * answer it.
     */
    public function haveVertexActivatedForTheStorefront(): void
    {
        $this->getConfigHelper()->setConfig(VertexConstants::IS_ACTIVE, true);
    }

    public function getTaxamoApiUrl(): string
    {
        return static::TAXAMO_API_URL;
    }

    public function getTaxamoToken(): string
    {
        return static::TAXAMO_TOKEN;
    }

    protected function haveConfigurationEncryptionMaterial(): void
    {
        $this->getConfigHelper()->setConfig(ConfigurationConstants::ENCRYPTION_KEY, static::ENCRYPTION_KEY);
        $this->getConfigHelper()->setConfig(ConfigurationConstants::ENCRYPTION_INIT_VECTOR, static::ENCRYPTION_INIT_VECTOR);
    }

    /**
     * @param array<string, string> $valuesBySettingKey
     *
     * @throws \RuntimeException
     */
    protected function saveConfigurationValues(array $valuesBySettingKey): void
    {
        $requestTransfer = new ConfigurationValueCollectionRequestTransfer();

        foreach ($valuesBySettingKey as $settingKey => $value) {
            $requestTransfer->addConfigurationValue(
                (new ConfigurationValueTransfer())
                    ->setSettingKey($settingKey)
                    ->setScope(static::SCOPE_GLOBAL)
                    ->setValue($value),
            );
        }

        $responseTransfer = $this->getConfigurationFacade()->saveConfigurationValues($requestTransfer);

        if (!$responseTransfer->getIsSuccess()) {
            throw new RuntimeException(sprintf(
                'Could not store the Vertex configuration: %s',
                implode(', ', array_map(
                    static fn ($errorTransfer): string => (string)$errorTransfer->getMessage(),
                    (array)$responseTransfer->getErrors()->getArrayCopy(),
                )),
            ));
        }
    }

    /**
     * @throws \RuntimeException
     */
    protected function synchronizeConfigurationSchemas(): void
    {
        if (static::$areConfigurationSchemasSynchronized) {
            return;
        }

        $responseTransfer = $this->getConfigurationFacade()->syncConfigurationSchemas();

        if (!$responseTransfer->getIsSuccess() || $responseTransfer->getProcessedCount() === 0) {
            throw new RuntimeException(sprintf(
                'Could not synchronize the configuration schemas: %s',
                implode(', ', (array)$responseTransfer->getErrorMessages()),
            ));
        }

        static::$areConfigurationSchemasSynchronized = true;
    }

    /**
     * The resolver caches the settings map and every resolved value statically, so a value written
     * after a read — or written by a test whose transaction has since rolled back — would otherwise
     * be invisible or stale.
     */
    protected function resetConfigurationValueCaches(): void
    {
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'settingCache'))
            ->setValue(null, null);
        (new ReflectionProperty(AbstractConfigurationValueResolver::class, 'resolvedValueCache'))
            ->setValue(null, []);

        // The Zed reader keeps a second, scope-warming cache: a scope read before the values were
        // written stays warm and answers with what it saw then.
        (new ConfigurationCacheManager())->clearAll();
    }

    protected function getConfigurationFacade(): ConfigurationFacadeInterface
    {
        /** @var \Generated\Zed\Ide\AutoCompletion&\Spryker\Shared\Kernel\LocatorLocatorInterface $locator */
        $locator = Locator::getInstance();

        return $locator->configuration()->facade();
    }
}
