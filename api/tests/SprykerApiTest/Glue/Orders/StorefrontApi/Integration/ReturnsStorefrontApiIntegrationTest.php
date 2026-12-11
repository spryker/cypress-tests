<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\SalesReturnsRestApi\SalesReturnsRestApiConfig;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the returns resource over the docker-free host lane: the request
 * crosses the real firewall, the SalesReturn client, the in-process Zed leg and SQLite.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group ReturnsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ReturnsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string STORE_NAME = 'DE';

    protected const string URI_RETURNS = '/returns';

    protected const int RETURN_COUNT = 1;

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/returns')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAReturnableOrderItemWhenAReturnIsCreatedThenItIsPersistedAndSerialized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $itemTransfer = $this->tester->arrangeReturnableOrderItem($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_RETURNS,
            $this->tester->encodeJsonApiBody(
                SalesReturnsRestApiConfig::RESOURCE_RETURNS,
                $this->tester->buildReturnRequestAttributes($itemTransfer),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertNotEmpty($attributes['returnReference']);
        $this->assertSame(static::STORE_NAME, $attributes['store']);
        $this->assertSame($customerTransfer->getCustomerReference(), $attributes['customerReference']);
        $this->assertResponseAttributes($response, [
            'store' => static::STORE_NAME,
            'customerReference' => $customerTransfer->getCustomerReference(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'returnTotals.refundTotal',
            'returnTotals.remunerationTotal',
        ]);
    }

    #[CoversApiOperation('GET', '/returns')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedReturnWhenTheReturnCollectionIsRequestedThenItIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $returnTransfer = $this->tester->arrangePersistedReturn($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::RETURN_COUNT, $data);
        $this->assertSame($returnTransfer->getReturnReference(), $data[0][static::JSON_API_KEY_ID]);
        $this->assertSame(static::RETURN_COUNT, $data[0][static::JSON_API_KEY_ATTRIBUTES]['pagination']['numFound']);
        $this->assertResponseAttributes($response, [
            'store' => static::STORE_NAME,
            'customerReference' => $customerTransfer->getCustomerReference(),
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::RETURN_COUNT,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'returnTotals.refundTotal',
            'returnTotals.remunerationTotal',
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    #[CoversApiOperation('GET', '/returns/{returnReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedReturnWhenItIsRequestedByReferenceThenItIsReturned(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $returnTransfer = $this->tester->arrangePersistedReturn($customerTransfer);
        $this->tester->actingAsCustomer($customerTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS . '/' . $returnTransfer->getReturnReferenceOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($returnTransfer->getReturnReference(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame($customerTransfer->getCustomerReference(), $data[static::JSON_API_KEY_ATTRIBUTES]['customerReference']);
        $this->assertResponseAttributes($response, [
            'store' => static::STORE_NAME,
            'customerReference' => $customerTransfer->getCustomerReference(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'returnTotals.refundTotal',
            'returnTotals.remunerationTotal',
        ]);
    }
}
