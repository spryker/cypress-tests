<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\Glue\QuoteRequestsRestApi\QuoteRequestsRestApiConfig;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the quote-requests error surface: the firewall denials and the
 * declared 404/422 are produced by the real stack, no stubbed error responses.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE = 'quote-requests';

    protected const string ATTRIBUTE_CART_UUID = 'cartUuid';

    protected const string UNKNOWN_QUOTE_REQUEST_REFERENCE = 'unknown-quote-request-reference';

    protected const string UNKNOWN_CART_UUID = 'ffffffff-ffff-ffff-ffff-ffffffffffff';

    protected const string BLANK_CART_UUID = '';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/quote-requests', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetQuoteRequestCollectionThenItRespondsForbidden(): void
    {
        // Arrange
        // Intentionally no login — the request stays anonymous so the real firewall runs.

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/quote-requests', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetQuoteRequestCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act — the firewall rejects the token before any quote request is looked up.
        $response = $this->tester->handleApiRequest('GET', '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('GET', '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_NOT_FOUND,
        );
    }

    /**
     * A quote request belonging to another company user is invisible rather than forbidden: the
     * reader narrows its query by the company user asking. Without this case a reader that dropped
     * that scoping would still answer not-found everywhere else here, because every other test
     * asks for a reference nobody owns.
     */
    #[CoversApiOperation('GET', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAQuoteRequestOfAnotherCompanyUserWhenGetQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($otherCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            '/quote-requests/' . $quoteRequestTransfer->getQuoteRequestReferenceOrFail(),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/quote-requests', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('POST', '/quote-requests', $this->encodeCartUuidBody(static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/quote-requests', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('POST', '/quote-requests', $this->encodeCartUuidBody(static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/quote-requests', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownCartUuidWhenPostQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('POST', '/quote-requests', $this->encodeCartUuidBody(static::UNKNOWN_CART_UUID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_CART_NOT_FOUND,
            QuoteRequestsRestApiConfig::EXCEPTION_MESSAGE_CART_WITH_ID_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/quote-requests', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('quote-requests', 'cartUuid', 'NotBlank')]
    public function testGivenABlankCartUuidWhenPostQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->handleApiRequest('POST', '/quote-requests', $this->encodeCartUuidBody(static::BLANK_CART_UUID));

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CART_UUID);
    }

    #[CoversApiOperation('PATCH', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPatchQuoteRequestThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE,
            $this->encodeCartUuidBody(static::UNKNOWN_CART_UUID, static::UNKNOWN_QUOTE_REQUEST_REFERENCE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('PATCH', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPatchQuoteRequestThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE,
            $this->encodeCartUuidBody(static::UNKNOWN_CART_UUID, static::UNKNOWN_QUOTE_REQUEST_REFERENCE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('PATCH', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPatchQuoteRequestThenItRespondsNotFound(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteTransfer = $this->tester->arrangePersistedCart($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/quote-requests/' . static::UNKNOWN_QUOTE_REQUEST_REFERENCE,
            $this->encodeCartUuidBody((string)$quoteTransfer->getUuid(), static::UNKNOWN_QUOTE_REQUEST_REFERENCE),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_NOT_FOUND,
        );
    }

    #[CoversApiOperation('PATCH', '/quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('quote-requests', 'cartUuid', 'NotBlank')]
    public function testGivenABlankCartUuidWhenPatchQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/quote-requests/' . $quoteRequestTransfer->getQuoteRequestReference(),
            $this->encodeCartUuidBody(static::BLANK_CART_UUID, (string)$quoteRequestTransfer->getQuoteRequestReference()),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_CART_UUID);
    }

    protected function encodeCartUuidBody(string $cartUuid, ?string $quoteRequestReference = null): string
    {
        return $this->tester->encodeJsonApiBody(
            static::RESOURCE_TYPE,
            [static::ATTRIBUTE_CART_UUID => $cartUuid],
            $quoteRequestReference,
        );
    }
}
