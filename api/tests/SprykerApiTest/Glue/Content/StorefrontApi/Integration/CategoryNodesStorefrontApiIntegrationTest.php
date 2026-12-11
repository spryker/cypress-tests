<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\CategoriesRestApi\CategoriesRestApiConfig;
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
 * @group CategoryNodesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CategoryNodesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * The provider quotes the message it stores, so the detail arrives wrapped in literal quotes.
     */
    protected const string RESPONSE_DETAIL_CATEGORY_NODE_NOT_FOUND = '"Cant find category node with the given id."';

    protected const string URI_CATEGORY_NODE_COLLECTION = '/category-nodes';

    protected const string URI_CATEGORY_NODE_WITH_NON_NUMERIC_ID = '/category-nodes/not-a-number';

    /**
     * High enough that no category node the fixtures create can ever claim it.
     */
    protected const int UNPUBLISHED_CATEGORY_NODE_ID = 999999;

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_NODE_ID = 'nodeId';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/category-nodes/{categoryNodeId}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACategoryNodeIsPublishedWhenItIsRequestedByNodeIdThenItsAttributesAreReturned(): void
    {
        // Arrange
        $categoryFixture = $this->tester->arrangePublishedCategoryNodeWithChild();
        $nodeId = $categoryFixture['node']->getIdCategoryNodeOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->categoryNodeUri((string)$nodeId));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($nodeId, $attributes[static::ATTRIBUTE_NODE_ID]);
        $this->assertSame($categoryFixture['name'], $attributes[static::ATTRIBUTE_NAME]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NODE_ID => $nodeId,
            static::ATTRIBUTE_NAME => $categoryFixture['name'],
            ...$this->tester->expectedCategoryMetaAttributes($categoryFixture['name']),
            'children[0].nodeId' => $categoryFixture['childNode']->getIdCategoryNodeOrFail(),
            'children[0].name' => $categoryFixture['childName'],
            'parents[0].nodeId' => $categoryFixture['rootNode']->getIdCategoryNodeOrFail(),
            'parents[0].name' => $categoryFixture['rootName'],
        ]);
        $this->assertResponseAttributesPresent($response, [
            'isActive',
            'order',
            'url',
            'children',
            'parents',
        ]);
    }

    #[CoversApiOperation('GET', '/category-nodes/{categoryNodeId}', Response::HTTP_NOT_FOUND)]
    public function testGivenNoCategoryNodeIsPublishedWhenOneIsRequestedByNodeIdThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->categoryNodeUri((string)static::UNPUBLISHED_CATEGORY_NODE_ID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            CategoriesRestApiConfig::RESPONSE_CODE_CATEGORY_NOT_FOUND,
            static::RESPONSE_DETAIL_CATEGORY_NODE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/category-nodes/{categoryNodeId}', Response::HTTP_BAD_REQUEST)]
    public function testGivenANonNumericNodeIdWhenACategoryNodeIsRequestedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CATEGORY_NODE_WITH_NON_NUMERIC_ID);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CategoriesRestApiConfig::RESPONSE_CODE_INVALID_CATEGORY_ID,
            CategoriesRestApiConfig::RESPONSE_DETAILS_INVALID_CATEGORY_ID,
        );
    }

    /**
     * The collection is addressed by node id and has no listing behaviour at all, so its only
     * response is the 400 — which is why the operation carries no success status in the schema.
     */
    #[CoversApiOperation('GET', '/category-nodes')]
    #[CoversApiOperation('GET', '/category-nodes', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoNodeIdWhenTheCategoryNodeCollectionIsRequestedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CATEGORY_NODE_COLLECTION);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            CategoriesRestApiConfig::RESPONSE_CODE_INVALID_CATEGORY_ID,
            CategoriesRestApiConfig::RESPONSE_DETAILS_INVALID_CATEGORY_ID,
        );
    }

    protected function categoryNodeUri(string $categoryNodeId): string
    {
        return static::URI_CATEGORY_NODE_COLLECTION . '/' . $categoryNodeId;
    }
}
