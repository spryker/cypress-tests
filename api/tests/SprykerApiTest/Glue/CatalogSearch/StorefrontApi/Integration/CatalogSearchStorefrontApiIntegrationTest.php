<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\CatalogSearch\StorefrontApi\Integration;

use ArrayObject;
use Generated\Shared\Transfer\CategoryNodeSearchResultTransfer;
use Generated\Shared\Transfer\FacetConfigTransfer;
use Generated\Shared\Transfer\FacetSearchResultTransfer;
use Generated\Shared\Transfer\FacetSearchResultValueTransfer;
use Generated\Shared\Transfer\PaginationConfigTransfer;
use Generated\Shared\Transfer\PaginationSearchResultTransfer;
use Generated\Shared\Transfer\RangeSearchResultTransfer;
use Generated\Shared\Transfer\SortSearchResultTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\CatalogSearch\CatalogSearchApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives the catalog-search resource end to end over the docker-free host lane. The search backend
 * is the one collaborator with no host-lane equivalent, so the adapter answers with a canned
 * formatted result; the Catalog client, its query plugins and expanders, the resource mapper and
 * the serializer all run for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group CatalogSearch
 * @group StorefrontApi
 * @group Integration
 * @group CatalogSearchStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CatalogSearchStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESPONSE_DETAIL_PAGE_LIMIT_NOT_INTEGER = 'Value of page.limit must be of type integer.';

    protected const string PRODUCT_ABSTRACT_SKU = '201';

    protected const string PRODUCT_ABSTRACT_NAME = 'Sony NEX-VG20EH';

    protected const string PRODUCT_ABSTRACT_URL = '/en/sony-nex-vg20eh-201';

    protected const int PRODUCT_PRICE = 20254;

    protected const string PRODUCT_IMAGE_URL_SMALL = 'https://images.example.com/small/sony-nex-vg20eh.jpg';

    protected const string PRODUCT_IMAGE_URL_LARGE = 'https://images.example.com/large/sony-nex-vg20eh.jpg';

    protected const string PRICE_TYPE_DEFAULT = 'DEFAULT';

    protected const int PRICE_TYPE_COUNT = 1;

    /**
     * What the mapper answers per product; the search document's other fields (`url`, `type`) stay out.
     *
     * @var array<string>
     */
    protected const array ABSTRACT_PRODUCT_FIELDS = ['abstractSku', 'abstractName', 'price', 'images', 'prices'];

    protected const int RESULT_COUNT = 1;

    protected const int FIRST_PAGE = 1;

    protected const int ITEMS_PER_PAGE = 12;

    protected const string SPELLING_SUGGESTION = 'cameras';

    protected const string PAGE_PARAMETER_NAME = 'page';

    protected const string ITEMS_PER_PAGE_PARAMETER_NAME = 'ipp';

    protected const string SORT_PARAM = 'name_asc';

    protected const string SORT_ORDER = 'asc';

    protected const string URI_CATALOG_SEARCH = '/catalog-search?q=camera';

    protected const string VALUE_FACET_NAME = 'brand';

    protected const string VALUE_FACET_FIELD_NAME = 'string-facet';

    protected const string VALUE_FACET_TYPE = 'enumeration';

    protected const string VALUE_FACET_VALUE = 'Sony';

    protected const string RANGE_FACET_NAME = 'rating';

    protected const string RANGE_FACET_FIELD_NAME = 'integer-facet';

    protected const string RANGE_FACET_TYPE = 'range';

    protected const int CATEGORY_NODE_ID = 5;

    protected const string CATEGORY_NODE_NAME = 'Cameras & Camcorders';

    protected const string URI_CATALOG_SEARCH_WITH_NON_INTEGER_PAGE_LIMIT = '/catalog-search?q=camera&page[limit]=not-a-number';

    protected CatalogSearchApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/catalog-search')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAProductIsIndexedWhenTheCatalogIsSearchedAnonymouslyThenTheMatchingProductIsReturned(): void
    {
        // Arrange
        $this->tester->stubSearchResult([
            'products' => [
                [
                    'abstract_sku' => static::PRODUCT_ABSTRACT_SKU,
                    'abstract_name' => static::PRODUCT_ABSTRACT_NAME,
                    'url' => static::PRODUCT_ABSTRACT_URL,
                    'price' => static::PRODUCT_PRICE,
                    'type' => 'product_abstract',
                    'prices' => [static::PRICE_TYPE_DEFAULT => static::PRODUCT_PRICE],
                    'images' => [
                        [
                            'external_url_small' => static::PRODUCT_IMAGE_URL_SMALL,
                            'external_url_large' => static::PRODUCT_IMAGE_URL_LARGE,
                            'id_product_image' => 1,
                        ],
                    ],
                ],
            ],
            'pagination' => (new PaginationSearchResultTransfer())
                ->setNumFound(static::RESULT_COUNT)
                ->setCurrentPage(static::FIRST_PAGE)
                ->setMaxPage(static::FIRST_PAGE)
                ->setCurrentItemsPerPage(static::ITEMS_PER_PAGE)
                ->setConfig(
                    (new PaginationConfigTransfer())
                        ->setParameterName(static::PAGE_PARAMETER_NAME)
                        ->setItemsPerPageParameterName(static::ITEMS_PER_PAGE_PARAMETER_NAME)
                        ->setDefaultItemsPerPage(static::ITEMS_PER_PAGE)
                        ->setValidItemsPerPageOptions([static::ITEMS_PER_PAGE]),
                ),
            'sort' => (new SortSearchResultTransfer())
                ->setCurrentSortParam(static::SORT_PARAM)
                ->setCurrentSortOrder(static::SORT_ORDER)
                ->addSortParamNames(static::SORT_PARAM),
            'spellingSuggestion' => static::SPELLING_SUGGESTION,
            'facets' => [
                static::VALUE_FACET_NAME => $this->buildValueFacet(),
                static::RANGE_FACET_NAME => $this->buildRangeFacet(),
            ],
            'categoryTreeFilter' => new ArrayObject([
                (new CategoryNodeSearchResultTransfer())
                    ->setNodeId(static::CATEGORY_NODE_ID)
                    ->setName(static::CATEGORY_NODE_NAME)
                    ->setDocCount(static::RESULT_COUNT),
            ]),
        ]);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CATALOG_SEARCH);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $abstractProduct = $attributes['abstractProducts'][0];

        $this->assertEqualsCanonicalizing(static::ABSTRACT_PRODUCT_FIELDS, array_keys($abstractProduct));
        $this->assertSame(static::PRODUCT_ABSTRACT_SKU, $abstractProduct['abstractSku']);
        $this->assertSame(static::PRODUCT_ABSTRACT_NAME, $abstractProduct['abstractName']);
        $this->assertSame(static::PRODUCT_PRICE, $abstractProduct['price']);
        $this->assertSame(
            [['externalUrlSmall' => static::PRODUCT_IMAGE_URL_SMALL, 'externalUrlLarge' => static::PRODUCT_IMAGE_URL_LARGE]],
            $abstractProduct['images'],
        );
        $this->assertCount(static::PRICE_TYPE_COUNT, $abstractProduct['prices']);
        $this->assertSame(static::PRICE_TYPE_DEFAULT, $abstractProduct['prices'][0]['priceTypeName']);
        $this->assertSame(static::PRODUCT_PRICE, $abstractProduct['prices'][0]['grossAmount']);
        $this->assertNotEmpty($abstractProduct['prices'][0]['currency']['code']);
        $this->assertSame(static::RESULT_COUNT, $attributes['pagination']['numFound']);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::RESULT_COUNT,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE => static::FIRST_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE => static::FIRST_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE => static::ITEMS_PER_PAGE,
            'spellingSuggestion' => static::SPELLING_SUGGESTION,
            'pagination.config.parameterName' => static::PAGE_PARAMETER_NAME,
            'pagination.config.itemsPerPageParameterName' => static::ITEMS_PER_PAGE_PARAMETER_NAME,
            'sort.currentSortParam' => static::SORT_PARAM,
            'sort.currentSortOrder' => static::SORT_ORDER,
            'sort.sortParamNames' => [static::SORT_PARAM],
            'valueFacets[0].name' => static::VALUE_FACET_NAME,
            'valueFacets[0].values' => [['value' => static::VALUE_FACET_VALUE, 'docCount' => static::RESULT_COUNT]],
            'valueFacets[0].config.parameterName' => static::VALUE_FACET_NAME,
            'valueFacets[0].config.fieldName' => static::VALUE_FACET_FIELD_NAME,
            'valueFacets[0].config.type' => static::VALUE_FACET_TYPE,
            'rangeFacets[0].name' => static::RANGE_FACET_NAME,
            'rangeFacets[0].config.parameterName' => static::RANGE_FACET_NAME,
            'rangeFacets[0].config.fieldName' => static::RANGE_FACET_FIELD_NAME,
            'rangeFacets[0].config.type' => static::RANGE_FACET_TYPE,
            'categoryTreeFilter[0].nodeId' => static::CATEGORY_NODE_ID,
            'categoryTreeFilter[0].name' => static::CATEGORY_NODE_NAME,
            'categoryTreeFilter[0].docCount' => static::RESULT_COUNT,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'abstractProducts',
            'categoryTreeFilter',
            'rangeFacets',
            'rangeFacets[0].min',
            'rangeFacets[0].max',
            'valueFacets',
            'pagination.config',
            'sort.sortParamLocalizedNames',
        ]);
    }

    /**
     * `page.limit` is one of the parameters the resource config declares as integer-only; validation
     * runs before the search does, so this scenario needs no stubbed result.
     */
    #[CoversApiOperation('GET', '/catalog-search', Response::HTTP_BAD_REQUEST)]
    public function testGivenANonIntegerPageLimitParameterWhenTheCatalogIsSearchedThenBadRequestIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CATALOG_SEARCH_WITH_NON_INTEGER_PAGE_LIMIT);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            null,
            static::RESPONSE_DETAIL_PAGE_LIMIT_NOT_INTEGER,
        );
    }

    protected function buildValueFacet(): FacetSearchResultTransfer
    {
        return (new FacetSearchResultTransfer())
            ->setName(static::VALUE_FACET_NAME)
            ->addValue((new FacetSearchResultValueTransfer())->setValue(static::VALUE_FACET_VALUE)->setDocCount(static::RESULT_COUNT))
            ->setConfig($this->buildFacetConfig(static::VALUE_FACET_NAME, static::VALUE_FACET_FIELD_NAME, static::VALUE_FACET_TYPE));
    }

    protected function buildRangeFacet(): RangeSearchResultTransfer
    {
        return (new RangeSearchResultTransfer())
            ->setName(static::RANGE_FACET_NAME)
            ->setMin(static::RESULT_COUNT)
            ->setMax(static::RESULT_COUNT)
            ->setConfig($this->buildFacetConfig(static::RANGE_FACET_NAME, static::RANGE_FACET_FIELD_NAME, static::RANGE_FACET_TYPE));
    }

    protected function buildFacetConfig(string $name, string $fieldName, string $type): FacetConfigTransfer
    {
        return (new FacetConfigTransfer())
            ->setName($name)
            ->setParameterName($name)
            ->setFieldName($fieldName)
            ->setType($type);
    }
}
