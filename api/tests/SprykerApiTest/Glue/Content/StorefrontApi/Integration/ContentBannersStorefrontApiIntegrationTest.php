<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ContentBannersRestApi\ContentBannersRestApiConfig;
use Spryker\Shared\ContentBanner\ContentBannerConfig;
use SprykerApiTest\Glue\Content\ContentApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Content
 * @group StorefrontApi
 * @group Integration
 * @group ContentBannersStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ContentBannersStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONTENT_BANNER_COLLECTION = '/content-banners';

    protected const string UNPUBLISHED_CONTENT_KEY = 'unpublished-content-banner';

    protected const string BANNER_TITLE = 'Summer Sale';

    protected const string BANNER_SUBTITLE = 'Up to 50% off';

    protected const string BANNER_IMAGE_URL = 'https://images.spryker.com/banners/summer.jpg';

    protected const string BANNER_CLICK_URL = '/en/summer-sale';

    protected const string BANNER_ALT_TEXT = 'Summer sale promotional banner';

    protected const string ATTRIBUTE_TITLE = 'title';

    protected const string ATTRIBUTE_CLICK_URL = 'clickUrl';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/content-banners/{id}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenABannerContentItemIsPublishedWhenItIsRequestedByContentKeyThenTheBannerIsReturned(): void
    {
        // Arrange
        $contentTransfer = $this->tester->arrangePublishedContent(
            ContentBannerConfig::CONTENT_TYPE_BANNER,
            ContentBannerConfig::CONTENT_TERM_BANNER,
            [
                static::ATTRIBUTE_TITLE => static::BANNER_TITLE,
                'subtitle' => static::BANNER_SUBTITLE,
                'imageUrl' => static::BANNER_IMAGE_URL,
                static::ATTRIBUTE_CLICK_URL => static::BANNER_CLICK_URL,
                'altText' => static::BANNER_ALT_TEXT,
            ],
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->contentBannerUri($contentTransfer->getKeyOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(static::BANNER_TITLE, $attributes[static::ATTRIBUTE_TITLE]);
        $this->assertSame(static::BANNER_CLICK_URL, $attributes[static::ATTRIBUTE_CLICK_URL]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_TITLE => static::BANNER_TITLE,
            'subtitle' => static::BANNER_SUBTITLE,
            'imageUrl' => static::BANNER_IMAGE_URL,
            static::ATTRIBUTE_CLICK_URL => static::BANNER_CLICK_URL,
            'altText' => static::BANNER_ALT_TEXT,
        ]);
    }

    #[CoversApiOperation('GET', '/content-banners/{id}', Response::HTTP_NOT_FOUND)]
    public function testGivenNoContentIsPublishedWhenABannerIsRequestedByContentKeyThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->contentBannerUri(static::UNPUBLISHED_CONTENT_KEY));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ContentBannersRestApiConfig::RESPONSE_CODE_CONTENT_NOT_FOUND,
            ContentBannersRestApiConfig::RESPONSE_DETAILS_CONTENT_NOT_FOUND,
        );
    }

    /**
     * The banner client resolves the stored term against its term executors, so a content item of
     * any other term reaches the resource and is rejected as an invalid content type.
     */
    #[CoversApiOperation('GET', '/content-banners/{id}', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAContentItemOfAnotherTermIsPublishedWhenItIsRequestedAsABannerThenUnprocessableEntityIsReturned(): void
    {
        // Arrange
        $contentTransfer = $this->tester->arrangePublishedContentWithoutBannerTerm();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->contentBannerUri($contentTransfer->getKeyOrFail()));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            ContentBannersRestApiConfig::RESPONSE_CODE_CONTENT_TYPE_INVALID,
            ContentBannersRestApiConfig::RESPONSE_DETAILS_CONTENT_TYPE_INVALID,
        );
    }

    /**
     * Content banners are addressed by content key and have no listing behaviour at all, so the
     * collection has no success status in the schema and its only response is the 400.
     */
    #[CoversApiOperation('GET', '/content-banners')]
    #[CoversApiOperation('GET', '/content-banners', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoContentKeyWhenTheContentBannerCollectionIsRequestedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONTENT_BANNER_COLLECTION);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ContentBannersRestApiConfig::RESPONSE_CODE_CONTENT_KEY_IS_MISSING,
            ContentBannersRestApiConfig::RESPONSE_DETAILS_CONTENT_KEY_IS_MISSING,
        );
    }

    protected function contentBannerUri(string $contentKey): string
    {
        return static::URI_CONTENT_BANNER_COLLECTION . '/' . $contentKey;
    }
}
