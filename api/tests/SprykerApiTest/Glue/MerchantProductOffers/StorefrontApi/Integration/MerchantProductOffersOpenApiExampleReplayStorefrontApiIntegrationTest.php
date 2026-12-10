<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\MerchantProductOffers\MerchantProductOffersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

#[ReplaysOpenApiExamples(
    'merchants',
    'merchant-addresses',
    'merchant-opening-hours',
    'product-offers',
    'product-offer-availabilities',
    'product-offer-prices',
    'product-offer-service-point-availabilities',
    'service-points',
    'service-point-addresses',
    'service-types',
)]
/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group MerchantProductOffers
 * @group StorefrontApi
 * @group Integration
 * @group MerchantProductOffersOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MerchantProductOffersOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_MERCHANT_REFERENCE = 'merchantReference';

    protected const string URI_VARIABLE_PRODUCT_OFFER_REFERENCE = 'productOfferReference';

    protected const string URI_VARIABLE_SKU = 'sku';

    protected const string URI_VARIABLE_UUID = 'uuid';

    protected const string URI_VARIABLE_SERVICE_POINT_UUID = 'servicePointUuid';

    protected const string URI_PREFIX_MERCHANTS = '/merchants';

    protected const string URI_PREFIX_SERVICE_TYPES = '/service-types';

    protected const string URI_PREFIX_SERVICE_POINTS = '/service-points';

    protected const string URI_SERVICE_POINT_ADDRESS = '/service-points/{servicePointUuid}/service-point-addresses/{uuid}';

    /**
     * @var array<string>
     */
    protected const array SEARCH_BACKED_URI_TEMPLATES = ['/merchants', '/service-points'];

    protected MerchantProductOffersApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $uriTemplate = $operation->uriTemplate;

        if (in_array($uriTemplate, static::SEARCH_BACKED_URI_TEMPLATES, true)) {
            $this->tester->stubSearchResult([]);
        }

        if (str_starts_with($uriTemplate, static::URI_PREFIX_MERCHANTS)) {
            return new OpenApiExampleReplayContext([
                static::URI_VARIABLE_MERCHANT_REFERENCE => $this->tester->arrangePublishedMerchantWithAddress()->getMerchantReferenceOrFail(),
            ]);
        }

        if (str_starts_with($uriTemplate, static::URI_PREFIX_SERVICE_TYPES)) {
            return new OpenApiExampleReplayContext([
                static::URI_VARIABLE_UUID => $this->tester->arrangePublishedServiceType()->getUuidOrFail(),
            ]);
        }

        if (str_starts_with($uriTemplate, static::URI_PREFIX_SERVICE_POINTS)) {
            $servicePointTransfer = $this->tester->arrangeServicePoint();
            $servicePointAddressTransfer = $this->tester->arrangePublishedServicePointAddress($servicePointTransfer);

            return new OpenApiExampleReplayContext([
                static::URI_VARIABLE_SERVICE_POINT_UUID => $servicePointTransfer->getUuidOrFail(),
                static::URI_VARIABLE_UUID => $uriTemplate === static::URI_SERVICE_POINT_ADDRESS
                    ? $servicePointAddressTransfer->getUuidOrFail()
                    : $servicePointTransfer->getUuidOrFail(),
            ]);
        }

        $productOfferTransfer = $this->tester->arrangeProductOfferWithPublishedAvailability();
        $productConcreteTransfer = $this->tester->getArrangedProductConcrete();

        return new OpenApiExampleReplayContext([
            static::URI_VARIABLE_PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            static::URI_VARIABLE_SKU => $productConcreteTransfer->getSkuOrFail(),
        ]);
    }
}
