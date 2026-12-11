<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Generated\Shared\Transfer\ProductOfferServiceTransfer;
use Generated\Shared\Transfer\ServicePointTransfer;
use Generated\Shared\Transfer\ServiceTransfer;
use Generated\Shared\Transfer\ServiceTypeTransfer;
use Generated\Shared\Transfer\ShipmentTypeTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\MerchantProductOffers\MerchantProductOffersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group MerchantProductOffers
 * @group StorefrontApi
 * @group Integration
 * @group ProductOfferServicePointAvailabilitiesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductOfferServicePointAvailabilitiesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\MerchantProductOffers\Helper\MerchantDataHelper::OFFER_STOCK_QUANTITY
     */
    protected const string OFFER_STOCK_QUANTITY = '7';

    protected const string URI_PRODUCT_OFFER_SERVICE_POINT_AVAILABILITIES = '/product-offer-service-point-availabilities';

    protected const string RESOURCE_TYPE = 'product-offer-service-point-availabilities';

    protected const string ATTRIBUTE_MERCHANT_REFERENCE = 'merchantReference';

    protected const string ATTRIBUTE_SERVICE_POINT_UUIDS = 'servicePointUuids';

    protected const string ATTRIBUTE_SERVICE_TYPE_UUID = 'serviceTypeUuid';

    protected const string ATTRIBUTE_SHIPMENT_TYPE_UUID = 'shipmentTypeUuid';

    protected const string ATTRIBUTE_REQUEST_ITEMS = 'productOfferServicePointAvailabilityRequestItems';

    protected const string SERVICE_TYPE_NAME_PICKUP = 'Pickup';

    /**
     * @uses \Spryker\Shared\ShipmentType\ShipmentTypeConfig::SHIPMENT_TYPE_DELIVERY
     */
    protected const string SHIPMENT_TYPE_KEY_DELIVERY = 'delivery';

    protected const int REQUESTED_QUANTITY = 1;

    protected const string LEAF_PRODUCT_CONCRETE_SKU = 'productConcreteSku';

    protected const string LEAF_QUANTITY = 'quantity';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_NOT_NULL = 'This value should not be null.';

    protected const string MESSAGE_GREATER_THAN_OR_EQUAL_ZERO = 'This value should be greater than or equal to 0.';

    protected const string BLANK = '';

    /**
     * Well-formed enough to satisfy the outer Count and NotBlank rules; the request never reaches
     * the lookup that would resolve it, because the nested item fails validation first.
     */
    protected const string UNKNOWN_UUID = '00000000-0000-0000-0000-000000000000';

    protected const string UNKNOWN_SKU = 'no-such-product-sku';

    protected const int QUANTITY_NEGATIVE = -1;

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/product-offer-service-point-availabilities')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnOfferServedFromAServicePointWhenPostAvailabilitiesThenItRespondsWithThatServicePointsAvailability(): void
    {
        // Arrange
        $productOfferTransfer = $this->tester->arrangeProductOfferWithPublishedAvailability();
        $serviceTransfer = $this->arrangeOfferService($productOfferTransfer->getIdProductOfferOrFail());
        $shipmentTypeTransfer = $this->tester->haveShipmentType([
            ShipmentTypeTransfer::KEY => static::SHIPMENT_TYPE_KEY_DELIVERY,
            ShipmentTypeTransfer::IS_ACTIVE => true,
            ShipmentTypeTransfer::STORE_RELATION => (new StoreRelationTransfer())->addStores($this->tester->arrangeStore())->toArray(),
        ]);
        $this->tester->publishPendingEvents();

        $servicePointUuid = $serviceTransfer->getServicePointOrFail()->getUuidOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PRODUCT_OFFER_SERVICE_POINT_AVAILABILITIES,
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                // Without it the calculator only matches offers that carry no merchant at all.
                static::ATTRIBUTE_MERCHANT_REFERENCE => $this->tester->getArrangedMerchant()->getMerchantReferenceOrFail(),
                static::ATTRIBUTE_SERVICE_POINT_UUIDS => [$servicePointUuid],
                static::ATTRIBUTE_SERVICE_TYPE_UUID => $serviceTransfer->getServiceTypeOrFail()->getUuidOrFail(),
                static::ATTRIBUTE_SHIPMENT_TYPE_UUID => $shipmentTypeTransfer->getUuidOrFail(),
                static::ATTRIBUTE_REQUEST_ITEMS => [[
                    'productConcreteSku' => $this->tester->getArrangedProductConcrete()->getSkuOrFail(),
                    'productOfferReference' => $productOfferTransfer->getProductOfferReferenceOrFail(),
                    'quantity' => static::REQUESTED_QUANTITY,
                ]],
            ]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $availabilities = $attributes['productOfferServicePointAvailabilities'];

        $this->assertCount(1, $availabilities);
        $this->assertSame($servicePointUuid, $availabilities[0]['servicePointUuid']);

        $responseItem = $availabilities[0]['productOfferServicePointAvailabilityResponseItems'][0];

        $this->assertSame($productOfferTransfer->getProductOfferReferenceOrFail(), $responseItem['productOfferReference']);
        $this->assertSame($this->tester->getArrangedProductConcrete()->getSkuOrFail(), $responseItem['productConcreteSku']);
        $this->assertSame((int)static::OFFER_STOCK_QUANTITY, $responseItem['availableQuantity']);
        $this->assertTrue($responseItem['isAvailable']);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_MERCHANT_REFERENCE => $this->tester->getArrangedMerchant()->getMerchantReferenceOrFail(),
        ]);
        $this->assertResponseAttributesPresent($response, ['productOfferServicePointAvailabilities']);
    }

    /**
     * The three rules guard different attributes and none short-circuits another, so one rejected
     * payload fires all of them.
     */
    #[CoversApiOperation('POST', '/product-offer-service-point-availabilities', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'servicePointUuids', 'Count')]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'serviceTypeUuid', 'NotBlank')]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'shipmentTypeUuid', 'NotBlank')]
    public function testGivenNoServicePointBlankServiceTypeAndBlankShipmentTypeWhenPostAvailabilitiesThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PRODUCT_OFFER_SERVICE_POINT_AVAILABILITIES,
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_SERVICE_POINT_UUIDS => [],
                static::ATTRIBUTE_SERVICE_TYPE_UUID => '',
                static::ATTRIBUTE_SHIPMENT_TYPE_UUID => '',
                static::ATTRIBUTE_REQUEST_ITEMS => [],
            ]),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_SERVICE_POINT_UUIDS);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_SERVICE_TYPE_UUID);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_SHIPMENT_TYPE_UUID);
    }

    #[CoversApiOperation('POST', '/product-offer-service-point-availabilities', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'productOfferServicePointAvailabilityRequestItems.productConcreteSku', 'NotBlank')]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'productOfferServicePointAvailabilityRequestItems.quantity', 'NotNull')]
    public function testGivenARequestItemWithABlankSkuAndNoQuantityWhenPostAvailabilitiesThenEachOneIsRejected(): void
    {
        // Act — the outer attributes stay well-formed so the rejected leaves are the item's own.
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PRODUCT_OFFER_SERVICE_POINT_AVAILABILITIES,
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_SERVICE_POINT_UUIDS => [static::UNKNOWN_UUID],
                static::ATTRIBUTE_SERVICE_TYPE_UUID => static::UNKNOWN_UUID,
                static::ATTRIBUTE_REQUEST_ITEMS => [[
                    static::LEAF_PRODUCT_CONCRETE_SKU => static::BLANK,
                    static::LEAF_QUANTITY => null,
                ]],
            ]),
        );

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_REQUEST_ITEMS, [
            '0.' . static::LEAF_PRODUCT_CONCRETE_SKU => static::MESSAGE_NOT_BLANK,
            '0.' . static::LEAF_QUANTITY => static::MESSAGE_NOT_NULL,
        ]);
    }

    #[CoversApiOperation('POST', '/product-offer-service-point-availabilities', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-offer-service-point-availabilities', 'productOfferServicePointAvailabilityRequestItems.quantity', 'GreaterThanOrEqual')]
    public function testGivenARequestItemWithANegativeQuantityWhenPostAvailabilitiesThenItIsRejected(): void
    {
        // Act — a negative integer rather than an absent one: it passes NotNull and reaches the bound.
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_PRODUCT_OFFER_SERVICE_POINT_AVAILABILITIES,
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_SERVICE_POINT_UUIDS => [static::UNKNOWN_UUID],
                static::ATTRIBUTE_SERVICE_TYPE_UUID => static::UNKNOWN_UUID,
                static::ATTRIBUTE_REQUEST_ITEMS => [[
                    static::LEAF_PRODUCT_CONCRETE_SKU => static::UNKNOWN_SKU,
                    static::LEAF_QUANTITY => static::QUANTITY_NEGATIVE,
                ]],
            ]),
        );

        // Assert
        $this->assertNestedViolations($response, static::ATTRIBUTE_REQUEST_ITEMS, [
            '0.' . static::LEAF_QUANTITY => static::MESSAGE_GREATER_THAN_OR_EQUAL_ZERO,
        ]);
    }

    protected function arrangeOfferService(int $idProductOffer): ServiceTransfer
    {
        $serviceTransfer = $this->tester->haveService([
            ServiceTransfer::SERVICE_POINT => [
                ServicePointTransfer::IS_ACTIVE => true,
                ServicePointTransfer::STORE_RELATION => (new StoreRelationTransfer())
                    ->addStores($this->tester->arrangeStore())
                    ->toArray(),
            ],
            ServiceTransfer::SERVICE_TYPE => [ServiceTypeTransfer::NAME => static::SERVICE_TYPE_NAME_PICKUP],
        ]);

        $this->tester->haveProductOfferService([
            ProductOfferServiceTransfer::ID_PRODUCT_OFFER => $idProductOffer,
            ProductOfferServiceTransfer::ID_SERVICE => $serviceTransfer->getIdServiceOrFail(),
        ]);

        return $serviceTransfer;
    }
}
