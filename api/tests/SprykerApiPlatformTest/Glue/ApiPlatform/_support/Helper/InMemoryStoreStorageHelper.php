<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Orm\Zed\StoreStorage\Persistence\SpyStoreListStorageQuery;
use Orm\Zed\StoreStorage\Persistence\SpyStoreStorageQuery;
use SprykerTest\Client\Storage\Helper\StorageHelperTrait;

/**
 * Copies the stores the template published to storage into the in-memory storage of
 * `\SprykerTest\Client\Storage\Helper\StorageHelper`, which empties it before every test.
 *
 * In dynamic store mode the request's store is read from storage (`store:<name>`, `store_list`),
 * so a suite that swaps the storage for the in-memory one answers every request with
 * "Store not found." without these rows. Enable it after `StorageHelper`.
 */
class InMemoryStoreStorageHelper extends Module
{
    use StorageHelperTrait;

    public function _before(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        foreach (SpyStoreStorageQuery::create()->find() as $storeStorageEntity) {
            $this->getStorageHelper()->mockStorageData(
                $storeStorageEntity->getKey(),
                json_encode($storeStorageEntity->getData(), JSON_THROW_ON_ERROR),
            );
        }

        foreach (SpyStoreListStorageQuery::create()->find() as $storeListStorageEntity) {
            $this->getStorageHelper()->mockStorageData(
                $storeListStorageEntity->getKey(),
                json_encode($storeListStorageEntity->getData(), JSON_THROW_ON_ERROR),
            );
        }
    }
}
