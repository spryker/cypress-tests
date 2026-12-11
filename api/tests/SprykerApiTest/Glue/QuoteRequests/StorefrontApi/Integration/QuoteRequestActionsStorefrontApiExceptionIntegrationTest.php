<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Glue\QuoteRequestsRestApi\QuoteRequestsRestApiConfig;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the error surface of the quote-request action resources: the firewall
 * denials, and the 422 each action answers when the quote request is in a status that action does
 * not allow.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestActionsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestActionsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_QUOTE_REQUEST_REFERENCE = 'unknown-quote-request-reference';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-cancel', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostCancelThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->cancelQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-cancel', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostCancelThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->cancelQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-cancel', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPostCancelThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->cancelQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertNotFound($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-cancel', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAnInProgressQuoteRequestWhenPostCancelThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->cancelQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-send-to-user', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostSendToUserThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->sendQuoteRequestToUserByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-send-to-user', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostSendToUserThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->sendQuoteRequestToUserByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-send-to-user', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPostSendToUserThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->sendQuoteRequestToUserByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertNotFound($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-send-to-user', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAWaitingQuoteRequestWhenPostSendToUserThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeWaitingQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->sendQuoteRequestToUser($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-revise', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostReviseThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->reviseQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-revise', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostReviseThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->reviseQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-revise', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPostReviseThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->reviseQuoteRequestByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertNotFound($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-revise', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenADraftQuoteRequestWhenPostReviseThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->reviseQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-convert-to-quote', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostConvertToQuoteThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->convertQuoteRequestToQuoteByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-convert-to-quote', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostConvertToQuoteThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->convertQuoteRequestToQuoteByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-convert-to-quote', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenPostConvertToQuoteThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCompanyUser();

        // Act
        $response = $this->tester->convertQuoteRequestToQuoteByReference(static::UNKNOWN_QUOTE_REQUEST_REFERENCE);

        // Assert
        $this->assertNotFound($response);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-convert-to-quote', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenADraftQuoteRequestWhenPostConvertToQuoteThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->convertQuoteRequestToQuote($quoteRequestTransfer);

        // Assert
        $this->assertUnprocessableEntityForWrongQuoteRequestStatus($response);
    }

    protected function assertUnprocessableEntityForWrongQuoteRequestStatus(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_WRONG_STATUS,
            QuoteRequestsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_WRONG_STATUS,
        );
    }

    protected function assertNotFound(Response $response): void
    {
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_CODE_QUOTE_REQUEST_NOT_FOUND,
            QuoteRequestsRestApiConfig::RESPONSE_DETAIL_QUOTE_REQUEST_NOT_FOUND,
        );
    }
}
