<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Generated\Shared\Transfer\ContentTypeAccessTransfer;
use Generated\Shared\Transfer\CustomerAccessTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CustomerAccessRestApi\CustomerAccessRestApiConfig;
use Spryker\Glue\Kernel\ClassResolver\Config\BundleConfigResolver;
use Spryker\Shared\CustomerAccess\CustomerAccessConfig;
use Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface;
use Spryker\Zed\Kernel\Locator;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the customer-access resource: the restriction list is read out of
 * `spy_unauthenticated_customer_access_storage` over the host lane, published in-process from the
 * Zed table the data helper writes.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group CustomerAccessStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CustomerAccessStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CUSTOMER_ACCESS = '/customer-access';

    protected const string ATTRIBUTE_RESOURCE_TYPES = 'resourceTypes';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/customer-access')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenNothingPublishedWhenGetCustomerAccessThenEveryMappedResourceTypeIsRestricted(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CUSTOMER_ACCESS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEqualsCanonicalizing($this->mappedResourceTypes(), $this->readResourceTypes($response));
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_RESOURCE_TYPES]);
    }

    #[CoversApiOperation('GET', '/customer-access')]
    public function testGivenAnUnrestrictedContentTypeIsPublishedWhenGetCustomerAccessThenItsResourceTypesAreOmitted(): void
    {
        // Arrange
        $this->arrangeOnlyUnrestrictedContentType(CustomerAccessConfig::CONTENT_TYPE_PRICE);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CUSTOMER_ACCESS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $contentTypeToResourceTypes = $this->contentTypeToResourceTypeMapping();
        $unrestrictedResourceTypes = $contentTypeToResourceTypes[CustomerAccessConfig::CONTENT_TYPE_PRICE];
        unset($contentTypeToResourceTypes[CustomerAccessConfig::CONTENT_TYPE_PRICE]);

        $resourceTypes = $this->readResourceTypes($response);
        $this->assertEqualsCanonicalizing(array_merge(...array_values($contentTypeToResourceTypes)), $resourceTypes);
        $this->assertSame([], array_intersect($unrestrictedResourceTypes, $resourceTypes));
    }

    /**
     * Marks every mapped content type restricted except one and runs the module's own publisher,
     * so the resource reads the row the publish leg wrote rather than a hand-placed storage entry.
     *
     * The publisher is driven through its facade rather than {@see
     * \SprykerTest\Zed\Publisher\Helper\PublishHelper}: CustomerAccessStorage registers its listener
     * with the Event module rather than the Publisher module, and that listener refuses outright to
     * run inside a transaction — which is exactly what `TransactionHelper` wraps every test in.
     */
    protected function arrangeOnlyUnrestrictedContentType(string $unrestrictedContentType): void
    {
        $contentTypeAccess = [];

        // Every mapped content type is written, not just the unrestricted one: the database template
        // already ships rows for some of them, and publishing carries the whole table into storage.
        foreach (array_keys($this->contentTypeToResourceTypeMapping()) as $contentType) {
            $contentTypeAccess[] = [
                ContentTypeAccessTransfer::CONTENT_TYPE => $contentType,
                ContentTypeAccessTransfer::IS_RESTRICTED => $contentType !== $unrestrictedContentType,
            ];
        }

        $this->tester->haveCustomerAccess([CustomerAccessTransfer::CONTENT_TYPE_ACCESS => $contentTypeAccess]);

        $this->getCustomerAccessStorageFacade()->publish();
        $this->tester->resetStorageCaches();
    }

    /**
     * @return array<string>
     */
    protected function readResourceTypes(Response $response): array
    {
        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertCount(1, $data);

        return $data[0][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_RESOURCE_TYPES];
    }

    /**
     * @return array<string>
     */
    protected function mappedResourceTypes(): array
    {
        return array_merge(...array_values($this->contentTypeToResourceTypeMapping()));
    }

    /**
     * @return array<string, array<string>>
     */
    protected function contentTypeToResourceTypeMapping(): array
    {
        // The mapping is project configuration, so the project's config class answers it when there is one.
        /** @var \Spryker\Glue\CustomerAccessRestApi\CustomerAccessRestApiConfig $customerAccessRestApiConfig */
        $customerAccessRestApiConfig = (new BundleConfigResolver())->resolve(CustomerAccessRestApiConfig::class);

        return $customerAccessRestApiConfig->getCustomerAccessContentTypeToResourceTypeMapping();
    }

    protected function getCustomerAccessStorageFacade(): CustomerAccessStorageFacadeInterface
    {
        /** @var \Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface $facade */
        $facade = Locator::getInstance()->customerAccessStorage()->facade();

        return $facade;
    }
}
