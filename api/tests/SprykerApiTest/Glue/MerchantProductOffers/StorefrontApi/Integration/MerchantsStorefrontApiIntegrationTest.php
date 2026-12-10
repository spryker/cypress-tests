<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\MerchantProductOffers\StorefrontApi\Integration;

use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\MerchantSearchCollectionTransfer;
use Generated\Shared\Transfer\MerchantSearchTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\MerchantsRestApi\MerchantsRestApiConfig;
use SprykerApiTest\Glue\MerchantProductOffers\MerchantProductOffersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The item operation reads out of `spy_merchant_storage`; only the collection goes through
 * Elasticsearch, and there the search adapter answers with a canned formatted result while the
 * storage lookup that turns the matched ids into merchants, the mapper and the serializer all run
 * for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group MerchantProductOffers
 * @group StorefrontApi
 * @group Integration
 * @group MerchantsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MerchantsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_MERCHANTS = '/merchants';

    protected const string URI_MERCHANT = '/merchants/%s';

    protected const string URI_MERCHANTS_WITH_INCLUDES = '/merchants?include=%s';

    protected const string URI_MERCHANT_WITH_INCLUDES = '/merchants/%s?include=%s';

    protected const string RELATIONSHIP_MERCHANT_ADDRESSES = 'merchant-addresses';

    protected const string RELATIONSHIP_MERCHANT_OPENING_HOURS = 'merchant-opening-hours';

    /**
     * @var array<string>
     */
    protected const array MERCHANT_RELATIONSHIP_NAMES = [
        self::RELATIONSHIP_MERCHANT_ADDRESSES,
        self::RELATIONSHIP_MERCHANT_OPENING_HOURS,
    ];

    protected const string UNKNOWN_MERCHANT_REFERENCE = 'no-such-merchant';

    protected const int SEARCH_RESULT_COUNT = 1;

    protected MerchantProductOffersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/merchants/{merchantReference}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedMerchantWhenGetMerchantThenItRespondsWithItsReferenceAndName(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchantWithAddress();
        $categoryTransfer = $this->tester->arrangeMerchantCategory($merchantTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_MERCHANT, $merchantTransfer->getMerchantReferenceOrFail()));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($merchantTransfer->getMerchantReferenceOrFail(), $attributes['merchantReference']);
        $this->assertSame($merchantTransfer->getNameOrFail(), $attributes['merchantName']);
        $this->assertResponseAttributes($response, [
            'merchantName' => $merchantTransfer->getNameOrFail(),
            'categories' => $this->buildExpectedCategories($categoryTransfer),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'description',
            'bannerUrl',
            'logoUrl',
            'deliveryTime',
            'faxNumber',
            'publicEmail',
            'publicPhone',
            'contactPersonTitle',
            'contactPersonFirstName',
            'contactPersonLastName',
            'contactPersonRole',
            'contactPersonPhone',
            'legalInformation.terms',
            'legalInformation.imprint',
            'legalInformation.dataPrivacy',
            'legalInformation.cancellationPolicy',
        ]);
    }

    #[CoversApiOperation('GET', '/merchants/{merchantReference}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownMerchantWhenGetMerchantThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_MERCHANT, static::UNKNOWN_MERCHANT_REFERENCE));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            MerchantsRestApiConfig::RESPONSE_CODE_MERCHANT_NOT_FOUND,
            MerchantsRestApiConfig::RESPONSE_DETAIL_MERCHANT_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/merchants')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenTheSearchMatchesAMerchantWhenGetMerchantsThenItRespondsWithThatMerchant(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchantWithAddress();
        $categoryTransfer = $this->tester->arrangeMerchantCategory($merchantTransfer);
        $this->stubSearchResultMatching($merchantTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_MERCHANTS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::SEARCH_RESULT_COUNT, $data);
        $this->assertSame($merchantTransfer->getMerchantReferenceOrFail(), $data[0][static::JSON_API_KEY_ID]);
        $this->assertSame(static::SEARCH_RESULT_COUNT, $data[0][static::JSON_API_KEY_ATTRIBUTES]['pagination']['numFound']);
        $this->assertResponseAttributes($response, [
            'merchantName' => $merchantTransfer->getNameOrFail(),
            'categories' => $this->buildExpectedCategories($categoryTransfer),
            static::ATTRIBUTE_PAGINATION_NUM_FOUND => static::SEARCH_RESULT_COUNT,
        ]);
        $this->assertResponseAttributesPresent($response, [
            static::ATTRIBUTE_PAGINATION_CURRENT_PAGE,
            static::ATTRIBUTE_PAGINATION_MAX_PAGE,
            static::ATTRIBUTE_PAGINATION_CURRENT_ITEMS_PER_PAGE,
        ]);
        $this->assertResponseAttributesPresent($response, [
            'description',
            'bannerUrl',
            'logoUrl',
            'deliveryTime',
            'faxNumber',
            'publicEmail',
            'publicPhone',
            'contactPersonTitle',
            'contactPersonFirstName',
            'contactPersonLastName',
            'contactPersonRole',
            'contactPersonPhone',
            'legalInformation.terms',
            'legalInformation.imprint',
            'legalInformation.dataPrivacy',
            'legalInformation.cancellationPolicy',
        ]);
    }

    #[CoversApiOperation('GET', '/merchants/{merchantReference}')]
    #[CoversApiIncludes(self::RELATIONSHIP_MERCHANT_ADDRESSES, self::RELATIONSHIP_MERCHANT_OPENING_HOURS)]
    public function testGivenAMerchantWithAnAddressAndOpeningHoursWhenGetMerchantWithIncludesThenBothAreIncluded(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchantWithAddress();
        $this->tester->arrangePublishedMerchantOpeningHours($merchantTransfer);
        $merchantReference = $merchantTransfer->getMerchantReferenceOrFail();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_MERCHANT_WITH_INCLUDES,
            $merchantReference,
            implode(',', static::MERCHANT_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        foreach (static::MERCHANT_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertIncludedRelationship($response, $relationshipName, [$merchantReference]);
        }
    }

    #[CoversApiOperation('GET', '/merchants')]
    #[CoversApiIncludes(self::RELATIONSHIP_MERCHANT_ADDRESSES, self::RELATIONSHIP_MERCHANT_OPENING_HOURS)]
    public function testGivenTheSearchMatchesAMerchantWithAnAddressAndOpeningHoursWhenGetMerchantsWithIncludesThenBothAreIncluded(): void
    {
        // Arrange
        $merchantTransfer = $this->tester->arrangePublishedMerchantWithAddress();
        $this->tester->arrangePublishedMerchantOpeningHours($merchantTransfer);
        $this->stubSearchResultMatching($merchantTransfer);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_MERCHANTS_WITH_INCLUDES,
            implode(',', static::MERCHANT_RELATIONSHIP_NAMES),
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        foreach (static::MERCHANT_RELATIONSHIP_NAMES as $relationshipName) {
            $this->assertIncludedRelationship($response, $relationshipName, [$merchantTransfer->getMerchantReferenceOrFail()]);
        }
    }

    protected function stubSearchResultMatching(MerchantTransfer $merchantTransfer): void
    {
        $this->tester->stubSearchResult([
            'MerchantSearchCollection' => (new MerchantSearchCollectionTransfer())
                ->setNbResults(static::SEARCH_RESULT_COUNT)
                ->addMerchant(
                    (new MerchantSearchTransfer())
                        ->setIdMerchant($merchantTransfer->getIdMerchantOrFail())
                        ->setMerchantReference($merchantTransfer->getMerchantReferenceOrFail())
                        ->setName($merchantTransfer->getNameOrFail()),
                ),
        ]);
    }

    /**
     * @return list<array{categoryKey: string, name: string}>
     */
    protected function buildExpectedCategories(CategoryTransfer $categoryTransfer): array
    {
        return [[
            'categoryKey' => $categoryTransfer->getCategoryKeyOrFail(),
            'name' => $categoryTransfer->getLocalizedAttributes()->offsetGet(0)->getNameOrFail(),
        ]];
    }
}
