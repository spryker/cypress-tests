<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ApiPlatform\Helper;

use Codeception\Module;
use Codeception\Test\TestCaseWrapper;
use Codeception\Test\Unit;
use Codeception\TestInterface;
use SprykerApiTest\Glue\ApiPlatform\ApiOperationAvailability;
use SprykerApiTest\Glue\ApiPlatform\FailInTestSetUpMetadata;
use SprykerTest\ApiPlatform\Test\AbstractApiTestCase;
use SprykerTest\Shared\Propel\Helper\TransactionHelper;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouterInterface;
use WeakMap;

/**
 * Skips a test when the application under test does not serve an operation the test declares in
 * `#[CoversApiOperation]`. These tests run in suite and in every demoshop, and a demoshop that
 * does not ship a resource has no route for it. A test without the attribute always runs.
 *
 * The application that serves every operation (suite) sets `API_PLATFORM_TESTS_REQUIRE_SERVED_OPERATIONS=1`.
 * There a missing operation is a defect, so the test fails in its `setUp()` instead of being skipped.
 * It does not run its own request: a test that expects 404 from an unknown resource would pass
 * against a removed route.
 *
 * Enable it after `ApiPlatformHelper`, so with `bootOnce` the kernel is already booted.
 */
class ApiOperationAvailabilityHelper extends Module
{
    public const string ENV_REQUIRE_SERVED_OPERATIONS = 'API_PLATFORM_TESTS_REQUIRE_SERVED_OPERATIONS';

    protected const string SKIP_MESSAGE_PATTERN = 'The application does not serve %s, so this test does not apply to it.';

    protected const string REQUIRED_MESSAGE_PATTERN = '%s=1: the application must serve %s.';

    protected const string SERVICE_ROUTER = 'router';

    /**
     * @var \WeakMap<\Symfony\Component\HttpKernel\KernelInterface, array<array{0: string, 1: string}>>|null
     */
    protected static ?WeakMap $servedOperationsByKernel = null;

    public function _before(TestInterface $test): void
    {
        $testCase = $test instanceof TestCaseWrapper ? $test->getTestCase() : $test;

        if (!$testCase instanceof AbstractApiTestCase) {
            return;
        }

        $apiOperationAvailability = new ApiOperationAvailability();
        $declaredOperations = $apiOperationAvailability->getDeclaredOperations($testCase, $testCase->name());

        if ($declaredOperations === []) {
            return;
        }

        $unservedOperations = $apiOperationAvailability->findUnservedOperations(
            $declaredOperations,
            $this->getServedOperations($testCase, $test, $apiOperationAvailability),
        );

        if ($unservedOperations === []) {
            return;
        }

        $this->rejectUnservedOperations($testCase, $unservedOperations);
    }

    /**
     * @param array<string> $unservedOperations
     */
    protected function rejectUnservedOperations(Unit $testCase, array $unservedOperations): void
    {
        $operations = implode(', ', $unservedOperations);

        if (getenv(static::ENV_REQUIRE_SERVED_OPERATIONS) === '1') {
            $testCase->setMetadata(FailInTestSetUpMetadata::fromMetadata(
                $testCase->getMetadata(),
                sprintf(static::REQUIRED_MESSAGE_PATTERN, static::ENV_REQUIRE_SERVED_OPERATIONS, $operations),
            ));

            return;
        }

        $this->skipInTestSetUp($testCase, sprintf(static::SKIP_MESSAGE_PATTERN, $operations));
    }

    /**
     * Codeception 5.3 reports a skip set on the test's metadata from a module hook as a failure, and
     * then runs neither `setUp()` nor `tearDown()`, so the shared kernel keeps the service mocks
     * `ApiPlatformHelper` already bound. The test case gets its own copy of the metadata instead:
     * `Unit::_setUp()` reads it and throws a real PHPUnit skip, and `tearDown()` still runs.
     */
    protected function skipInTestSetUp(Unit $testCase, string $skipMessage): void
    {
        $metadata = clone $testCase->getMetadata();
        $metadata->setSkip($skipMessage);
        $testCase->setMetadata($metadata);
    }

    /**
     * @return array<array{0: string, 1: string}>
     */
    protected function getServedOperations(
        AbstractApiTestCase $testCase,
        TestInterface $test,
        ApiOperationAvailability $apiOperationAvailability,
    ): array {
        $bootCountBeforeTest = AbstractApiTestCase::getBootCount();
        $kernel = $testCase->getTestKernel();

        if (AbstractApiTestCase::getBootCount() !== $bootCountBeforeTest) {
            $this->reopenTestTransaction($test);
        }

        static::$servedOperationsByKernel ??= new WeakMap();

        if (!isset(static::$servedOperationsByKernel[$kernel])) {
            static::$servedOperationsByKernel[$kernel] = $apiOperationAvailability->collectServedOperations($this->getRouter($kernel));
        }

        return static::$servedOperationsByKernel[$kernel];
    }

    protected function getRouter(KernelInterface $kernel): RouterInterface
    {
        /** @var \Symfony\Component\Routing\RouterInterface $router */
        $router = $kernel->getContainer()->get(static::SERVICE_ROUTER);

        return $router;
    }

    /**
     * Booting the kernel here would leave the transaction `TransactionHelper` opened on the
     * connection the boot replaced, the same case `ApiPlatformHelper::reopenTestTransaction()`
     * handles. It only happens when this helper is enabled before `ApiPlatformHelper`.
     */
    protected function reopenTestTransaction(TestInterface $test): void
    {
        $transactionHelperName = '\\' . TransactionHelper::class;

        if (!$this->hasModule($transactionHelperName)) {
            return;
        }

        /** @var \SprykerTest\Shared\Propel\Helper\TransactionHelper $transactionHelper */
        $transactionHelper = $this->getModule($transactionHelperName);
        $transactionHelper->_before($test);
    }

    public function _afterSuite(): void
    {
        static::$servedOperationsByKernel = null;
    }
}
