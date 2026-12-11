<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Vertex\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Vertex\VertexApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of the tax id validation as an authenticated customer, with the
 * tax service active and only its transport stubbed.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Vertex
 * @group StorefrontApi
 * @group Integration
 * @group VertexOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('tax-id-validate')]
class VertexOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string RESPONSE_KEY_TAX_NUMBER_FORMAT_VALID = 'buyer_tax_number_format_valid';

    protected const string RESPONSE_KEY_TAX_NUMBER_VALID = 'buyer_tax_number_valid';

    protected VertexApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->tester->haveVertexSelectedAsTaxProvider();
        $this->tester->haveVertexActivatedForTheStorefront();
        $this->tester->stubTaxServiceResponse([
            static::RESPONSE_KEY_TAX_NUMBER_FORMAT_VALID => true,
            static::RESPONSE_KEY_TAX_NUMBER_VALID => true,
        ]);
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        return new OpenApiExampleReplayContext();
    }
}
