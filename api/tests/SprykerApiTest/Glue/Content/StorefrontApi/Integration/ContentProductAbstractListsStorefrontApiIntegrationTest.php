<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Content\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ContentProductAbstractListsRestApi\ContentProductAbstractListsRestApiConfig;
use Spryker\Shared\ContentProduct\ContentProductConfig;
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
 * @group ContentProductAbstractListsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ContentProductAbstractListsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_CONTENT_PRODUCT_ABSTRACT_LIST_COLLECTION = '/content-product-abstract-lists';

    protected const string UNPUBLISHED_CONTENT_KEY = 'unpublished-product-abstract-list';

    protected const string PARAMETER_ID_PRODUCT_ABSTRACTS = 'idProductAbstracts';

    /**
     * @var array<int>
     */
    protected const ID_PRODUCT_ABSTRACTS = [11, 22, 33];

    protected const string ATTRIBUTE_ID_PRODUCT_ABSTRACTS = 'idProductAbstracts';

    protected const string RELATIONSHIP_ABSTRACT_PRODUCTS = 'abstract-products';

    protected const string URI_QUERY_INCLUDE = '?include=';

    protected ContentApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAProductAbstractListContentItemIsPublishedWhenItIsRequestedByContentKeyThenItsProductIdsAreReturned(): void
    {
        // Arrange
        $contentTransfer = $this->tester->arrangePublishedContent(
            ContentProductConfig::CONTENT_TYPE_PRODUCT_ABSTRACT_LIST,
            ContentProductConfig::CONTENT_TERM_PRODUCT_ABSTRACT_LIST,
            [static::PARAMETER_ID_PRODUCT_ABSTRACTS => static::ID_PRODUCT_ABSTRACTS],
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->contentProductAbstractListUri($contentTransfer->getKeyOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(static::ID_PRODUCT_ABSTRACTS, $attributes[static::ATTRIBUTE_ID_PRODUCT_ABSTRACTS]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ID_PRODUCT_ABSTRACTS => static::ID_PRODUCT_ABSTRACTS,
        ]);
    }

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}')]
    #[CoversApiIncludes('abstract-products')]
    public function testGivenAProductAbstractListOfAPublishedProductWhenItIsRequestedWithAbstractProductsIncludedThenTheProductIsIncluded(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $contentTransfer = $this->tester->arrangePublishedContent(
            ContentProductConfig::CONTENT_TYPE_PRODUCT_ABSTRACT_LIST,
            ContentProductConfig::CONTENT_TERM_PRODUCT_ABSTRACT_LIST,
            [static::PARAMETER_ID_PRODUCT_ABSTRACTS => [$productConcreteTransfer->getFkProductAbstractOrFail()]],
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            $this->contentProductAbstractListUri($contentTransfer->getKeyOrFail()) . static::URI_QUERY_INCLUDE . static::RELATIONSHIP_ABSTRACT_PRODUCTS,
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_ABSTRACT_PRODUCTS, [$productConcreteTransfer->getAbstractSkuOrFail()]);
    }

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}', Response::HTTP_NOT_FOUND)]
    public function testGivenNoContentIsPublishedWhenAProductAbstractListIsRequestedByContentKeyThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', $this->contentProductAbstractListUri(static::UNPUBLISHED_CONTENT_KEY));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ContentProductAbstractListsRestApiConfig::RESPONSE_CODE_CONTENT_NOT_FOUND,
            ContentProductAbstractListsRestApiConfig::RESPONSE_DETAILS_CONTENT_NOT_FOUND,
        );
    }

    /**
     * Content product abstract lists are addressed by content key and have no listing behaviour at
     * all, so the collection has no success status in the schema and its only response is the 400.
     */
    #[CoversApiOperation('GET', '/content-product-abstract-lists')]
    #[CoversApiOperation('GET', '/content-product-abstract-lists', Response::HTTP_BAD_REQUEST)]
    public function testGivenNoContentKeyWhenTheContentProductAbstractListCollectionIsRequestedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONTENT_PRODUCT_ABSTRACT_LIST_COLLECTION);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ContentProductAbstractListsRestApiConfig::RESPONSE_CODE_CONTENT_KEY_IS_MISSING,
            ContentProductAbstractListsRestApiConfig::RESPONSE_DETAILS_CONTENT_KEY_IS_MISSING,
        );
    }

    protected function contentProductAbstractListUri(string $contentKey): string
    {
        return static::URI_CONTENT_PRODUCT_ABSTRACT_LIST_COLLECTION . '/' . $contentKey;
    }
}
