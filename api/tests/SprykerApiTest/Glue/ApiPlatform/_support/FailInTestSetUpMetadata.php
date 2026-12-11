<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ApiPlatform;

use Codeception\Test\Metadata;
use PHPUnit\Framework\AssertionFailedError;

/**
 * A test case's own metadata copy that fails the test in its `setUp()`.
 *
 * A failure raised from a module's `_before()` hook stops Codeception before PHPUnit runs the test,
 * so the test case's `tearDown()` never runs and the shared kernel keeps the service mocks
 * `ApiPlatformHelper` bound: the next tests fail with "service is already initialized".
 * `Unit::_setUp()` asks this metadata whether the test is blocked, first thing in `setUp()`, and the
 * answer is the failure. PHPUnit runs `tearDown()` after a failed `setUp()`.
 */
class FailInTestSetUpMetadata extends Metadata
{
    protected string $failureMessage = '';

    public static function fromMetadata(Metadata $metadata, string $failureMessage): static
    {
        $failInTestSetUpMetadata = new static();
        $failInTestSetUpMetadata->name = $metadata->name;
        $failInTestSetUpMetadata->filename = $metadata->filename;
        $failInTestSetUpMetadata->feature = $metadata->feature;
        $failInTestSetUpMetadata->index = $metadata->index;
        $failInTestSetUpMetadata->params = $metadata->params;
        $failInTestSetUpMetadata->current = $metadata->current;
        $failInTestSetUpMetadata->services = $metadata->services;
        $failInTestSetUpMetadata->reports = $metadata->reports;
        $failInTestSetUpMetadata->failureMessage = $failureMessage;

        return $failInTestSetUpMetadata;
    }

    /**
     * @throws \PHPUnit\Framework\AssertionFailedError
     */
    public function isBlocked(): bool
    {
        throw new AssertionFailedError($this->failureMessage);
    }
}
