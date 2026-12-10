<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\SelfServicePortal\StorefrontApi\Integration;

use Generated\Shared\Transfer\SspAssetTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\SelfServicePortal\SelfServicePortalApiIntegrationTester;
use SprykerFeature\Glue\SelfServicePortal\SelfServicePortalConfig;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The error surface of the ssp-assets resource: every status comes out of the real stack — the
 * firewall for the auth negatives, the Zed reader and writer for the rest.
 *
 * A request without an access token answers 403 and one with an unusable token answers 401; the
 * firewall decides both before any asset is looked up, which is why the negatives can name an
 * arbitrary reference.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group SelfServicePortal
 * @group StorefrontApi
 * @group Integration
 * @group SspAssetsStorefrontApiExceptionIntegrationTest
 * Add your own group annotations below this line
 */
class SspAssetsStorefrontApiExceptionIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string UNKNOWN_ASSET_REFERENCE = 'SSP-ASSET-DOES-NOT-EXIST';

    protected SelfServicePortalApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/ssp-assets/{reference}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReferenceWhenGetAssetThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAssetOwner();

        // Act
        $response = $this->tester->getSspAsset(static::UNKNOWN_ASSET_REFERENCE);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_ASSET_NOT_FOUND,
        );
    }

    /**
     * An asset assigned to another company's business unit is invisible rather than forbidden: the
     * criteria expander narrows the query by the reader's own business units, so the row never
     * reaches the provider.
     */
    #[CoversApiOperation('GET', '/ssp-assets/{reference}', Response::HTTP_NOT_FOUND)]
    public function testGivenAnAssetOfAnotherCompanyWhenGetAssetThenItRespondsNotFound(): void
    {
        // Arrange
        $otherCompanyUserTransfer = $this->tester->haveAssetOwner();
        $sspAssetTransfer = $this->tester->haveAssetOwnedBy($otherCompanyUserTransfer);
        $this->tester->arrangeAuthenticatedAssetOwner();

        // Act
        $response = $this->tester->getSspAsset($sspAssetTransfer->getReferenceOrFail());

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_ASSET_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/ssp-assets/{reference}', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetAssetThenItRespondsForbidden(): void
    {
        // Act — no login, so the real firewall rejects the anonymous request.
        $response = $this->tester->getSspAsset(static::UNKNOWN_ASSET_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/ssp-assets/{reference}', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAssetThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getSspAsset(static::UNKNOWN_ASSET_REFERENCE);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('GET', '/ssp-assets', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenGetAssetCollectionThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->getSspAssets();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/ssp-assets', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenGetAssetCollectionThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getSspAssets();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/ssp-assets', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostAssetThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->postSspAsset($this->anySspAssetAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/ssp-assets', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostAssetThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postSspAsset($this->anySspAssetAttributes());

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * The name is the one attribute Zed insists on; an empty one comes back as the asset-invalid-name
     * error rather than as a framework constraint violation, because the resource declares no
     * validation rules of its own.
     */
    #[CoversApiOperation('POST', '/ssp-assets', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenABlankNameWhenPostAssetThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAssetOwner();

        // Act
        $response = $this->tester->postSspAsset([SspAssetTransfer::NAME => '']);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            null,
            SelfServicePortalConfig::GLOSSARY_KEY_ASSET_INVALID_NAME,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function anySspAssetAttributes(): array
    {
        return [SspAssetTransfer::NAME => $this->tester->buildAsset()->getNameOrFail()];
    }
}
