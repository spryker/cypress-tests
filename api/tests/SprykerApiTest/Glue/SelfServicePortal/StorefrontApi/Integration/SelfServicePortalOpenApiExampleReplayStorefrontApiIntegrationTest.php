<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group SelfServicePortalOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('ssp-assets', 'ssp-inquiries', 'booked-services')]
class SelfServicePortalOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_REFERENCE = 'reference';

    protected const string URI_PREFIX_SSP_ASSETS = '/ssp-assets';

    protected const string URI_PREFIX_SSP_INQUIRIES = '/ssp-inquiries';

    protected SelfServicePortalApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $companyUserTransfer = $this->tester->arrangeAuthenticatedAssetInquiryOwner();

        if (str_starts_with($operation->uriTemplate, static::URI_PREFIX_SSP_ASSETS)) {
            return new OpenApiExampleReplayContext([
                static::URI_VARIABLE_REFERENCE => $this->tester->haveAssetOwnedBy($companyUserTransfer)->getReferenceOrFail(),
            ]);
        }

        if (str_starts_with($operation->uriTemplate, static::URI_PREFIX_SSP_INQUIRIES)) {
            return new OpenApiExampleReplayContext([
                static::URI_VARIABLE_REFERENCE => $this->tester->haveInquiryRaisedBy($companyUserTransfer)->getReferenceOrFail(),
            ]);
        }

        return new OpenApiExampleReplayContext();
    }
}
