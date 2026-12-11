<?php

/**
 * Codeception bootstrap of the Glue API tests in spryker/cypress-tests: the API Platform tests and
 * the legacy RestApi, JsonApi and BackendApi tests.
 *
 * Every suite configuration under api/ names this file as its `bootstrap`, so the
 * consuming application never has to map the test namespace in its own composer.json. The
 * consumer's Composer autoloader is already registered when Codeception loads this file; this
 * loader only adds the SprykerApiTest namespace on top of it.
 *
 * Codeception itself maps only the `_support` directory of the configuration it runs. A class
 * from another module's `_support` directory (a helper several modules share) needs this loader:
 * `SprykerApiTest\<Layer>\<Module>\<Rest>` resolves to
 * `api/tests/SprykerApiTest/<Layer>/<Module>/_support/<Rest>.php`, the layout Spryker modules
 * use for their test support classes, and falls back to the plain PSR-4 path.
 */

declare(strict_types = 1);

(static function (): void {
    // Several suite configurations are loaded in one process; register the loader once.
    if (defined('SPRYKER_API_TESTS_AUTOLOADER_REGISTERED')) {
        return;
    }

    define('SPRYKER_API_TESTS_AUTOLOADER_REGISTERED', true);

    $namespacePrefix = 'SprykerApiTest\\';
    $baseDirectory = __DIR__ . '/tests/SprykerApiTest/';

    spl_autoload_register(static function (string $className) use ($namespacePrefix, $baseDirectory): void {
        if (!str_starts_with($className, $namespacePrefix)) {
            return;
        }

        $segments = explode('\\', substr($className, strlen($namespacePrefix)));
        $candidates = [];

        if (count($segments) > 2) {
            $candidates[] = $baseDirectory . implode('/', array_slice($segments, 0, 2)) . '/_support/' . implode('/', array_slice($segments, 2)) . '.php';
        }

        $candidates[] = $baseDirectory . implode('/', $segments) . '.php';

        foreach ($candidates as $file) {
            if (is_file($file)) {
                require $file;

                return;
            }
        }
    });
})();
