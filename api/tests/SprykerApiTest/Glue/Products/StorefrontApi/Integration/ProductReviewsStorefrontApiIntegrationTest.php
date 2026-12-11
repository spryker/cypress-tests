<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\PaginationSearchResultTransfer;
use Generated\Shared\Transfer\ProductReviewTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use Spryker\Glue\ProductReviewsRestApi\ProductReviewsRestApiConfig;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ProductReviewsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductReviewsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_ABSTRACT_PRODUCT_REVIEWS = '/abstract-products/%s/product-reviews';

    protected const string URI_ABSTRACT_PRODUCT_REVIEW = '/abstract-products/%s/product-reviews/%s';

    protected const string UNKNOWN_ABSTRACT_PRODUCT_SKU = 'no-such-abstract-product';

    protected const string UNKNOWN_PRODUCT_REVIEW_ID = '999999';

    /**
     * The router matches the collection and item templates with an empty `{abstractProductSku}`
     * segment, which is why the double slash is deliberate rather than a typo.
     */
    protected const string URI_ABSTRACT_PRODUCT_REVIEWS_WITHOUT_SKU = '/abstract-products//product-reviews';

    protected const string URI_ABSTRACT_PRODUCT_REVIEW_WITHOUT_SKU = '/abstract-products//product-reviews/%s';

    protected const string RESOURCE_TYPE = 'product-reviews';

    protected const string ATTRIBUTE_ID_PRODUCT_REVIEW = 'idProductReview';

    protected const string ATTRIBUTE_RATING = 'rating';

    protected const string ATTRIBUTE_NICKNAME = 'nickname';

    protected const string ATTRIBUTE_SUMMARY = 'summary';

    protected const string ATTRIBUTE_DESCRIPTION = 'description';

    protected const string ATTRIBUTE_ABSTRACT_PRODUCT_SKU = 'abstractProductSku';

    protected const int EXISTING_PRODUCT_REVIEW_ID = 42;

    protected const int VALID_RATING = 4;

    protected const int RATING_BELOW_MINIMUM = 0;

    protected const string NON_NUMERIC_RATING = 'excellent';

    protected const int RATING_ABOVE_MAXIMUM = 6;

    protected const int MAXIMUM_TEXT_LENGTH = 255;

    protected const string REVIEW_NICKNAME = 'Spencer';

    protected const string REVIEW_SUMMARY = 'Great camera';

    protected const string REVIEW_DESCRIPTION = 'Image quality is excellent and the battery lasts.';

    protected const int SINGLE_RESULT_COUNT = 1;

    protected const int FIRST_PAGE = 1;

    protected const int PAGED_RESULT_COUNT = 4;

    protected const int PAGED_ITEMS_PER_PAGE = 1;

    protected const int PAGED_CURRENT_PAGE = 2;

    protected const int NO_RESULT_COUNT = 0;

    protected const int NO_PAGE = 0;

    protected const int DEFAULT_ITEMS_PER_PAGE = 10;

    protected const string JSON_API_KEY_LINK_FIRST = 'first';

    protected const string JSON_API_KEY_LINK_LAST = 'last';

    protected const string JSON_API_KEY_LINK_PREVIOUS = 'prev';

    protected const string JSON_API_KEY_LINK_NEXT = 'next';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAbstractProductWithAReviewWhenGetProductReviewsThenItRespondsWithThatReview(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->stubSearchWithSingleReview();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SINGLE_RESULT_COUNT, $collection);

        $attributes = $collection[0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame((string)static::EXISTING_PRODUCT_REVIEW_ID, $attributes[static::ATTRIBUTE_ID_PRODUCT_REVIEW]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU => $abstractProductSku,
            static::ATTRIBUTE_RATING => static::VALID_RATING,
            static::ATTRIBUTE_NICKNAME => static::REVIEW_NICKNAME,
            static::ATTRIBUTE_SUMMARY => static::REVIEW_SUMMARY,
            static::ATTRIBUTE_DESCRIPTION => static::REVIEW_DESCRIPTION,
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::SINGLE_RESULT_COUNT,
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE => static::FIRST_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE => static::FIRST_PAGE,
            // The processor answers the page size the request resolved to, not the stub's.
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE => static::DEFAULT_ITEMS_PER_PAGE,
        ]);
    }

    /**
     * The pagination links are not written by the provider: `PaginationLinksTransform` derives them
     * from the `pagination` object the processor puts on the first element, so the offsets it
     * computes are the contract, not just the presence of the four keys.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews')]
    public function testGivenAPagedRequestWhenGetProductReviewsThenItRespondsWithEveryPaginationLink(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->stubSearchWithSingleReview(
            static::PAGED_RESULT_COUNT,
            static::PAGED_CURRENT_PAGE,
            static::PAGED_RESULT_COUNT,
            static::PAGED_ITEMS_PER_PAGE,
        );

        $uri = sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku)
            . sprintf('?page[offset]=%d&page[limit]=%d', static::PAGED_ITEMS_PER_PAGE, static::PAGED_ITEMS_PER_PAGE);

        // Act
        $response = $this->tester->handleApiRequest('GET', $uri);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $links = $this->decodeJsonApi($response)[static::JSON_API_KEY_LINKS];

        $this->assertStringEndsWith(
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $links[static::JSON_API_KEY_SELF],
        );
        $this->assertSame($this->buildPageLink($abstractProductSku, 0), $links[static::JSON_API_KEY_LINK_FIRST]);
        $this->assertSame($this->buildPageLink($abstractProductSku, 0), $links[static::JSON_API_KEY_LINK_PREVIOUS]);
        $this->assertSame($this->buildPageLink($abstractProductSku, 2), $links[static::JSON_API_KEY_LINK_NEXT]);
        $this->assertSame($this->buildPageLink($abstractProductSku, 3), $links[static::JSON_API_KEY_LINK_LAST]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews')]
    public function testGivenAProductWithoutReviewsWhenGetProductReviewsThenItRespondsWithAnEmptyCollection(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->stubSearchWithoutReviews();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);

        $this->assertSame([], $document[static::JSON_API_KEY_DATA]);
        $this->assertJsonApiDocumentSelfLink(
            $response,
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
        );
        // No first element means no pagination metadata, so the transform emits no page links.
        $this->assertSame([static::JSON_API_KEY_SELF], array_keys($document[static::JSON_API_KEY_LINKS]));
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptySkuSegmentWhenGetProductReviewsThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_ABSTRACT_PRODUCT_REVIEWS_WITHOUT_SKU);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductReviewsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews/{idProductReview}', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptySkuSegmentWhenGetProductReviewThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEW_WITHOUT_SKU, static::EXISTING_PRODUCT_REVIEW_ID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductReviewsRestApiConfig::RESPONSE_CODE_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_ABSTRACT_PRODUCT_SKU_IS_NOT_SPECIFIED,
        );
    }

    /**
     * The parent is resolved before the review is, so an unknown abstract product answers the
     * abstract-product code rather than the product-review code the unknown-id test asserts.
     */
    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews/{idProductReview}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownAbstractProductSkuWhenGetProductReviewThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(
                static::URI_ABSTRACT_PRODUCT_REVIEW,
                static::UNKNOWN_ABSTRACT_PRODUCT_SKU,
                static::EXISTING_PRODUCT_REVIEW_ID,
            ),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductReviewsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownAbstractProductSkuWhenGetProductReviewsThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductReviewsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews/{idProductReview}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnExistingReviewWhenGetProductReviewThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->stubSearchWithSingleReview();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEW, $abstractProductSku, static::EXISTING_PRODUCT_REVIEW_ID),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame((string)static::EXISTING_PRODUCT_REVIEW_ID, $attributes[static::ATTRIBUTE_ID_PRODUCT_REVIEW]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU => $abstractProductSku,
            static::ATTRIBUTE_RATING => static::VALID_RATING,
            static::ATTRIBUTE_NICKNAME => static::REVIEW_NICKNAME,
            static::ATTRIBUTE_SUMMARY => static::REVIEW_SUMMARY,
            static::ATTRIBUTE_DESCRIPTION => static::REVIEW_DESCRIPTION,
        ]);
    }

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-reviews/{idProductReview}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownReviewIdWhenGetProductReviewThenItRespondsNotFound(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->stubSearchWithSingleReview();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEW, $abstractProductSku, static::UNKNOWN_PRODUCT_REVIEW_ID),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductReviewsRestApiConfig::RESPONSE_CODE_CANT_FIND_PRODUCT_REVIEW,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_PRODUCT_REVIEW,
        );
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAnAuthenticatedCustomerWhenPostProductReviewThenItIsAcceptedForModeration(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $this->buildValidReviewAttributes()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_ACCEPTED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertNotNull($attributes[static::ATTRIBUTE_ID_PRODUCT_REVIEW]);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_ABSTRACT_PRODUCT_SKU => $abstractProductSku,
            static::ATTRIBUTE_RATING => static::VALID_RATING,
            static::ATTRIBUTE_NICKNAME => static::REVIEW_NICKNAME,
            static::ATTRIBUTE_SUMMARY => static::REVIEW_SUMMARY,
            static::ATTRIBUTE_DESCRIPTION => static::REVIEW_DESCRIPTION,
        ]);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenPostProductReviewThenItRespondsForbidden(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $this->buildValidReviewAttributes()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenPostProductReviewThenItRespondsUnauthorized(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $this->buildValidReviewAttributes()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownAbstractProductSkuWhenPostProductReviewThenItRespondsNotFound(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, static::UNKNOWN_ABSTRACT_PRODUCT_SKU),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $this->buildValidReviewAttributes()),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductReviewsRestApiConfig::RESPONSE_CODE_CANT_FIND_ABSTRACT_PRODUCT,
            ProductReviewsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_ABSTRACT_PRODUCT,
        );
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-reviews', 'rating', 'NotBlank')]
    #[CoversApiValidation('product-reviews', 'nickname', 'NotBlank')]
    #[CoversApiValidation('product-reviews', 'summary', 'NotBlank')]
    public function testGivenEveryRequiredAttributeBlankWhenPostProductReviewThenItRespondsUnprocessable(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_RATING => null,
                static::ATTRIBUTE_NICKNAME => '',
                static::ATTRIBUTE_SUMMARY => '',
            ]),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_RATING);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_NICKNAME);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_SUMMARY);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-reviews', 'nickname', Rule::LENGTH_MAX)]
    #[CoversApiValidation('product-reviews', 'summary', Rule::LENGTH_MAX)]
    public function testGivenNicknameAndSummaryOverTheirMaximumLengthWhenPostProductReviewThenItRespondsUnprocessable(): void
    {
        // Arrange
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());
        $overlongText = str_repeat('a', static::MAXIMUM_TEXT_LENGTH + 1);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_RATING => static::VALID_RATING,
                static::ATTRIBUTE_NICKNAME => $overlongText,
                static::ATTRIBUTE_SUMMARY => $overlongText,
            ]),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_NICKNAME);
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_SUMMARY);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-reviews', 'rating', 'Type')]
    public function testGivenANonNumericRatingWhenPostProductReviewThenItRespondsUnprocessable(): void
    {
        // Act
        $response = $this->postReviewWithRating(static::NON_NUMERIC_RATING);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_RATING);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-reviews', 'rating', 'GreaterThanOrEqual')]
    public function testGivenARatingBelowTheMinimumWhenPostProductReviewThenItRespondsUnprocessable(): void
    {
        // Act
        $response = $this->postReviewWithRating(static::RATING_BELOW_MINIMUM);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_RATING);
    }

    #[CoversApiOperation('POST', '/abstract-products/{abstractProductSku}/product-reviews', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('product-reviews', 'rating', 'LessThanOrEqual')]
    public function testGivenARatingAboveTheMaximumWhenPostProductReviewThenItRespondsUnprocessable(): void
    {
        // Act
        $response = $this->postReviewWithRating(static::RATING_ABOVE_MAXIMUM);

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_RATING);
    }

    /**
     * The denormalizer leaves the raw value in place for the validator rather than coercing it, so
     * a non-numeric string reaches the `Type` constraint instead of failing denormalization.
     */
    protected function postReviewWithRating(int|string $rating): Response
    {
        $abstractProductSku = $this->tester->arrangePublishedProduct()->getAbstractSkuOrFail();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        return $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                [static::ATTRIBUTE_RATING => $rating] + $this->buildValidReviewAttributes(),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildValidReviewAttributes(): array
    {
        return [
            static::ATTRIBUTE_RATING => static::VALID_RATING,
            static::ATTRIBUTE_NICKNAME => static::REVIEW_NICKNAME,
            static::ATTRIBUTE_SUMMARY => static::REVIEW_SUMMARY,
            static::ATTRIBUTE_DESCRIPTION => static::REVIEW_DESCRIPTION,
        ];
    }

    /**
     * The read path goes through the search client, which the host lane has no backend for. The
     * stub answers with the post-formatting array the two result formatters would have produced;
     * everything above them — query expanders, the mappers, the JSON:API envelope — runs for real.
     */
    protected function stubSearchWithSingleReview(
        int $numberFound = self::SINGLE_RESULT_COUNT,
        int $currentPage = self::FIRST_PAGE,
        int $maximumPage = self::FIRST_PAGE,
        int $itemsPerPage = self::SINGLE_RESULT_COUNT,
    ): void {
        $this->tester->stubSearchResult([
            'productReviews' => [
                (new ProductReviewTransfer())
                    ->setIdProductReview(static::EXISTING_PRODUCT_REVIEW_ID)
                    ->setRating(static::VALID_RATING)
                    ->setNickname(static::REVIEW_NICKNAME)
                    ->setSummary(static::REVIEW_SUMMARY)
                    ->setDescription(static::REVIEW_DESCRIPTION),
            ],
            'pagination' => (new PaginationSearchResultTransfer())
                ->setNumFound($numberFound)
                ->setCurrentPage($currentPage)
                ->setMaxPage($maximumPage)
                ->setCurrentItemsPerPage($itemsPerPage),
        ]);
    }

    protected function stubSearchWithoutReviews(): void
    {
        $this->tester->stubSearchResult([
            'productReviews' => [],
            'pagination' => (new PaginationSearchResultTransfer())
                ->setNumFound(static::NO_RESULT_COUNT)
                ->setCurrentPage(static::FIRST_PAGE)
                ->setMaxPage(static::NO_PAGE)
                ->setCurrentItemsPerPage(static::DEFAULT_ITEMS_PER_PAGE),
        ]);
    }

    protected function buildPageLink(string $abstractProductSku, int $offset): string
    {
        return static::DEFAULT_BASE_URL
            . sprintf(static::URI_ABSTRACT_PRODUCT_REVIEWS, $abstractProductSku)
            . sprintf('?page[limit]=%d&page[offset]=%d', static::PAGED_ITEMS_PER_PAGE, $offset);
    }
}
