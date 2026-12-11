<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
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
 * @group CategoryTreesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CategoryTreesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CATEGORY_TREES = '/category-trees';

    protected const string ATTRIBUTE_CATEGORY_NODES_STORAGE = 'categoryNodesStorage';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/category-trees')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenACategoryIsPublishedWhenTheCategoryTreeIsRequestedThenItListsTheCategory(): void
    {
        // Arrange
        $categoryName = $this->tester->arrangePublishedCategoryNode()['name'];

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CATEGORY_TREES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertContains(
            $categoryName,
            array_column($attributes[static::ATTRIBUTE_CATEGORY_NODES_STORAGE], 'name'),
            (string)$response->getContent(),
        );
        $this->assertResponseAttributesPresent($response, [static::ATTRIBUTE_CATEGORY_NODES_STORAGE]);
    }
}
