<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The configurable-bundle-template-image-sets resource serves no operation of its own — it exists
 * only as an `?include=` target on configurable-bundle-templates. What is proven here is therefore
 * the compound document: the include reaches a second storage table, merged onto the template by the
 * image-storage expander, and each image set arrives as a fully-formed JSON:API resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ConfigurableBundleTemplateImageSetsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConfigurableBundleTemplateImageSetsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATES = '/configurable-bundle-templates';

    /**
     * @uses \SprykerTest\Zed\ConfigurableBundleStorage\Helper\ConfigurableBundleStorageDataHelper::IMAGE_URL_LARGE
     */
    protected const string IMAGE_URL_LARGE = 'https://images.example.org/large/configurable-bundle-template.jpg';

    /**
     * @uses \SprykerTest\Zed\ConfigurableBundleStorage\Helper\ConfigurableBundleStorageDataHelper::IMAGE_URL_SMALL
     */
    protected const string IMAGE_URL_SMALL = 'https://images.example.org/small/configurable-bundle-template.jpg';

    protected const string RESOURCE_TYPE_TEMPLATE_IMAGE_SETS = 'configurable-bundle-template-image-sets';

    protected const string RELATIONSHIP_TEMPLATE_IMAGE_SETS = 'configurable-bundle-template-image-sets';

    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATE_IMAGE_SETS = '/configurable-bundle-template-image-sets';

    protected const string ATTRIBUTE_IMAGES = 'images';

    protected const string ATTRIBUTE_EXTERNAL_URL_LARGE = 'externalUrlLarge';

    protected const string ATTRIBUTE_EXTERNAL_URL_SMALL = 'externalUrlSmall';

    protected const int IMAGE_SET_COUNT = 1;

    protected const int IMAGE_COUNT = 1;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithAnImageSetWhenItIsRequestedWithTheImageSetsIncludeThenTheImageSetIsInTheCompoundDocument(): void
    {
        // Arrange
        $imageSetName = uniqid('Configurable bundle image set ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([], [$imageSetName]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithImageSetsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $includedImageSets = $this->filterIncludedImageSets($this->decodeJsonApi($response));

        $this->assertCount(static::IMAGE_SET_COUNT, $includedImageSets);
        $this->assertArrayHasKey($imageSetName, $includedImageSets, (string)$response->getContent());

        $images = $includedImageSets[$imageSetName][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_IMAGES];

        $this->assertCount(static::IMAGE_COUNT, $images);
        $this->assertSame(static::IMAGE_URL_LARGE, $images[0][static::ATTRIBUTE_EXTERNAL_URL_LARGE]);
        $this->assertSame(static::IMAGE_URL_SMALL, $images[0][static::ATTRIBUTE_EXTERNAL_URL_SMALL]);
        $this->assertSame(
            static::DEFAULT_BASE_URL . static::URI_CONFIGURABLE_BUNDLE_TEMPLATE_IMAGE_SETS . '/' . rawurlencode($imageSetName),
            $includedImageSets[$imageSetName][static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
        );
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithAnImageSetWhenItIsRequestedWithTheImageSetsIncludeThenTheTemplateLinksToTheImageSet(): void
    {
        // Arrange
        $imageSetName = uniqid('Configurable bundle image set ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([], [$imageSetName]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithImageSetsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $template = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $relationship = $template[static::JSON_API_KEY_RELATIONSHIPS][static::RELATIONSHIP_TEMPLATE_IMAGE_SETS][static::JSON_API_KEY_DATA];

        $this->assertCount(static::IMAGE_SET_COUNT, $relationship);
        $this->assertSame($imageSetName, $relationship[0][static::JSON_API_KEY_ID]);
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithNoImageSetWhenItIsRequestedWithTheImageSetsIncludeThenTheCompoundDocumentCarriesNoImageSets(): void
    {
        // Arrange
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithImageSetsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->filterIncludedImageSets($this->decodeJsonApi($response)));
    }

    protected function buildTemplateWithImageSetsUri(string $templateUuid): string
    {
        return sprintf(
            '%s/%s?include=%s',
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATES,
            $templateUuid,
            static::RELATIONSHIP_TEMPLATE_IMAGE_SETS,
        );
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, mixed>> The included image-set resources, keyed by their JSON:API id.
     */
    protected function filterIncludedImageSets(array $document): array
    {
        $includedImageSets = [];

        foreach ($document[static::JSON_API_KEY_INCLUDED] ?? [] as $includedResource) {
            if ($includedResource[static::JSON_API_KEY_TYPE] !== static::RESOURCE_TYPE_TEMPLATE_IMAGE_SETS) {
                continue;
            }

            $includedImageSets[$includedResource[static::JSON_API_KEY_ID]] = $includedResource;
        }

        return $includedImageSets;
    }
}
