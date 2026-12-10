<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\CatalogSearch\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\CatalogSearch\CatalogSearchApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives the catalog-search-suggestions resource end to end over the docker-free host lane, with the
 * search adapter answering a canned suggestion result. The document keys are snake_case on purpose —
 * the mapper camel-cases them, and a suggestion missing one of the keys the mapper requires is
 * dropped rather than reported.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group CatalogSearch
 * @group StorefrontApi
 * @group Integration
 * @group CatalogSearchSuggestionsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CatalogSearchSuggestionsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string SUGGESTED_PRODUCT_SKU = '213';

    protected const string SUGGESTED_PRODUCT_NAME = 'Lenovo Bundle';

    protected const string SUGGESTED_PRODUCT_URL = '/en/lenovo-bundle-213';

    protected const int SUGGESTED_PRODUCT_PRICE = 35000;

    /**
     * @var array<string>
     */
    protected const COMPLETIONS = ['lenovo', 'lenovo bundle'];

    protected const string SUGGESTED_CATEGORY_NAME = 'Lenovo Notebooks';

    protected const string SUGGESTED_CATEGORY_URL = '/en/lenovo-notebooks';

    protected const int SUGGESTED_CATEGORY_ID = 7;

    protected const string SUGGESTED_CMS_PAGE_NAME = 'Lenovo Brand Page';

    protected const string SUGGESTED_CMS_PAGE_URL = '/en/lenovo';

    protected const string URI_SUGGESTIONS = '/catalog-search-suggestions?q=lenovo';

    protected const string URI_SUGGESTIONS_WITH_EMPTY_QUERY = '/catalog-search-suggestions?q=';

    protected CatalogSearchApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/catalog-search-suggestions')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenSuggestionsAreIndexedWhenSuggestionsAreRequestedAnonymouslyThenCompletionsAndProductsAreReturned(): void
    {
        // Arrange
        $this->tester->stubSearchResult([
            'completion' => static::COMPLETIONS,
            'suggestionByType' => [
                'product_abstract' => [
                    [
                        'abstract_sku' => static::SUGGESTED_PRODUCT_SKU,
                        'abstract_name' => static::SUGGESTED_PRODUCT_NAME,
                        'url' => static::SUGGESTED_PRODUCT_URL,
                        'price' => static::SUGGESTED_PRODUCT_PRICE,
                        'images' => [],
                    ],
                ],
                'category' => [
                    [
                        'name' => static::SUGGESTED_CATEGORY_NAME,
                        'url' => static::SUGGESTED_CATEGORY_URL,
                        'id_category' => static::SUGGESTED_CATEGORY_ID,
                    ],
                ],
                'cms_page' => [
                    [
                        'name' => static::SUGGESTED_CMS_PAGE_NAME,
                        'url' => static::SUGGESTED_CMS_PAGE_URL,
                    ],
                ],
            ],
        ]);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SUGGESTIONS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(static::COMPLETIONS, $attributes['completion']);
        $this->assertSame(static::SUGGESTED_PRODUCT_SKU, $attributes['abstractProducts'][0]['abstractSku']);
        $this->assertResponseAttributes($response, [
            'completion' => static::COMPLETIONS,
            'categories' => [['name' => static::SUGGESTED_CATEGORY_NAME, 'url' => static::SUGGESTED_CATEGORY_URL]],
            'cmsPages' => [['name' => static::SUGGESTED_CMS_PAGE_NAME, 'url' => static::SUGGESTED_CMS_PAGE_URL]],
            'categoryCollection' => [[
                'name' => static::SUGGESTED_CATEGORY_NAME,
                'url' => static::SUGGESTED_CATEGORY_URL,
                'id_category' => static::SUGGESTED_CATEGORY_ID,
            ]],
            'cmsPageCollection' => [['name' => static::SUGGESTED_CMS_PAGE_NAME, 'url' => static::SUGGESTED_CMS_PAGE_URL]],
        ]);
        $this->assertResponseAttributesPresent($response, ['abstractProducts']);
    }

    /**
     * An empty query short-circuits in the provider, so search is never reached and no stub is needed.
     */
    #[CoversApiOperation('GET', '/catalog-search-suggestions')]
    public function testGivenAnEmptyQueryWhenSuggestionsAreRequestedThenAnEmptyResultIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SUGGESTIONS_WITH_EMPTY_QUERY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame([], $attributes['completion']);
    }
}
