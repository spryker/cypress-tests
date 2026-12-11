<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Stores\StorefrontApi\Integration;

use Orm\Zed\Store\Persistence\SpyStore;
use Orm\Zed\Store\Persistence\SpyStoreQuery;
use Orm\Zed\StoreStorage\Persistence\SpyStoreListStorageQuery;
use Orm\Zed\StoreStorage\Persistence\SpyStoreStorageQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\StoresApi\StoresApiConfig;
use Spryker\Glue\StoresRestApi\StoresRestApiConfig;
use SprykerApiTest\Glue\Stores\StoresApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives the store resource end to end over the docker-free host lane, and in doing so covers the
 * whole Publish & Sync publish leg: an entity event reaches a publisher, the publisher fills
 * `spy_store_storage`, and the API reads it back out of that table instead of Redis.
 *
 * The SQLite template ships the stores already published, so the scenarios that need nothing
 * published remove those storage rows first, and the others publish the stores again themselves.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Stores
 * @group StorefrontApi
 * @group Integration
 * @group StoresStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class StoresStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string STORE_NAME = 'DE';

    protected const string STORE_ENTITY_CREATED_EVENT = 'Entity.spy_store.create';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_DEFAULT_CURRENCY = 'defaultCurrency';

    protected const string URI_STORE_COLLECTION = '/stores';

    protected StoresApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/stores/{name}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAStoreIsPublishedWhenItIsRequestedByNameThenItsConfigurationIsReturned(): void
    {
        // Arrange
        $this->publishStores();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->storeUri(static::STORE_NAME));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(static::STORE_NAME, $attributes[static::ATTRIBUTE_NAME]);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_DEFAULT_CURRENCY]);
        $this->assertResponseAttributesPresent($response, [
            'countries',
            'currencies',
            'defaultCurrency',
            'locales',
            'timeZone',
        ]);
    }

    #[CoversApiOperation('GET', '/stores/{name}', Response::HTTP_NOT_FOUND)]
    public function testGivenNoStoreIsPublishedWhenAStoreIsRequestedByNameThenNotFoundIsReturned(): void
    {
        // Arrange
        $this->unpublishStores();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->storeUri(static::STORE_NAME));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            StoresApiConfig::RESPONSE_CODE_STORE_NOT_FOUND,
            StoresRestApiConfig::RESPONSE_MESSAGE_STORE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/stores')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenStoresArePublishedWhenTheCollectionIsRequestedThenEveryPublishedStoreIsListed(): void
    {
        // Arrange
        $storeNames = $this->publishStores();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_STORE_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame(
            $storeNames,
            array_column(array_column($data, static::JSON_API_KEY_ATTRIBUTES), static::ATTRIBUTE_NAME),
        );
        $this->assertResponseAttributesPresent($response, [
            'countries',
            'currencies',
            'defaultCurrency',
            'locales',
            'timeZone',
        ]);
    }

    /**
     * The store list is read through a static that caches a miss as readily as a hit, so a request
     * made before publishing pins an empty collection for the rest of the process. This is the
     * regression guard for {@see \SprykerTest\Shared\Testify\Helper\StorageCacheHelper} clearing it.
     */
    #[CoversApiOperation('GET', '/stores')]
    public function testGivenTheEmptyCollectionWasAlreadyReadWhenStoresArePublishedThenTheCollectionReflectsThem(): void
    {
        // Arrange
        $this->unpublishStores();
        $this->assertEmpty(
            $this->decodeJsonApi($this->tester->handleApiRequest('GET', static::URI_STORE_COLLECTION))[static::JSON_API_KEY_DATA],
        );

        $storeNames = $this->publishStores();
        $this->tester->resetStorageCaches();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_STORE_COLLECTION);

        // Assert
        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame(
            $storeNames,
            array_column(array_column($data, static::JSON_API_KEY_ATTRIBUTES), static::ATTRIBUTE_NAME),
        );
    }

    /**
     * Publishing is keyed on the store ids the template happens to carry, so they are read back
     * rather than assumed.
     *
     * @return array<string> The published store names, in the order the collection reports them.
     */
    protected function publishStores(): array
    {
        $storeEntities = SpyStoreQuery::create()->orderByIdStore()->find();

        $this->tester->publishEntities(
            static::STORE_ENTITY_CREATED_EVENT,
            array_map(static fn (SpyStore $storeEntity): int => $storeEntity->getIdStore(), iterator_to_array($storeEntities)),
        );

        return array_map(static fn (SpyStore $storeEntity): string => $storeEntity->getName(), iterator_to_array($storeEntities));
    }

    /**
     * The template ships the stores already published, so dynamic store mode can resolve a store at
     * boot. The test transaction rolls the deletion back.
     */
    protected function unpublishStores(): void
    {
        SpyStoreStorageQuery::create()->deleteAll();
        SpyStoreListStorageQuery::create()->deleteAll();
        $this->tester->resetStorageCaches();
    }

    protected function storeUri(string $storeName): string
    {
        return '/stores/' . $storeName;
    }
}
