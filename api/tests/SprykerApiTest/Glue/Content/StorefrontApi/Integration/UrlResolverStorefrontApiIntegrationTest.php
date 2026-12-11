<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CategoriesRestApi\CategoriesRestApiConfig;
use Spryker\Glue\UrlsRestApi\UrlsRestApiConfig;
use Spryker\Zed\UrlStorage\Communication\Plugin\Event\Subscriber\UrlStorageEventSubscriber;
use SprykerApiTest\Glue\Content\ContentApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the url-resolver resource: a published category node's URL is written
 * to `spy_url_storage` by the real publisher, and the resource resolves it back to the entity it
 * points at through the registered provider plugin stack.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Content
 * @group StorefrontApi
 * @group Integration
 * @group UrlResolverStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class UrlResolverStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_URL_RESOLVER = '/url-resolver';

    protected const string URL_QUERY_PARAMETER = 'url';

    /**
     * A URL shaped like a storefront one that no fixture ever publishes.
     */
    protected const string UNRESOLVABLE_URL = '/en/no-such-page-at-all';

    protected const string ATTRIBUTE_ENTITY_TYPE = 'entityType';

    protected const string ATTRIBUTE_ENTITY_ID = 'entityId';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/url-resolver')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedCategoryUrlWhenItIsResolvedThenTheEntityTypeAndIdAreReturned(): void
    {
        // Arrange
        $categoryFixture = $this->tester->arrangePublishedCategoryNode([new UrlStorageEventSubscriber()]);
        $nodeId = $categoryFixture['node']->getIdCategoryNodeOrFail();
        $url = $this->findCategoryNodeUrl($nodeId);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->urlResolverUri($url));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(CategoriesRestApiConfig::RESOURCE_CATEGORY_NODES, $attributes[static::ATTRIBUTE_ENTITY_TYPE]);
        $this->assertSame((string)$nodeId, $attributes[static::ATTRIBUTE_ENTITY_ID]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ENTITY_TYPE => CategoriesRestApiConfig::RESOURCE_CATEGORY_NODES,
            static::ATTRIBUTE_ENTITY_ID => (string)$nodeId,
        ]);
    }

    #[CoversApiOperation('GET', '/url-resolver', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenNoUrlParameterWhenTheResolverIsRequestedThenUnprocessableEntityIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_URL_RESOLVER);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            UrlsRestApiConfig::RESPONSE_CODE_URL_REQUEST_PARAMETER_MISSING,
            UrlsRestApiConfig::RESPONSE_DETAIL_URL_REQUEST_PARAMETER_MISSING,
        );
    }

    #[CoversApiOperation('GET', '/url-resolver', Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnpublishedUrlWhenItIsResolvedThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->urlResolverUri(static::UNRESOLVABLE_URL));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            UrlsRestApiConfig::RESPONSE_CODE_URL_NOT_FOUND,
            UrlsRestApiConfig::RESPONSE_DETAIL_URL_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/url-resolver', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenAUrlIsResolvedThenUnauthorizedIsReturned(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->urlResolverUri(static::UNRESOLVABLE_URL));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    protected function urlResolverUri(string $url): string
    {
        return static::URI_URL_RESOLVER . '?' . http_build_query([static::URL_QUERY_PARAMETER => $url]);
    }

    protected function findCategoryNodeUrl(int $idCategoryNode): string
    {
        $urlEntity = SpyUrlQuery::create()
            ->filterByFkResourceCategorynode($idCategoryNode)
            ->findOne();

        $this->assertNotNull($urlEntity, 'The category fixture published no URL for its node.');

        return $urlEntity->getUrl();
    }
}
