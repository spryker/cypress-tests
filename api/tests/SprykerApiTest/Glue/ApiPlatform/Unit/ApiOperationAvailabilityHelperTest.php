<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ApiPlatform\Unit;

use Codeception\Lib\Di;
use Codeception\Lib\ModuleContainer;
use Codeception\Test\Metadata;
use Codeception\Test\Unit;
use PHPUnit\Framework\AssertionFailedError;
use SprykerApiTest\Glue\ApiPlatform\Helper\ApiOperationAvailabilityHelper;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group ApiPlatform
 * @group Unit
 * @group ApiOperationAvailabilityHelperTest
 * Add your own group annotations below this line
 */
class ApiOperationAvailabilityHelperTest extends Unit
{
    protected const string SKIP_MESSAGE = 'The application does not serve GET /gift-cards.';

    protected const string FIXTURE_METHOD = 'runFixture';

    protected const string UNSERVED_OPERATION = 'GET /gift-cards';

    protected const string STRICT_MODE_ON = '1';

    protected ?string $originalRequireServedOperations = null;

    protected function _before(): void
    {
        $value = getenv(ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS);
        $this->originalRequireServedOperations = $value === false ? null : $value;
    }

    protected function _after(): void
    {
        $this->setRequireServedOperations($this->originalRequireServedOperations);
    }

    /**
     * Codeception treats a skip on the metadata the wrapper and the test case share as a failure, so
     * the skip must land on the test case's own copy only.
     */
    public function testGivenAMetadataSharedWithTheWrapperWhenSkippingInTestSetUpThenOnlyTheTestCaseCopyCarriesTheSkip(): void
    {
        // Arrange
        $sharedMetadata = new Metadata();
        $testCase = $this->createFixtureTestCase();
        $testCase->setMetadata($sharedMetadata);

        // Act
        $this->createHelper()->skipInTestSetUp($testCase, static::SKIP_MESSAGE);

        // Assert
        $this->assertNull($sharedMetadata->getSkip());
        $this->assertSame(static::SKIP_MESSAGE, $testCase->getMetadata()->getSkip());
    }

    public function testGivenStrictModeIsOffWhenAnOperationIsNotServedThenTheTestIsSkipped(): void
    {
        // Arrange
        $this->setRequireServedOperations(null);
        $testCase = $this->createFixtureTestCase();
        $testCase->setMetadata(new Metadata());

        // Act
        $this->createHelper()->rejectUnservedOperations($testCase, [static::UNSERVED_OPERATION]);

        // Assert
        $this->assertStringContainsString(static::UNSERVED_OPERATION, (string)$testCase->getMetadata()->getSkip());
    }

    /**
     * Suite serves every operation, so a missing one is a defect. Running the test instead would hide
     * it: a test that expects 404 from an unknown resource passes against a removed route.
     * `Unit::_setUp()` asks the test case's metadata whether the test is blocked; the answer is the failure.
     */
    public function testGivenStrictModeIsOnWhenAnOperationIsNotServedThenTheTestFailsInsteadOfBeingSkipped(): void
    {
        // Arrange
        $this->setRequireServedOperations(static::STRICT_MODE_ON);
        $testCase = $this->createFixtureTestCase();
        $testCase->setMetadata(new Metadata());

        // Act
        $this->createHelper()->rejectUnservedOperations($testCase, [static::UNSERVED_OPERATION]);

        // Assert
        try {
            $testCase->getMetadata()->isBlocked();
        } catch (AssertionFailedError $assertionFailedError) {
            $this->assertStringContainsString(static::UNSERVED_OPERATION, $assertionFailedError->getMessage());

            return;
        }

        $this->fail('Strict mode lets a test of an operation the application does not serve run.');
    }

    protected function setRequireServedOperations(?string $value): void
    {
        if ($value === null) {
            putenv(ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS);

            return;
        }

        putenv(sprintf('%s=%s', ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS, $value));
    }

    protected function createFixtureTestCase(): Unit
    {
        return new class (static::FIXTURE_METHOD) extends Unit {
            public function runFixture(): void
            {
            }
        };
    }

    protected function createHelper(): ApiOperationAvailabilityHelper
    {
        // Exposes the protected steps, which Codeception would otherwise publish as an actor action if public.
        return new class (new ModuleContainer(new Di(), [])) extends ApiOperationAvailabilityHelper {
            public function skipInTestSetUp(Unit $testCase, string $skipMessage): void
            {
                parent::skipInTestSetUp($testCase, $skipMessage);
            }

            public function rejectUnservedOperations(Unit $testCase, array $unservedOperations): void
            {
                parent::rejectUnservedOperations($testCase, $unservedOperations);
            }
        };
    }
}
