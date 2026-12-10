# API tests

The Glue API Codeception tests that suite and the demoshops share: the Storefront and Backend API
Platform suites and the legacy Glue REST suites. They live in
spryker/cypress-tests next to the Cypress tests, so a consumer gets them from the
`spryker/cypress-tests` dev dependency it already has, at the commit `composer.lock` pins, and the
consumer's CI runs these suites against its own application.

The package is reached at `tests/cypress-tests/` in every consumer, which is the path used below.
Suite installs it into `vendor/spryker/cypress-tests/` and links it there from the Composer
`post-install-cmd` (`tools/cypress/link-cypress-tests.sh`); a demoshop that still maps the
`spryker-test` type with `installer-paths` installs it there directly. With the link, an install that
runs with `--no-scripts` leaves `tests/cypress-tests/` missing, and the suites with it.

## Layout

Paths below are relative to `api/`.

```
bootstrap.php                                   Autoloads the SprykerApiTest namespace
tests/SprykerApiTest/Glue/<Module>/
    codeception.yml                             Suites of the module, `bootstrap: ../../../../bootstrap.php`
    StorefrontApi/Integration/*Test.php         Full-layer Storefront API tests
    StorefrontApi/Logic/*Test.php               Provider/processor-level Storefront API tests
    BackendApi/Integration/*Test.php            Full-layer Backend API tests
    RestApi/*Cest.php, JsonApi/*Cest.php,       Legacy Glue REST tests over HTTP
    BackendApi/*Cest.php
    _support/                                   Actor and helpers of the module
```

- Namespace: `SprykerApiTest\Glue\<Module>`. It differs from the consumer's own
  `PyzTest` namespace, so a test here never collides with a test of the consumer.
- Every module `codeception.yml` sets `bootstrap: ../../../../bootstrap.php`. The bootstrap maps
  the namespace, including classes in another module's `_support` directory, so the consumer's
  `composer.json` needs no entry for these tests.
- Suites by lane:

  | Suite | Runs |
  |---|---|
  | `StorefrontApiLogic`, `StorefrontApiIntegration` | host lane over SQLite, one configuration at a time |
  | `BackendApiIntegration` | docker lane, booted Glue Backend application |
  | `RestApi`, `JsonApi`, `BackendApi` (Cests) | docker lane, HTTP against the running application, data from `codecept fixtures` |
  | `Unit` | anywhere, no application |

  The docker-lane suites run from the consumer's root `codeception.yml`, which lists
  `tests/cypress-tests/api/tests/SprykerApiTest/*/*` under `include`.
- The suites use the consumer's own environment helper
  (`environmentModule: '\PyzTest\Shared\Testify\Helper\Environment'`), which resolves the
  application root from its own location. The package may therefore sit at any depth.

## Running the tests in a consumer

The consumer runs each Storefront module configuration on its own:

```bash
vendor/bin/codecept build -c tests/cypress-tests/api/tests/SprykerApiTest/Glue/<Module>/codeception.yml
vendor/bin/codecept run -c tests/cypress-tests/api/tests/SprykerApiTest/Glue/<Module>/codeception.yml StorefrontApiIntegration
```

The Storefront suites run on the host lane over SQLite with `APPLICATION_ENV=devtest`, the same way
suite runs its own API Platform suites. The docker-lane suites run from the root configuration,
or one module at a time:

```bash
docker/sdk testing codecept run -c tests/cypress-tests/api/tests/SprykerApiTest/Glue/<Module> RestApi
```

`api:contract:coverage` scans the consumer's `tests/` directory recursively, following the link, so
it counts the annotations of these tests only when the dev dependencies are installed. The gate
loads each test file by hand, and some tests use a trait next to them, so it also needs the autoloader in
`api/bootstrap.php`, which only Codeception loads on its own. The consumer loads it from an
`autoload-dev` `files` entry, only when the package is installed. Suite does it in
`test-autoload.php`:

```php
$apiPlatformTestsBootstrap = __DIR__ . '/tests/cypress-tests/api/bootstrap.php';
if (file_exists($apiPlatformTestsBootstrap)) {
    require_once $apiPlatformTestsBootstrap;
}
```

Without it the gate stops with "Trait ... not found" as soon as the package is installed.

## Resources a consumer does not ship

Not every demoshop serves every resource. Each `StorefrontApiIntegration` suite enables
`\SprykerApiTest\Glue\ApiPlatform\Helper\ApiOperationAvailabilityHelper` after
`ApiPlatformHelper`. Before each test it reads the test's `#[CoversApiOperation]` attributes and
compares them with the routes of the booted application, normalised the way the coverage gate
does. If one declared operation (verb and uriTemplate) is not served, the test is skipped with a
message naming it. A test without the attribute always runs, so a new test must declare its
operations to be skipped where they are missing.

The application that serves every operation, suite, sets `API_PLATFORM_TESTS_REQUIRE_SERVED_OPERATIONS=1`
in its CI. There the helper skips nothing: a test whose operation is missing fails before it sends a
request, so a removed or renamed route is not hidden behind a skip, nor behind a test that expects
`404`. Only the exact value `1` turns this on; any other value, `true` included, keeps the skip.
A demoshop leaves it unset.

The `BackendApiIntegration` suites and the legacy `RestApi`, `JsonApi` and `BackendApi` suites have
no such skip. A consumer that lacks a module leaves that module's directory out of its run, for
example with `codecept run:filtered --exclude 'tests/cypress-tests/api/tests/SprykerApiTest/Glue/<Module>'`.

The helper's own tests run without an application:

```bash
vendor/bin/codecept run -c tests/cypress-tests/api/tests/SprykerApiTest/Glue/ApiPlatform/codeception.yml Unit
```

## Changing a test together with the API

An API change in suite that breaks a test here needs a PR in spryker/cypress-tests too. Point the
consumer's `composer.json` at the branch while both PRs are open, as for a Cypress change:

```json
"spryker/cypress-tests": "dev-YOUR_BRANCH_NAME as dev-master"
```

run `composer update spryker/cypress-tests`, and commit `composer.json` and `composer.lock`. After
the spryker/cypress-tests PR is merged, set the constraint back to `dev-master`, run the update
again so `composer.lock` pins the merged commit, and merge the consumer PR.
