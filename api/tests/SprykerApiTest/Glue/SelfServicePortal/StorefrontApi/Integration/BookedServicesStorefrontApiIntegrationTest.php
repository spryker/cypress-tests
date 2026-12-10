<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SalesProductClassTransfer;
use Generated\Shared\Transfer\SspServiceTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerFeature\Shared\SelfServicePortal\SelfServicePortalConfig;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the booked-services collection, including its two auth negatives.
 *
 * A booked service is not an entity of its own: it is a sales order item carrying the service
 * product class, which is why the arrange persists a real order and then tags its first item.
 * Without a company-order or business-unit-order permission the criteria expander narrows the read
 * to the authenticated customer's own orders, and that is the scope these tests assert.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group BookedServicesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class BookedServicesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_BOOKED_SERVICE_COLLECTION = '/booked-services';

    /**
     * The OMS process the Sales test helper drives the arranged order through.
     */
    protected const string STATE_MACHINE_PROCESS_NAME = 'Test01';

    protected SelfServicePortalApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/booked-services')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnOrderedServiceItemWhenGetCollectionThenItIsReturnedWithItsProductNameAndState(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $serviceItemTransfer = $this->arrangeBookedServiceFor($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_BOOKED_SERVICE_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertCount(1, $data);

        $attributes = $data[0][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($serviceItemTransfer->getName(), $attributes[SspServiceTransfer::PRODUCT_NAME]);
        $this->assertNotEmpty($attributes[SspServiceTransfer::STATE_NAME]);
        $this->assertNotEmpty($attributes[SspServiceTransfer::CREATED_AT]);
        $this->assertResponseAttributes($response, [
            SspServiceTransfer::PRODUCT_NAME => $serviceItemTransfer->getNameOrFail(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            SspServiceTransfer::STATE_NAME,
            SspServiceTransfer::CREATED_AT,
            static::ATTRIBUTE_PAGINATION_NUM_FOUND,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    /**
     * The order items of another customer are out of scope for a reader holding no company-order
     * permission, so the collection comes back empty rather than forbidden.
     */
    #[CoversApiOperation('GET', '/booked-services')]
    public function testGivenOnlyAnotherCustomersServiceItemWhenGetCollectionThenItIsEmpty(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->arrangeBookedServiceFor($otherCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_BOOKED_SERVICE_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA]);
    }

    #[CoversApiOperation('GET', '/booked-services', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetCollectionThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->handleApiRequest('GET', static::URI_BOOKED_SERVICE_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/booked-services', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_BOOKED_SERVICE_COLLECTION);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Places an order for the company user's customer and tags its first item with the service
     * product class, which is what turns an ordinary order item into a booked service.
     */
    protected function arrangeBookedServiceFor(CompanyUserTransfer $companyUserTransfer): ItemTransfer
    {
        $this->tester->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);

        $saveOrderTransfer = $this->tester->haveOrder([
            QuoteTransfer::CUSTOMER_REFERENCE => $companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail(),
        ], static::STATE_MACHINE_PROCESS_NAME);

        $salesProductClassTransfer = $this->tester->haveSalesProductClass([
            SalesProductClassTransfer::NAME => (new SelfServicePortalConfig())->getServiceProductClassName(),
        ]);

        /** @var \Generated\Shared\Transfer\ItemTransfer $serviceItemTransfer */
        $serviceItemTransfer = $saveOrderTransfer->getOrderItems()->offsetGet(0);

        $this->tester->haveSalesOrderItemToProductClass(
            $serviceItemTransfer->getIdSalesOrderItemOrFail(),
            $salesProductClassTransfer->getIdSalesProductClassOrFail(),
        );

        return $serviceItemTransfer;
    }
}
