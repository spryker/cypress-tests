<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ContentTransfer;
use Generated\Shared\Transfer\LocalizedContentTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ContentProductAbstractListsRestApi\ContentProductAbstractListsRestApiConfig;
use Spryker\Shared\ContentProduct\ContentProductConfig;
use SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The content-list endpoint of the `abstract-products` resource: a content item of the abstract
 * product list type names abstract product ids, and the endpoint answers with those products.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ContentProductAbstractListsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ContentProductAbstractListsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use ProductShapeAssertionsTrait;
    use FullyRelatedProductIncludesAssertionsTrait;

    protected const string URI_CONTENT_PRODUCT_ABSTRACT_LIST_PRODUCTS = '/content-product-abstract-lists/%s/abstract-products';

    protected const string URI_CONTENT_PRODUCT_ABSTRACT_LIST_PRODUCTS_WITH_QUERY = '/content-product-abstract-lists/%s/abstract-products?%s';

    protected const string UNKNOWN_CONTENT_KEY = 'no-such-content-key';

    protected const string CONTENT_KEY = 'storefront-api-abstract-product-list';

    /**
     * @uses \Generated\Shared\Transfer\ContentProductAbstractListTermTransfer::ID_PRODUCT_ABSTRACTS
     */
    protected const string PARAMETER_KEY_ID_PRODUCT_ABSTRACTS = 'idProductAbstracts';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}/abstract-products')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAContentListNamingAProductWhenGetItsAbstractProductsThenItRespondsWithThatProduct(): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->arrangePublishedProduct();

        $this->arrangePublishedContentProductAbstractList($productConcreteTransfer->getFkProductAbstractOrFail());

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONTENT_PRODUCT_ABSTRACT_LIST_PRODUCTS, static::CONTENT_KEY),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productConcreteTransfer->getAbstractSkuOrFail(), $attributes['sku']);
        $this->assertAbstractProductShapeIsRecorded($response, $productConcreteTransfer);
    }

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}/abstract-products')]
    #[CoversApiIncludes('abstract-product-availabilities', 'abstract-product-image-sets', 'abstract-product-prices', 'category-nodes', 'concrete-products', 'merchants', 'product-labels', 'product-options', 'product-reviews', 'product-tax-sets')]
    public function testGivenAContentListNamingAFullyRelatedProductWhenGetItsAbstractProductsWithEveryIncludeThenEachRelationshipIsIncluded(): void
    {
        // Arrange
        $fullyRelatedProduct = $this->tester->arrangeFullyRelatedProduct();
        $includedIds = $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_ABSTRACT_PRODUCT_INCLUDED_IDS];

        $this->arrangePublishedContentProductAbstractList(
            $fullyRelatedProduct[FullyRelatedProductDataHelper::KEY_PRODUCT_CONCRETE]->getFkProductAbstractOrFail(),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONTENT_PRODUCT_ABSTRACT_LIST_PRODUCTS_WITH_QUERY,
            static::CONTENT_KEY,
            $this->buildEveryIncludeQuery($includedIds),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertEveryRelationshipIsIncluded($response, $includedIds);
    }

    #[CoversApiOperation('GET', '/content-product-abstract-lists/{id}/abstract-products', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownContentKeyWhenGetItsAbstractProductsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_CONTENT_PRODUCT_ABSTRACT_LIST_PRODUCTS, static::UNKNOWN_CONTENT_KEY),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ContentProductAbstractListsRestApiConfig::RESPONSE_CODE_CONTENT_NOT_FOUND,
            ContentProductAbstractListsRestApiConfig::RESPONSE_DETAILS_CONTENT_NOT_FOUND,
        );
    }

    /**
     * The content type and term keys are what routes the stored parameters to the abstract-product
     * list executor; the client hands anything else back as an unsupported term.
     */
    protected function arrangePublishedContentProductAbstractList(int $idProductAbstract): void
    {
        $contentTransfer = $this->tester->haveContent([
            ContentTransfer::KEY => static::CONTENT_KEY,
            ContentTransfer::CONTENT_TYPE_KEY => ContentProductConfig::CONTENT_TYPE_PRODUCT_ABSTRACT_LIST,
            ContentTransfer::CONTENT_TERM_KEY => ContentProductConfig::CONTENT_TERM_PRODUCT_ABSTRACT_LIST,
            ContentTransfer::LOCALIZED_CONTENTS => $this->buildLocalizedContentsForEveryLocale($idProductAbstract),
        ]);

        // The queue-driven listener refuses to run inside a transaction, which every test in this
        // lane is, so the publish leg is driven through the facade it would have called.
        $this->tester->getLocator()->contentStorage()->facade()->publish([$contentTransfer->getIdContentOrFail()]);
    }

    /**
     * The storage row is written per locale, so a content item localized for none of them publishes
     * nothing at all.
     *
     * @return array<array<string, mixed>>
     */
    protected function buildLocalizedContentsForEveryLocale(int $idProductAbstract): array
    {
        $parameters = (string)json_encode([static::PARAMETER_KEY_ID_PRODUCT_ABSTRACTS => [$idProductAbstract]]);

        $localizedContents = [];

        foreach ($this->tester->getLocator()->locale()->facade()->getLocaleCollection() as $localeTransfer) {
            $localizedContents[] = [
                LocalizedContentTransfer::FK_LOCALE => $localeTransfer->getIdLocaleOrFail(),
                LocalizedContentTransfer::PARAMETERS => $parameters,
            ];
        }

        return $localizedContents;
    }
}
