<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the quote-request action resources — cancel, send to user, revise and
 * convert to quote. Each is a single POST that moves the quote request between the statuses the
 * real QuoteRequest facade allows.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestActionsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestActionsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_STATUS = 'status';

    protected const string ATTRIBUTE_IS_LOCKED = 'isLocked';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-cancel')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenADraftQuoteRequestWhenPostCancelThenItIsCanceled(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->cancelQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            QuoteRequestConfig::STATUS_CANCELED,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_STATUS],
        );
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_CANCELED]);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-send-to-user')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenADraftQuoteRequestWhenPostSendToUserThenItIsWaiting(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->sendQuoteRequestToUser($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            QuoteRequestConfig::STATUS_WAITING,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_STATUS],
        );
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_WAITING]);
        $this->assertResponseAttributesPresent($response, [
            'shownVersion.version',
            'shownVersion.versionReference',
            'shownVersion.cart',
            'shownVersion.metadata',
        ]);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-revise')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAReadyQuoteRequestWhenPostReviseThenItIsBackInDraft(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeReadyQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->reviseQuoteRequest($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertSame(
            QuoteRequestConfig::STATUS_DRAFT,
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_STATUS],
        );
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_DRAFT]);
    }

    #[CoversApiOperation('POST', '/quote-requests/{quoteRequestReference}/quote-request-convert-to-quote')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAReadyQuoteRequestWhenPostConvertToQuoteThenTheResultingQuoteIsLocked(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $quoteRequestTransfer = $this->tester->arrangeReadyQuoteRequest($companyUserTransfer);

        // Act
        $response = $this->tester->convertQuoteRequestToQuote($quoteRequestTransfer);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertTrue(
            $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IS_LOCKED],
        );
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_IS_LOCKED => true]);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_STATUS]);
    }
}
