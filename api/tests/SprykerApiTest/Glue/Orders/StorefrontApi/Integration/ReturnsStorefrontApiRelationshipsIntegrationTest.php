<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\MerchantsRestApi\MerchantsRestApiConfig;
use Spryker\Glue\SalesReturnsRestApi\SalesReturnsRestApiConfig;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for JSON:API `?include=` on the returns resource — the return-items
 * resource has no operations of its own and is reachable only as a compound-document member of a
 * return, and the merchants include resolves the merchant that sold the returned item.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group ReturnsStorefrontApiRelationshipsIntegrationTest
 * Add your own group annotations below this line
 */
class ReturnsStorefrontApiRelationshipsIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RETURN_REASON = 'Damaged on arrival';

    protected const string URI_RETURNS = '/returns';

    protected const string ATTRIBUTE_REASON = 'reason';

    protected const string ATTRIBUTE_ORDER_ITEM_UUID = 'orderItemUuid';

    protected const int RETURN_ITEM_COUNT = 1;

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/returns/{returnReference}')]
    #[CoversApiIncludes('return-items')]
    public function testGivenAPersistedReturnWhenGetWithReturnItemsIncludeThenTheReturnItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $returnTransfer = $this->tester->arrangePersistedReturn($customerTransfer);
        $returnItemTransfer = $returnTransfer->getReturnItems()->offsetGet(0);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_RETURNS . '/' . $returnTransfer->getReturnReferenceOrFail()
                . '?include=' . SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS, [$returnItemTransfer->getUuidOrFail()]);

        $payload = $this->decodeJsonApi($response);

        $linkage = $payload[static::JSON_API_KEY_DATA][static::JSON_API_KEY_RELATIONSHIPS][SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS][static::JSON_API_KEY_DATA];
        $this->assertCount(static::RETURN_ITEM_COUNT, $linkage);
        $this->assertSame($returnItemTransfer->getUuidOrFail(), $linkage[0][static::JSON_API_KEY_ID]);
        $this->assertSame(SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS, $linkage[0][static::JSON_API_KEY_TYPE]);

        $included = $payload[static::JSON_API_KEY_INCLUDED];
        $this->assertCount(static::RETURN_ITEM_COUNT, $included);
        $this->assertSame($returnItemTransfer->getUuidOrFail(), $included[0][static::JSON_API_KEY_ID]);
        $this->assertSame(SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS, $included[0][static::JSON_API_KEY_TYPE]);

        $attributes = $included[0][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(static::RETURN_REASON, $attributes[static::ATTRIBUTE_REASON]);
        $this->assertSame(
            $returnItemTransfer->getOrderItemOrFail()->getUuidOrFail(),
            $attributes[static::ATTRIBUTE_ORDER_ITEM_UUID],
        );

        // The self link is rendered absolute against the configured Glue host.
        $this->assertStringEndsWith(
            '/' . SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS . '/' . $returnItemTransfer->getUuidOrFail(),
            $included[0][static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/returns')]
    #[CoversApiIncludes('return-items')]
    public function testGivenAPersistedReturnWhenGetTheCollectionWithReturnItemsIncludeThenTheReturnItemIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $returnTransfer = $this->tester->arrangePersistedReturn($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_RETURNS . '?include=' . SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship(
            $response,
            SalesReturnsRestApiConfig::RESOURCE_RETURN_ITEMS,
            [$returnTransfer->getReturnItems()->offsetGet(0)->getUuidOrFail()],
        );
    }

    #[CoversApiOperation('GET', '/returns/{returnReference}')]
    #[CoversApiIncludes('merchants')]
    public function testGivenAReturnOfAMerchantItemWhenGetWithMerchantsIncludeThenTheMerchantIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $merchantTransfer = $this->tester->arrangePublishedMerchant();
        $returnTransfer = $this->tester->arrangePersistedMerchantReturn($customerTransfer, $merchantTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_RETURNS . '/' . $returnTransfer->getReturnReferenceOrFail()
                . '?include=' . MerchantsRestApiConfig::RESOURCE_MERCHANTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, MerchantsRestApiConfig::RESOURCE_MERCHANTS, [$merchantTransfer->getMerchantReferenceOrFail()]);
    }

    #[CoversApiOperation('GET', '/returns')]
    #[CoversApiIncludes('merchants')]
    public function testGivenAReturnOfAMerchantItemWhenGetTheCollectionWithMerchantsIncludeThenTheMerchantIsRenderedAsIncludedAndLinked(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $merchantTransfer = $this->tester->arrangePublishedMerchant();
        $this->tester->arrangePersistedMerchantReturn($customerTransfer, $merchantTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_RETURNS . '?include=' . MerchantsRestApiConfig::RESOURCE_MERCHANTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, MerchantsRestApiConfig::RESOURCE_MERCHANTS, [$merchantTransfer->getMerchantReferenceOrFail()]);
    }
}
