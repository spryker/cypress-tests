<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Content\ContentApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Content
 * @group StorefrontApi
 * @group Integration
 * @group ContentOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('category-nodes', 'category-trees', 'navigations', 'cms-pages', 'content-banners', 'content-product-abstract-lists', 'url-resolver')]
class ContentOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    /**
     * @var array<string, string>
     */
    protected const array UNPUBLISHED_URI_VARIABLES = [
        'categoryNodeId' => '999999',
        'navigationId' => 'unpublished-navigation',
        'uuid' => '00000000-0000-0000-0000-000000000000',
        'id' => 'unpublished-content-item',
    ];

    protected ContentApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        // The cms-pages collection reads its page ids from the search backend, which has no
        // host-lane equivalent; an empty result stands in for it.
        $this->tester->stubSearchResult([]);

        return new OpenApiExampleReplayContext(static::UNPUBLISHED_URI_VARIABLES);
    }
}
