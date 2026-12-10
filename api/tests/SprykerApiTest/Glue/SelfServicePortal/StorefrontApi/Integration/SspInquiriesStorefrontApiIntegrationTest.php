<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SspInquiryTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerFeature\Shared\SelfServicePortal\SelfServicePortalConfig;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the ssp-inquiries read and create surface.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group SspInquiriesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class SspInquiriesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_SSP_ASSET_REFERENCE = 'sspAssetReference';

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected const string STATE_MACHINE_PROCESS_NAME = 'Test01';

    protected SelfServicePortalApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/ssp-inquiries/{reference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedInquiryWhenGetByReferenceThenTheSerializedInquiryWithSelfLinkIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedInquiryOwner();
        $sspInquiryTransfer = $this->tester->haveInquiryRaisedBy($companyUserTransfer);

        // Act
        $response = $this->tester->getSspInquiry($sspInquiryTransfer->getReferenceOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($sspInquiryTransfer->getReference(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($sspInquiryTransfer->getSubject(), $attributes[SspInquiryTransfer::SUBJECT]);
        $this->assertSame($sspInquiryTransfer->getDescription(), $attributes[SspInquiryTransfer::DESCRIPTION]);
        $this->assertSame($sspInquiryTransfer->getType(), $attributes[SspInquiryTransfer::TYPE]);

        // The self-link is an absolute IRI the router builds from its RequestContext, whose host is
        // a harness artifact of the reused kernel rather than anything the resource controls —
        // assert the uriTemplate path, host-independently.
        $this->assertStringEndsWith(
            $this->tester->sspInquiryPath($sspInquiryTransfer->getReferenceOrFail()),
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertResponseAttributes($response, [
            SspInquiryTransfer::SUBJECT => $sspInquiryTransfer->getSubjectOrFail(),
            SspInquiryTransfer::DESCRIPTION => $sspInquiryTransfer->getDescriptionOrFail(),
            SspInquiryTransfer::TYPE => $sspInquiryTransfer->getTypeOrFail(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'status',
            'isCancellable',
        ]);
    }

    #[CoversApiOperation('GET', '/ssp-inquiries')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedInquiriesWhenGetCollectionThenBothAreReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedInquiryOwner();
        $firstSspInquiryTransfer = $this->tester->haveInquiryRaisedBy($companyUserTransfer);
        $secondSspInquiryTransfer = $this->tester->haveInquiryRaisedBy($companyUserTransfer);

        // Act
        $response = $this->tester->getSspInquiries();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertEqualsCanonicalizing(
            [$firstSspInquiryTransfer->getReference(), $secondSspInquiryTransfer->getReference()],
            array_column($data, static::JSON_API_KEY_ID),
        );

        $memberSelector = sprintf('[%d].', (int)array_search($firstSspInquiryTransfer->getReference(), array_column($data, static::JSON_API_KEY_ID), true));
        $this->assertResponseAttributes($response, [
            $memberSelector . SspInquiryTransfer::SUBJECT => $firstSspInquiryTransfer->getSubjectOrFail(),
            $memberSelector . SspInquiryTransfer::DESCRIPTION => $firstSspInquiryTransfer->getDescriptionOrFail(),
            $memberSelector . SspInquiryTransfer::TYPE => $firstSspInquiryTransfer->getTypeOrFail(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            $memberSelector . 'status',
            $memberSelector . 'isCancellable',
            $memberSelector . static::ATTRIBUTE_PAGINATION_NUM_FOUND,
            $memberSelector . static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            $memberSelector . static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            $memberSelector . static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes('type', 'subject', 'description')]
    public function testGivenAPermittedCompanyUserWhenPostInquiryThenItIsCreatedAndReadableBack(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedInquiryOwner();
        $attributes = $this->tester->validSspInquiryAttributes();

        // Act
        $response = $this->tester->postSspInquiry($attributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame(
            $attributes[SspInquiryTransfer::SUBJECT],
            $data[static::JSON_API_KEY_ATTRIBUTES][SspInquiryTransfer::SUBJECT],
        );

        $followUpResponse = $this->tester->getSspInquiry($data[static::JSON_API_KEY_ID]);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);

        $this->assertResponseAttributes($response, [
            SspInquiryTransfer::SUBJECT => $attributes[SspInquiryTransfer::SUBJECT],
            SspInquiryTransfer::DESCRIPTION => $attributes[SspInquiryTransfer::DESCRIPTION],
            SspInquiryTransfer::TYPE => $attributes[SspInquiryTransfer::TYPE],
        ]);
        $this->assertResponseAttributesPresent($response, [
            'status',
            'isCancellable',
        ]);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries')]
    #[CoversApiRequestAttributes('sspAssetReference')]
    public function testGivenAnOwnAssetWhenPostAnAssetInquiryThenItIsCreatedAgainstThatAsset(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedAssetInquiryOwner();
        $sspAssetTransfer = $this->tester->haveAssetOwnedBy($companyUserTransfer);
        $attributes = $this->tester->validSspInquiryAttributes([
            SspInquiryTransfer::TYPE => SelfServicePortalConfig::SSP_ASSET_SSP_INQUIRY_SOURCE,
            static::ATTRIBUTE_SSP_ASSET_REFERENCE => $sspAssetTransfer->getReferenceOrFail(),
        ]);

        // Act
        $response = $this->tester->postSspInquiry($attributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributes($response, [
            SspInquiryTransfer::TYPE => SelfServicePortalConfig::SSP_ASSET_SSP_INQUIRY_SOURCE,
            SspInquiryTransfer::SUBJECT => $attributes[SspInquiryTransfer::SUBJECT],
            static::ATTRIBUTE_SSP_ASSET_REFERENCE => $sspAssetTransfer->getReferenceOrFail(),
        ]);
    }

    #[CoversApiOperation('POST', '/ssp-inquiries')]
    #[CoversApiRequestAttributes('orderReference')]
    public function testGivenAnOwnOrderWhenPostAnOrderInquiryThenItIsCreatedAgainstThatOrder(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedInquiryOwner();
        $this->tester->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);
        $saveOrderTransfer = $this->tester->haveOrder([
            QuoteTransfer::CUSTOMER_REFERENCE => $companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail(),
        ], static::STATE_MACHINE_PROCESS_NAME);
        $attributes = $this->tester->validSspInquiryAttributes([
            SspInquiryTransfer::TYPE => SelfServicePortalConfig::ORDER_SSP_INQUIRY_SOURCE,
            static::ATTRIBUTE_ORDER_REFERENCE => $saveOrderTransfer->getOrderReferenceOrFail(),
        ]);

        // Act
        $response = $this->tester->postSspInquiry($attributes);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
        $this->assertResponseAttributes($response, [
            SspInquiryTransfer::TYPE => SelfServicePortalConfig::ORDER_SSP_INQUIRY_SOURCE,
            SspInquiryTransfer::SUBJECT => $attributes[SspInquiryTransfer::SUBJECT],
            static::ATTRIBUTE_ORDER_REFERENCE => $saveOrderTransfer->getOrderReferenceOrFail(),
        ]);
    }
}
