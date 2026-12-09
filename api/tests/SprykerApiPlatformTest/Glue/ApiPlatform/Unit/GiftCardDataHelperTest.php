<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Unit;

use Codeception\Lib\Di;
use Codeception\Lib\ModuleContainer;
use Codeception\Test\Unit;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\SkippedTest;
use SprykerApiPlatformTest\Glue\ApiPlatform\Helper\ApiOperationAvailabilityHelper;
use SprykerApiPlatformTest\Glue\ApiPlatform\Helper\GiftCardDataHelper;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ApiPlatform
 * @group Unit
 * @group GiftCardDataHelperTest
 * Add your own group annotations below this line
 */
class GiftCardDataHelperTest extends Unit
{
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
     * PHPUnit handles a skip before `expectException()` sees it, so the skip is caught here.
     */
    public function testGivenAnApplicationWithoutTheGiftCardModuleWhenAGiftCardIsRequestedThenTheTestIsSkipped(): void
    {
        // Arrange
        $this->setRequireServedOperations(null);
        $skippedTest = null;

        // Act
        try {
            $this->createHelperWithoutGiftCard()->haveGiftCard();
        } catch (SkippedTest $exception) {
            $skippedTest = $exception;
        }

        // Assert
        $this->assertInstanceOf(SkippedTest::class, $skippedTest);
        $this->assertStringContainsString('spryker/gift-card', $skippedTest->getMessage());
    }

    public function testGivenAnApplicationWithoutTheGiftCardModuleWhenAnActiveGiftCardIsRequestedThenTheTestIsSkipped(): void
    {
        // Arrange
        $this->setRequireServedOperations(null);
        $skippedTest = null;

        // Act
        try {
            $this->createHelperWithoutGiftCard()->haveActiveGiftCard('gift card', 5000, 'EUR');
        } catch (SkippedTest $exception) {
            $skippedTest = $exception;
        }

        // Assert
        $this->assertInstanceOf(SkippedTest::class, $skippedTest);
    }

    /**
     * The application that serves everything must not hide a missing module behind a skip.
     */
    public function testGivenTheApplicationMustServeEverythingWhenTheGiftCardModuleIsMissingThenTheTestFails(): void
    {
        // Arrange
        $this->setRequireServedOperations('1');

        // Expect
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS);

        // Act
        $this->createHelperWithoutGiftCard()->haveGiftCard();
    }

    protected function setRequireServedOperations(?string $value): void
    {
        if ($value === null) {
            putenv(ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS);

            return;
        }

        putenv(sprintf('%s=%s', ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS, $value));
    }

    protected function createHelperWithoutGiftCard(): GiftCardDataHelper
    {
        return new class (new ModuleContainer(new Di(), [])) extends GiftCardDataHelper {
            protected function isGiftCardInstalled(): bool
            {
                return false;
            }
        };
    }
}
