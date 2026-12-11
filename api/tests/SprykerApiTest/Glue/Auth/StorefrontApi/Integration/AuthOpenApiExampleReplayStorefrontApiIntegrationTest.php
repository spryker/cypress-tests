<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestRefreshTokensAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Auth\AuthApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every token operation against a token pair the stack
 * issued, so the revocation reaches a real token instead of stopping at the firewall.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group AuthOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('access-tokens', 'refresh-tokens')]
class AuthOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string TOKEN_TYPE_BEARER = 'Bearer';

    protected const string URI_VARIABLE_REFRESH_TOKEN = 'refreshToken';

    protected AuthApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $issuedTokens = $this->tester->arrangeIssuedTokenPair();

        return new OpenApiExampleReplayContext(
            [static::URI_VARIABLE_REFRESH_TOKEN => (string)$issuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN]],
            [static::HEADER_AUTHORIZATION => static::TOKEN_TYPE_BEARER . ' ' . (string)$issuedTokens[RestRefreshTokensAttributesTransfer::ACCESS_TOKEN]],
        );
    }
}
