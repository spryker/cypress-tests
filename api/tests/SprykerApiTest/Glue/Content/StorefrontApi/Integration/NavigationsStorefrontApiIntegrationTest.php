<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Generated\Shared\Transfer\NavigationNodeLocalizedAttributesTransfer;
use Generated\Shared\Transfer\NavigationNodeTransfer;
use Generated\Shared\Transfer\NavigationTransfer;
use Orm\Zed\Url\Persistence\SpyUrlQuery;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\NavigationsRestApi\NavigationsRestApiConfig;
use Spryker\Zed\NavigationStorage\Communication\Plugin\Event\Subscriber\NavigationStorageEventSubscriber;
use Spryker\Zed\UrlStorage\Communication\Plugin\Event\Subscriber\UrlStorageEventSubscriber;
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
 * @group NavigationsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class NavigationsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_NAVIGATION_COLLECTION = '/navigations';

    protected const string UNPUBLISHED_NAVIGATION_KEY = 'unpublished-navigation';

    protected const string NAVIGATION_NODE_TYPE_EXTERNAL_URL = 'external_url';

    protected const string NAVIGATION_NODE_EXTERNAL_URL = 'https://spryker.com';

    protected const string NAVIGATION_NODE_TITLE = 'Spryker';

    /**
     * @uses \Pyz\Glue\NavigationsRestApi\NavigationsRestApiConfig::getNavigationTypeToUrlResourceIdFieldMapping()
     */
    protected const string NAVIGATION_NODE_TYPE_CATEGORY = 'category';

    protected const string RELATIONSHIP_CATEGORY_NODES = 'category-nodes';

    protected const string URI_QUERY_INCLUDE = '?include=';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_NODES = 'nodes';

    protected const string ATTRIBUTE_TITLE = 'title';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/navigations/{navigationId}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenANavigationIsPublishedWhenItIsRequestedByKeyThenItsTreeIsReturned(): void
    {
        // Arrange
        $navigationTransfer = $this->arrangePublishedNavigation();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->navigationUri($navigationTransfer->getKeyOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($navigationTransfer->getName(), $attributes[static::ATTRIBUTE_NAME]);
        $this->assertNotEmpty($attributes[static::ATTRIBUTE_NODES]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => $navigationTransfer->getNameOrFail(),
            'isActive' => $navigationTransfer->getIsActive(),
        ]);
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_NODES]);
    }

    #[CoversApiOperation('GET', '/navigations/{navigationId}')]
    #[CoversApiIncludes('category-nodes')]
    public function testGivenANavigationLinkingACategoryWhenItIsRequestedWithCategoryNodesIncludedThenTheCategoryNodeIsIncluded(): void
    {
        // Arrange
        $categoryFixture = $this->tester->arrangePublishedCategoryNode([
            new NavigationStorageEventSubscriber(),
            new UrlStorageEventSubscriber(),
        ]);
        $idCategoryNode = $categoryFixture['node']->getIdCategoryNodeOrFail();
        $navigationTransfer = $this->arrangePublishedNavigationLinkingCategoryNode($idCategoryNode);

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->navigationUri($navigationTransfer->getKeyOrFail()) . static::URI_QUERY_INCLUDE . static::RELATIONSHIP_CATEGORY_NODES,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_CATEGORY_NODES, [(string)$idCategoryNode]);
    }

    #[CoversApiOperation('GET', '/navigations/{navigationId}', Response::HTTP_NOT_FOUND)]
    public function testGivenNoNavigationIsPublishedWhenOneIsRequestedByKeyThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->navigationUri(static::UNPUBLISHED_NAVIGATION_KEY));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            NavigationsRestApiConfig::RESPONSE_CODE_NAVIGATION_NOT_FOUND,
            NavigationsRestApiConfig::RESPONSE_DETAILS_NAVIGATION_NOT_FOUND,
        );
    }

    /**
     * Navigations are addressed by key and have no listing behaviour at all, so the collection has
     * no success status in the schema and its only response is the 400.
     */
    #[CoversApiOperation('GET', '/navigations')]
    #[CoversApiOperation('GET', '/navigations', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoNavigationKeyWhenTheNavigationCollectionIsRequestedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_NAVIGATION_COLLECTION);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            NavigationsRestApiConfig::RESPONSE_CODE_NAVIGATION_ID_IS_NOT_SPECIFIED,
            NavigationsRestApiConfig::RESPONSE_DETAILS_NAVIGATION_ID_IS_NOT_SPECIFIED,
        );
    }

    protected function arrangePublishedNavigation(): NavigationTransfer
    {
        $this->tester->registerEventSubscribers([new NavigationStorageEventSubscriber()]);

        // The builder's faked key carries spaces and a full stop, which no route can carry.
        $navigationTransfer = $this->tester->haveNavigation([
            NavigationTransfer::KEY => uniqid('navigation-', false),
            NavigationTransfer::IS_ACTIVE => true,
        ]);

        $this->tester->haveNavigationNode([
            NavigationNodeTransfer::FK_NAVIGATION => $navigationTransfer->getIdNavigationOrFail(),
            NavigationNodeTransfer::IS_ACTIVE => true,
            NavigationNodeTransfer::NODE_TYPE => static::NAVIGATION_NODE_TYPE_EXTERNAL_URL,
            NavigationNodeTransfer::NAVIGATION_NODE_LOCALIZED_ATTRIBUTES => [
                (new NavigationNodeLocalizedAttributesTransfer())
                    ->setFkLocale($this->tester->getCurrentLocale()->getIdLocaleOrFail())
                    ->setTitle(static::NAVIGATION_NODE_TITLE)
                    ->setExternalUrl(static::NAVIGATION_NODE_EXTERNAL_URL),
            ],
        ]);

        $this->tester->publishPendingEvents();
        $this->tester->resetStorageCaches();

        return $navigationTransfer;
    }

    protected function arrangePublishedNavigationLinkingCategoryNode(int $idCategoryNode): NavigationTransfer
    {
        $navigationTransfer = $this->tester->haveNavigation([
            NavigationTransfer::KEY => uniqid('navigation-', false),
            NavigationTransfer::IS_ACTIVE => true,
        ]);

        $this->tester->haveNavigationNode([
            NavigationNodeTransfer::FK_NAVIGATION => $navigationTransfer->getIdNavigationOrFail(),
            NavigationNodeTransfer::IS_ACTIVE => true,
            NavigationNodeTransfer::NODE_TYPE => static::NAVIGATION_NODE_TYPE_CATEGORY,
            NavigationNodeTransfer::NAVIGATION_NODE_LOCALIZED_ATTRIBUTES => [
                (new NavigationNodeLocalizedAttributesTransfer())
                    ->setFkLocale($this->tester->getCurrentLocale()->getIdLocaleOrFail())
                    ->setTitle(static::NAVIGATION_NODE_TITLE)
                    ->setFkUrl(SpyUrlQuery::create()->filterByFkResourceCategorynode($idCategoryNode)->findOne()->getIdUrl()),
            ],
        ]);

        $this->tester->publishPendingEvents();
        $this->tester->resetStorageCaches();

        return $navigationTransfer;
    }

    protected function navigationUri(string $navigationKey): string
    {
        return static::URI_NAVIGATION_COLLECTION . '/' . $navigationKey;
    }
}
