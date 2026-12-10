<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Generated\Shared\Transfer\SspInquiryTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerFeature\Glue\SelfServicePortal\SelfServicePortalConfig;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the ssp-inquiries resource: every status comes out of the real stack — the
 * firewall for the auth negatives, the Glue processor for the request-shape errors and Zed for the
 * rest.
 *
 * A request without an access token answers 403 and one with an unusable token answers 401; the
 * firewall decides both before any inquiry is looked up, which is why the negatives can name an
 * arbitrary reference.
 *
 * The two create failures are answered by different layers and so carry different statuses: the Glue
 * processor rejects a missing required attribute with 400 before it reaches Zed, while a value Zed
 * itself refuses comes back as 422.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group SspInquiriesStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class SspInquiriesStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_INQUIRY_REFERENCE = 'SSP-INQUIRY-DOES-NOT-EXIST';

    /**
     * One character over `SelfServicePortalConfig::SSP_INQUIRY_SUBJECT_MAX_LENGTH`.
     */
    protected const int SUBJECT_LENGTH_OVER_MAXIMUM = 256;

    protected SelfServicePortalApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/ssp-inquiries/{reference}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetInquiryThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedInquiryOwner();

        // Act
        $response = $this->tester->getSspInquiry(static::UNKNOWN_INQUIRY_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_INQUIRY_NOT_FOUND,
        );
    }

    /**
     * Another company user's inquiry is invisible rather than forbidden: the criteria expander
     * narrows the query to the reader's own inquiries, so the row never reaches the provider.
     */
    #[CoversApiOperation('GET', '/ssp-inquiries/{reference}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnInquiryOfAnotherCompanyUserWhenGetInquiryThenItRespondsNotFound(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveInquiryOwner();
        $sspInquiryTransfer = $this->tester->haveInquiryRaisedBy($otherCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedInquiryOwner();

        // Act
        $response = $this->tester->getSspInquiry($sspInquiryTransfer->getReferenceOrFail());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_INQUIRY_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/ssp-inquiries/{reference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetInquiryThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->getSspInquiry(static::UNKNOWN_INQUIRY_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/ssp-inquiries/{reference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetInquiryThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getSspInquiry(static::UNKNOWN_INQUIRY_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/ssp-inquiries', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetInquiryCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->getSspInquiries();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/ssp-inquiries', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetInquiryCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getSspInquiries();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostInquiryThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postSspInquiry($this->tester->validSspInquiryAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostInquiryThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postSspInquiry($this->tester->validSspInquiryAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoTypeWhenPostInquiryThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedInquiryOwner();

        // Act
        $response = $this->tester->postSspInquiry($this->tester->validSspInquiryAttributes([SspInquiryTransfer::TYPE => '']));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_INQUIRY_TYPE_REQUIRED,
        );
    }

    #[CoversApiOperation('POST', '/ssp-inquiries', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenASubjectOverTheMaximumLengthWhenPostInquiryThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedInquiryOwner();
        $overlongSubject = str_repeat('a', static::SUBJECT_LENGTH_OVER_MAXIMUM);

        // Act
        $response = $this->tester->postSspInquiry($this->tester->validSspInquiryAttributes([SspInquiryTransfer::SUBJECT => $overlongSubject]));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_INQUIRY_INVALID_SUBJECT_TOO_LONG,
        );
    }
}
