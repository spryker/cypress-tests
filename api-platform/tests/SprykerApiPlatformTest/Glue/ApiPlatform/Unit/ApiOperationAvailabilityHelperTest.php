<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Unit;

use Codeception\Lib\Di;
use Codeception\Lib\ModuleContainer;
use Codeception\Test\Metadata;
use Codeception\Test\Unit;
use SprykerApiPlatformTest\Glue\ApiPlatform\Helper\ApiOperationAvailabilityHelper;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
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
        // Exposes the protected step, which Codeception would otherwise publish as an actor action if public.
        return new class (new ModuleContainer(new Di(), [])) extends ApiOperationAvailabilityHelper {
            public function skipInTestSetUp(Unit $testCase, string $skipMessage): void
            {
                parent::skipInTestSetUp($testCase, $skipMessage);
            }
        };
    }
}
