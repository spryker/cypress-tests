<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestRefreshTokensAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\AuthRestApi\AuthRestApiConfig;
use SprykerApiTest\Glue\Auth\AuthApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the refresh-tokens resource: every token the tests exchange or revoke
 * was issued by the real OAuth stack through `/access-tokens`, so the grant and the revocation run
 * against persisted tokens rather than fabricated strings.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group RefreshTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class RefreshTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string INVALID_REFRESH_TOKEN = 'invalid-refresh-token';

    protected const string INVALID_ACCESS_TOKEN = 'invalid-access-token';

    protected const string BLANK_VALUE = '';

    /**
     * How many pairs the "delete all" case issues for its customer.
     */
    protected const int ISSUED_TOKEN_PAIR_COUNT = 2;

    protected AuthApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/refresh-tokens')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAValidRefreshTokenWhenPostRefreshTokensThenItRespondsCreatedWithANewTokenPair(): void
    {
        // Arrange
        $issuedTokens = $this->tester->arrangeIssuedTokenPair();

        // Act
        $response = $this->tester->postRefreshToken((string)$issuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->getResourceAttributes($response);
        $this->assertNotEmpty($attributes[RestRefreshTokensAttributesTransfer::ACCESS_TOKEN] ?? null);
        $this->assertNotEmpty($attributes[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN] ?? null);
        $this->assertSame('Bearer', $attributes[RestRefreshTokensAttributesTransfer::TOKEN_TYPE] ?? null);
        $this->assertResponseAttributes($response, [
            'tokenType' => 'Bearer',
        ]);
        $this->assertResponseAttributesPresent($response, [
            'accessToken',
            'expiresIn',
        ]);
    }

    #[CoversApiOperation('POST', '/refresh-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnUnknownRefreshTokenWhenPostRefreshTokensThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->postRefreshToken(static::INVALID_REFRESH_TOKEN);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
        $this->assertSame(AuthRestApiConfig::RESPONSE_INVALID_REFRESH_TOKEN, $this->readFirstErrorCode($response));
    }

    #[CoversApiOperation('POST', '/refresh-tokens', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('refresh-tokens', 'refreshToken', 'NotBlank')]
    public function testGivenABlankRefreshTokenWhenPostRefreshTokensThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->postRefreshToken(static::BLANK_VALUE);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestRefreshTokensAttributesTransfer::REFRESH_TOKEN);
    }

    #[CoversApiOperation('DELETE', '/refresh-tokens/{refreshToken}')]
    public function testGivenAnAuthenticatedCustomerWhenDeleteRefreshTokenThenItRespondsNoContent(): void
    {
        // Arrange
        $issuedTokens = $this->tester->arrangeIssuedTokenPair();

        // Act
        $response = $this->tester->deleteRefreshToken((string)$issuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN], (string)$issuedTokens[RestRefreshTokensAttributesTransfer::ACCESS_TOKEN]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertRefreshTokenRevoked((string)$issuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN]);
    }

    #[CoversApiOperation('DELETE', '/refresh-tokens/{refreshToken}')]
    public function testGivenAnAuthenticatedCustomerWhenDeleteAllTheirRefreshTokensThenItRespondsNoContent(): void
    {
        // Arrange - two pairs for the one customer, so "all" means more than the single token the
        // item delete above already covers.
        [$firstIssuedTokens, $secondIssuedTokens] = $this->tester->arrangeIssuedTokenPairs(static::ISSUED_TOKEN_PAIR_COUNT);

        // Act
        $response = $this->tester->deleteAllRefreshTokens((string)$secondIssuedTokens[RestRefreshTokensAttributesTransfer::ACCESS_TOKEN]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertRefreshTokenRevoked((string)$firstIssuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN]);
        $this->assertRefreshTokenRevoked((string)$secondIssuedTokens[RestRefreshTokensAttributesTransfer::REFRESH_TOKEN]);
    }

    #[CoversApiOperation('DELETE', '/refresh-tokens/{refreshToken}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenDeleteRefreshTokenThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->deleteRefreshToken(static::INVALID_REFRESH_TOKEN);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            AuthRestApiConfig::RESPONSE_CODE_FORBIDDEN,
            AuthRestApiConfig::RESPONSE_DETAIL_MISSING_ACCESS_TOKEN,
        );
    }

    #[CoversApiOperation('DELETE', '/refresh-tokens/{refreshToken}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenDeleteRefreshTokenThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->deleteRefreshToken(static::INVALID_REFRESH_TOKEN, static::INVALID_ACCESS_TOKEN);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Revocation is idempotent by design and answers 204 for an unknown token too, so the only
     * proof it happened is that the token can no longer be exchanged.
     */
    protected function assertRefreshTokenRevoked(string $refreshToken): void
    {
        $response = $this->tester->postRefreshToken($refreshToken);

        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function readFirstErrorCode(Response $response): ?string
    {
        return $this->decodeJsonApi($response)[static::JSON_API_KEY_ERRORS][0][static::JSON_API_KEY_CODE] ?? null;
    }
}
