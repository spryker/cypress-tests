<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use ArrayObject;
use Generated\Shared\Transfer\LocaleTransfer;
use Generated\Shared\Transfer\LocalizedProductManagementAttributeKeyTransfer;
use Generated\Shared\Transfer\ProductManagementAttributeTransfer;
use Generated\Shared\Transfer\ProductManagementAttributeValueTransfer;
use Generated\Shared\Transfer\ProductManagementAttributeValueTranslationTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductAttributesRestApi\ProductAttributesRestApiConfig;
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
 * @group ProductManagementAttributesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductManagementAttributesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_MANAGEMENT_ATTRIBUTES = '/product-management-attributes';

    protected const string URI_PRODUCT_MANAGEMENT_ATTRIBUTE = '/product-management-attributes/%s';

    protected const string UNKNOWN_ATTRIBUTE_KEY = 'no-such-attribute-key';

    protected const string ATTRIBUTE_KEY = 'attributeKey';

    protected const string ATTRIBUTE_ATTRIBUTE_KEY_ALIAS = 'key';

    protected const string ATTRIBUTE_INPUT_TYPE = 'inputType';

    protected const string ATTRIBUTE_IS_SUPER = 'isSuper';

    protected const string ATTRIBUTE_ALLOW_INPUT = 'allowInput';

    protected const string ATTRIBUTE_LOCALIZED_KEYS = 'localizedKeys';

    protected const string ATTRIBUTE_VALUES = 'values';

    protected const string LOCALIZED_KEY_LOCALE_NAME = 'localeName';

    protected const string LOCALIZED_KEY_TRANSLATION = 'translation';

    protected const string VALUE_VALUE = 'value';

    protected const string VALUE_LOCALIZED_VALUES = 'localizedValues';

    protected const string INPUT_TYPE_TEXT = 'text';

    protected const string TRANSLATED_ATTRIBUTE_KEY = 'storefront_api_colour';

    protected const string PREDEFINED_VALUE = 'red';

    protected const string KEY_TRANSLATION_PREFIX = 'Colour in ';

    protected const string VALUE_TRANSLATION_PREFIX = 'Red in ';

    protected const int SINGLE_PREDEFINED_VALUE_COUNT = 1;

    /**
     * The owning exception factory keeps its detail message private, so the literal is copied here.
     *
     * @uses \Spryker\Glue\ProductAttributesRestApi\Api\Storefront\Exception\ProductAttributesExceptionFactory::ERROR_MESSAGE_ATTRIBUTE_NOT_FOUND
     */
    protected const string RESPONSE_DETAIL_ATTRIBUTE_NOT_FOUND = 'Attribute not found.';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-management-attributes/{attributeKey}')]
    public function testGivenAProductManagementAttributeWhenGetItByKeyThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $attributeKey = $this->arrangeProductManagementAttribute();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_PRODUCT_MANAGEMENT_ATTRIBUTE, $attributeKey));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($attributeKey, $attributes[static::ATTRIBUTE_KEY]);
        $this->assertSame(static::INPUT_TYPE_TEXT, $attributes[static::ATTRIBUTE_INPUT_TYPE]);
    }

    /**
     * `localizedKeys` and the `localizedValues` inside `values` are not stored shapes: the provider
     * builds both in its own nested loops, one entry per locale for the keys and one per value
     * translation for the values. Nothing else asserts that reshaping.
     */
    #[CoversApiOperation('GET', '/product-management-attributes/{attributeKey}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAFullyTranslatedAttributeWhenGetItByKeyThenItRespondsWithEveryDeclaredProperty(): void
    {
        // Arrange
        $localeTransfers = $this->arrangeFullyTranslatedAttribute();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_MANAGEMENT_ATTRIBUTE, static::TRANSLATED_ATTRIBUTE_KEY),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertAttributeMatchesTheTranslatedFixture($attributes, $localeTransfers);
        $this->assertTranslatedAttributeIsRecorded($response, $localeTransfers);
    }

    #[CoversApiOperation('GET', '/product-management-attributes/{attributeKey}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownAttributeKeyWhenGetItByKeyThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_MANAGEMENT_ATTRIBUTE, static::UNKNOWN_ATTRIBUTE_KEY),
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductAttributesRestApiConfig::RESPONSE_CODE_PRODUCT_ATTRIBUTE_NOT_FOUND,
            static::RESPONSE_DETAIL_ATTRIBUTE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('GET', '/product-management-attributes')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAFullyTranslatedAttributeWhenGetTheCollectionThenItsElementCarriesEveryDeclaredProperty(): void
    {
        // Arrange
        $localeTransfers = $this->arrangeFullyTranslatedAttribute();

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_PRODUCT_MANAGEMENT_ATTRIBUTES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $this->assertAttributeMatchesTheTranslatedFixture(
            $this->findCollectionElementByKey($response, static::TRANSLATED_ATTRIBUTE_KEY),
            $localeTransfers,
        );
        $this->assertJsonApiDocumentSelfLink($response, static::URI_PRODUCT_MANAGEMENT_ATTRIBUTES);
        $this->assertTranslatedAttributeIsRecorded(
            $response,
            $localeTransfers,
            sprintf('[%d].', $this->memberIndexOfAttributeKey($response, static::TRANSLATED_ATTRIBUTE_KEY)),
        );
    }

    /**
     * The same six properties {@see static::assertAttributeMatchesTheTranslatedFixture()} walks, read
     * back through the response attribute paths the contract names.
     *
     * @param array<string, \Generated\Shared\Transfer\LocaleTransfer> $localeTransfers
     */
    protected function assertTranslatedAttributeIsRecorded(
        Response $response,
        array $localeTransfers,
        string $memberPath = '',
    ): void {
        $this->assertResponseAttributes($response, [
            $memberPath . static::ATTRIBUTE_ATTRIBUTE_KEY_ALIAS => static::TRANSLATED_ATTRIBUTE_KEY,
            $memberPath . static::ATTRIBUTE_INPUT_TYPE => static::INPUT_TYPE_TEXT,
            $memberPath . static::ATTRIBUTE_IS_SUPER => false,
            $memberPath . static::ATTRIBUTE_ALLOW_INPUT => false,
            $memberPath . static::ATTRIBUTE_LOCALIZED_KEYS => $this->buildExpectedLocalizedKeys($localeTransfers),
        ]);
        // The predefined value and its locale-unordered translations are walked above.
        $this->assertResponseAttributesPresent($response, [$memberPath . static::ATTRIBUTE_VALUES]);
    }

    /**
     * The collection lists every installed attribute, so the member the assertion reads is the one
     * carrying the key the test arranged.
     */
    protected function memberIndexOfAttributeKey(Response $response, string $attributeKey): int
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $memberIndex => $element) {
            if ($element[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_KEY] === $attributeKey) {
                return $memberIndex;
            }
        }

        $this->fail(sprintf('The collection does not list the attribute "%s".', $attributeKey));
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, \Generated\Shared\Transfer\LocaleTransfer> $localeTransfers
     */
    protected function assertAttributeMatchesTheTranslatedFixture(array $attributes, array $localeTransfers): void
    {
        $this->assertSame(static::TRANSLATED_ATTRIBUTE_KEY, $attributes[static::ATTRIBUTE_KEY]);
        $this->assertSame(static::TRANSLATED_ATTRIBUTE_KEY, $attributes[static::ATTRIBUTE_ATTRIBUTE_KEY_ALIAS]);
        $this->assertSame(static::INPUT_TYPE_TEXT, $attributes[static::ATTRIBUTE_INPUT_TYPE]);
        $this->assertFalse($attributes[static::ATTRIBUTE_IS_SUPER]);
        $this->assertFalse($attributes[static::ATTRIBUTE_ALLOW_INPUT]);

        $this->assertSame(
            $this->buildExpectedLocalizedKeys($localeTransfers),
            $attributes[static::ATTRIBUTE_LOCALIZED_KEYS],
        );

        $values = $attributes[static::ATTRIBUTE_VALUES];

        $this->assertCount(static::SINGLE_PREDEFINED_VALUE_COUNT, $values);
        $this->assertSame(static::PREDEFINED_VALUE, $values[0][static::VALUE_VALUE]);

        // Only `localizedKeys` is locale-ordered; the value translations are read without an
        // ORDER BY, so they are compared keyed by locale rather than as an ordered list.
        $this->assertSame(
            $this->indexTranslationsByLocaleName($this->buildExpectedLocalizedValues($localeTransfers)),
            $this->indexTranslationsByLocaleName($values[0][static::VALUE_LOCALIZED_VALUES]),
        );
    }

    /**
     * @param array<array<string, string>> $translations
     *
     * @return array<string, string>
     */
    protected function indexTranslationsByLocaleName(array $translations): array
    {
        $translationsByLocaleName = array_column(
            $translations,
            static::LOCALIZED_KEY_TRANSLATION,
            static::LOCALIZED_KEY_LOCALE_NAME,
        );
        // `assertSame` on arrays compares key order too, so both sides are sorted.
        ksort($translationsByLocaleName);

        return $translationsByLocaleName;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\LocaleTransfer> $localeTransfers
     *
     * @return array<array<string, string>>
     */
    protected function buildExpectedLocalizedKeys(array $localeTransfers): array
    {
        return array_values(array_map(
            static fn (LocaleTransfer $localeTransfer): array => [
                static::LOCALIZED_KEY_LOCALE_NAME => $localeTransfer->getLocaleNameOrFail(),
                static::LOCALIZED_KEY_TRANSLATION => static::KEY_TRANSLATION_PREFIX . $localeTransfer->getLocaleNameOrFail(),
            ],
            $localeTransfers,
        ));
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\LocaleTransfer> $localeTransfers
     *
     * @return array<array<string, string>>
     */
    protected function buildExpectedLocalizedValues(array $localeTransfers): array
    {
        return array_values(array_map(
            static fn (LocaleTransfer $localeTransfer): array => [
                static::LOCALIZED_KEY_LOCALE_NAME => $localeTransfer->getLocaleNameOrFail(),
                static::LOCALIZED_KEY_TRANSLATION => static::VALUE_TRANSLATION_PREFIX . $localeTransfer->getLocaleNameOrFail(),
            ],
            $localeTransfers,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    protected function findCollectionElementByKey(Response $response, string $attributeKey): array
    {
        foreach ($this->decodeJsonApi($response)[static::JSON_API_KEY_DATA] as $element) {
            if ($element[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_KEY] === $attributeKey) {
                return $element[static::JSON_API_KEY_ATTRIBUTES];
            }
        }

        $this->fail(sprintf('The collection does not list the attribute "%s".', $attributeKey));
    }

    /**
     * An attribute with a translated key and one predefined value translated into every locale.
     * `createProductManagementAttribute()` writes no translation, so the second call is what puts
     * anything behind `localizedKeys` and `localizedValues`.
     *
     * @return array<string, \Generated\Shared\Transfer\LocaleTransfer>
     */
    protected function arrangeFullyTranslatedAttribute(): array
    {
        $localeTransfers = $this->tester->getLocator()->locale()->facade()->getLocaleCollection();

        $localizedKeyTransfers = [];
        $localizedValueTransfers = [];
        foreach ($localeTransfers as $localeTransfer) {
            $localizedKeyTransfers[] = (new LocalizedProductManagementAttributeKeyTransfer())
                ->setLocaleName($localeTransfer->getLocaleNameOrFail())
                ->setKeyTranslation(static::KEY_TRANSLATION_PREFIX . $localeTransfer->getLocaleNameOrFail());

            $localizedValueTransfers[] = (new ProductManagementAttributeValueTranslationTransfer())
                ->setLocaleName($localeTransfer->getLocaleNameOrFail())
                ->setFkLocale($localeTransfer->getIdLocaleOrFail())
                ->setTranslation(static::VALUE_TRANSLATION_PREFIX . $localeTransfer->getLocaleNameOrFail());
        }

        $productManagementAttributeTransfer = (new ProductManagementAttributeTransfer())
            ->setKey(static::TRANSLATED_ATTRIBUTE_KEY)
            ->setInputType(static::INPUT_TYPE_TEXT)
            ->setIsSuper(false)
            ->setAllowInput(false)
            ->setLocalizedKeys(new ArrayObject($localizedKeyTransfers))
            ->setValues(new ArrayObject([
                (new ProductManagementAttributeValueTransfer())
                    ->setValue(static::PREDEFINED_VALUE)
                    ->setLocalizedValues(new ArrayObject($localizedValueTransfers)),
            ]));

        $productAttributeFacade = $this->tester->getLocator()->productAttribute()->facade();
        $productAttributeFacade->translateProductManagementAttribute(
            $productAttributeFacade->createProductManagementAttribute($productManagementAttributeTransfer),
        );

        return $localeTransfers;
    }

    protected function arrangeProductManagementAttribute(): string
    {
        $productManagementAttributeEntity = $this->tester->haveProductManagementAttributeEntity([
            'input_type' => static::INPUT_TYPE_TEXT,
        ]);

        return $productManagementAttributeEntity->getSpyProductAttributeKey()->getKey();
    }
}
