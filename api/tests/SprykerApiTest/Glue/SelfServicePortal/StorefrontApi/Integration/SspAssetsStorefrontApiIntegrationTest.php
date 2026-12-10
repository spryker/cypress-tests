<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Generated\Shared\Transfer\SspAssetTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the ssp-assets read and create surface.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group SspAssetsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class SspAssetsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string EXTERNAL_IMAGE_URL = 'https://example.com/created-asset.jpg';

    protected SelfServicePortalApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/ssp-assets/{reference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPersistedAssetWhenGetByReferenceThenTheSerializedAssetWithSelfLinkIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedAssetOwner();
        $sspAssetTransfer = $this->tester->haveAssetOwnedBy($companyUserTransfer);

        // Act
        $response = $this->tester->getSspAsset($sspAssetTransfer->getReferenceOrFail());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($sspAssetTransfer->getReference(), $data[static::JSON_API_KEY_ID]);

        $attributes = $data[static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($sspAssetTransfer->getName(), $attributes[SspAssetTransfer::NAME]);
        $this->assertSame($sspAssetTransfer->getSerialNumber(), $attributes[SspAssetTransfer::SERIAL_NUMBER]);
        $this->assertSame($sspAssetTransfer->getNote(), $attributes[SspAssetTransfer::NOTE]);

        // The self-link is an absolute IRI the router builds from its RequestContext, whose host is
        // a harness artifact of the reused kernel rather than anything the resource controls —
        // assert the uriTemplate path, host-independently.
        $this->assertStringEndsWith(
            $this->tester->sspAssetPath($sspAssetTransfer->getReferenceOrFail()),
            $data[static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
        $this->assertResponseAttributes($response, [
            SspAssetTransfer::NAME => $sspAssetTransfer->getNameOrFail(),
            SspAssetTransfer::SERIAL_NUMBER => $sspAssetTransfer->getSerialNumberOrFail(),
            SspAssetTransfer::NOTE => $sspAssetTransfer->getNoteOrFail(),
            SspAssetTransfer::EXTERNAL_IMAGE_URL => $sspAssetTransfer->getExternalImageUrl(),
        ]);
    }

    #[CoversApiOperation('GET', '/ssp-assets')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTwoPersistedAssetsWhenGetCollectionThenBothAreReturnedWithPagination(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedAssetOwner();
        $firstSspAssetTransfer = $this->tester->haveAssetOwnedBy($companyUserTransfer);
        $secondSspAssetTransfer = $this->tester->haveAssetOwnedBy($companyUserTransfer);

        // Act
        $response = $this->tester->getSspAssets();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertEqualsCanonicalizing(
            [$firstSspAssetTransfer->getReference(), $secondSspAssetTransfer->getReference()],
            array_column($data, static::JSON_API_KEY_ID),
        );

        $memberSelector = sprintf('[%d].', (int)array_search($firstSspAssetTransfer->getReference(), array_column($data, static::JSON_API_KEY_ID), true));
        $this->assertResponseAttributes($response, [
            $memberSelector . SspAssetTransfer::NAME => $firstSspAssetTransfer->getNameOrFail(),
            $memberSelector . SspAssetTransfer::SERIAL_NUMBER => $firstSspAssetTransfer->getSerialNumberOrFail(),
            $memberSelector . SspAssetTransfer::NOTE => $firstSspAssetTransfer->getNoteOrFail(),
        ]);
        $this->assertResponseAttributes($response, [
            $memberSelector . SspAssetTransfer::EXTERNAL_IMAGE_URL => $firstSspAssetTransfer->getExternalImageUrl(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            $memberSelector . static::ATTRIBUTE_PAGINATION_NUM_FOUND,
            $memberSelector . static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            $memberSelector . static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            $memberSelector . static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
    }

    #[CoversApiOperation('POST', '/ssp-assets')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedCompanyUserWhenPostAssetThenItIsCreatedAndReadableBack(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAssetOwner();
        $sspAssetTransfer = $this->tester->buildAsset();

        // Act
        $response = $this->tester->postSspAsset([SspAssetTransfer::NAME => $sspAssetTransfer->getNameOrFail(), SspAssetTransfer::SERIAL_NUMBER => $sspAssetTransfer->getSerialNumberOrFail(), SspAssetTransfer::NOTE => $sspAssetTransfer->getNoteOrFail(), SspAssetTransfer::EXTERNAL_IMAGE_URL => static::EXTERNAL_IMAGE_URL]);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame($sspAssetTransfer->getName(), $attributes[SspAssetTransfer::NAME]);
        $this->assertSame($sspAssetTransfer->getSerialNumber(), $attributes[SspAssetTransfer::SERIAL_NUMBER]);

        $reference = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ID];
        $followUpResponse = $this->tester->getSspAsset($reference);
        $this->assertRespondsWithStatus($followUpResponse, Response::HTTP_OK);

        $this->assertResponseAttributes($response, [
            SspAssetTransfer::NAME => $sspAssetTransfer->getNameOrFail(),
            SspAssetTransfer::SERIAL_NUMBER => $sspAssetTransfer->getSerialNumberOrFail(),
            SspAssetTransfer::NOTE => $sspAssetTransfer->getNoteOrFail(),
            SspAssetTransfer::EXTERNAL_IMAGE_URL => static::EXTERNAL_IMAGE_URL,
        ]);
    }
}
