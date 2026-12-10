<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\RestRequestValidator\RestRequestValidatorConfig;
use Spryker\Glue\SalesReturnsRestApi\SalesReturnsRestApiConfig;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the returns resource error surface: the firewall denials, the declared
 * 404 and the 422 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group ReturnsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class ReturnsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * The violation the constraint reports, property path included.
     */
    protected const string RESPONSE_DETAIL_STORE_NOT_BLANK = 'store => This value should not be blank.';

    protected const string URI_RETURNS = '/returns';

    protected const string UNKNOWN_RETURN_REFERENCE = 'unknown-return-reference';

    protected const string BLANK_STORE_NAME = '';

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/returns', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenTheReturnCollectionIsRequestedThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/returns', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenTheReturnCollectionIsRequestedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/returns/{returnReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenAReturnIsRequestedThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS . '/' . static::UNKNOWN_RETURN_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/returns/{returnReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAReturnIsRequestedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any return is looked up.
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS . '/' . static::UNKNOWN_RETURN_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/returns/{returnReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReturnReferenceWhenAReturnIsRequestedThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURNS . '/' . static::UNKNOWN_RETURN_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            SalesReturnsRestApiConfig::RESPONSE_CODE_CANT_FIND_RETURN,
            SalesReturnsRestApiConfig::RESPONSE_MESSAGE_CANT_FIND_RETURN,
        );
    }

    #[CoversApiOperation('POST', '/returns', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenAReturnIsCreatedThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no actingAsCustomer() — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_RETURNS,
            $this->tester->encodeJsonApiBody(SalesReturnsRestApiConfig::RESOURCE_RETURNS, $this->buildBlankReturnRequestAttributes()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/returns', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAReturnIsCreatedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_RETURNS,
            $this->tester->encodeJsonApiBody(SalesReturnsRestApiConfig::RESOURCE_RETURNS, $this->buildBlankReturnRequestAttributes()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Both constraints are independent of one another, so one payload with a blank store and no
     * return items fires them together.
     */
    #[CoversApiOperation('POST', '/returns', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('returns', 'store', 'NotBlank')]
    #[CoversApiValidation('returns', 'returnItems', 'NotBlank')]
    public function testGivenABlankStoreAndNoReturnItemsWhenAReturnIsCreatedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_RETURNS,
            $this->tester->encodeJsonApiBody(SalesReturnsRestApiConfig::RESOURCE_RETURNS, $this->buildBlankReturnRequestAttributes()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            RestRequestValidatorConfig::RESPONSE_CODE_REQUEST_INVALID,
            static::RESPONSE_DETAIL_STORE_NOT_BLANK,
        );
        $this->assertValidationFailedForAttribute($response, 'store');
        $this->assertValidationFailedForAttribute($response, 'returnItems');
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildBlankReturnRequestAttributes(): array
    {
        return [
            'store' => static::BLANK_STORE_NAME,
            'returnItems' => [],
        ];
    }
}
