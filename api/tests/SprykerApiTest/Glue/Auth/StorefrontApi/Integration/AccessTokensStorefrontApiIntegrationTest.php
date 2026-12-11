<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestAccessTokensAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\Auth\AuthApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the access-tokens resource: the credentials belong to a customer the
 * real Zed registration created, and the token is minted by the real OAuth stack over SQLite.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group AccessTokensStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AccessTokensStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerTest\Glue\AuthRestApi\Helper\TokenDataHelper::CUSTOMER_PASSWORD
     */
    protected const string CUSTOMER_PASSWORD = '$SecureP@ssw0rd123#';

    protected const string UNKNOWN_USERNAME = 'no-such-customer@spryker.test';

    protected const string WRONG_PASSWORD = 'wrong-password';

    protected const string MALFORMED_EMAIL = 'not-an-email';

    protected const string BLANK_VALUE = '';

    protected AuthApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/access-tokens')]
    #[CoversApiRequestAttributes]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenValidCredentialsWhenPostAccessTokensThenItRespondsCreatedWithATokenPair(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeConfirmedCustomer();

        // Act
        $response = $this->tester->postAccessToken((string)$customerTransfer->getEmail(), static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->getResourceAttributes($response);
        $this->assertNotEmpty($attributes[RestAccessTokensAttributesTransfer::ACCESS_TOKEN] ?? null);
        $this->assertNotEmpty($attributes[RestAccessTokensAttributesTransfer::REFRESH_TOKEN] ?? null);
        $this->assertSame('Bearer', $attributes[RestAccessTokensAttributesTransfer::TOKEN_TYPE] ?? null);
        $this->assertResponseAttributes($response, [
            'tokenType' => 'Bearer',
        ]);
        $this->assertResponseAttributesPresent($response, [
            'refreshToken',
            'expiresIn',
        ]);
    }

    /**
     * Legacy Glue accepted a write request that omitted the `Content-Type` header and defaulted it
     * to `application/vnd.api+json`; API Platform rejects such a request with `415` during content
     * negotiation unless {@see \Spryker\ApiPlatform\EventSubscriber\ContentTypeHeaderFallbackSubscriber}
     * restores the fallback. The credentials are deliberately wrong, so only a `401` proves the body
     * was deserialized and the request reached authentication rather than being rejected before it.
     */
    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenNoContentTypeHeaderWhenPostAccessTokensThenTheBodyIsStillDeserialized(): void
    {
        // Act
        $response = $this->tester->postAccessToken(static::UNKNOWN_USERNAME, static::WRONG_PASSWORD, ['Content-Type' => static::BLANK_VALUE]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnUnknownCustomerWhenPostAccessTokensThenItRespondsUnauthorized(): void
    {
        // Act
        $response = $this->tester->postAccessToken(static::UNKNOWN_USERNAME, static::WRONG_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAKnownCustomerAndAWrongPasswordWhenPostAccessTokensThenItRespondsUnauthorized(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeConfirmedCustomer();

        // Act
        $response = $this->tester->postAccessToken((string)$customerTransfer->getEmail(), static::WRONG_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('access-tokens', 'username', 'NotBlank')]
    public function testGivenABlankUsernameWhenPostAccessTokensThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->postAccessToken(static::BLANK_VALUE, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestAccessTokensAttributesTransfer::USERNAME);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('access-tokens', 'username', 'Email')]
    public function testGivenAMalformedUsernameWhenPostAccessTokensThenItRespondsUnprocessableEntity(): void
    {
        // Act
        $response = $this->tester->postAccessToken(static::MALFORMED_EMAIL, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestAccessTokensAttributesTransfer::USERNAME);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('access-tokens', 'password', 'NotBlank')]
    public function testGivenABlankPasswordWhenPostAccessTokensThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeConfirmedCustomer();

        // Act
        $response = $this->tester->postAccessToken((string)$customerTransfer->getEmail(), static::BLANK_VALUE);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestAccessTokensAttributesTransfer::PASSWORD);
    }
}
