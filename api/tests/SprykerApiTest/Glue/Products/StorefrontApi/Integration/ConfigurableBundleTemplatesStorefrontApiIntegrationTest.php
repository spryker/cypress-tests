<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ConfigurableBundleTemplatePageSearchTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiIncludes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ConfigurableBundlesRestApi\ConfigurableBundlesRestApiConfig;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the configurable-bundle-templates resource over the docker-free host
 * lane. The item read is fully real — it resolves the uuid alias key against
 * `spy_configurable_bundle_template_storage`. The collection read takes its template ids from the
 * search backend, which has no host-lane equivalent, so the adapter answers with a canned formatted
 * result; the storage read that turns those ids into templates runs for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ConfigurableBundleTemplatesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConfigurableBundleTemplatesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATES = '/configurable-bundle-templates';

    protected const string ATTRIBUTE_NAME = 'name';

    /**
     * @uses \Spryker\Client\ConfigurableBundlePageSearch\Plugin\Elasticsearch\ResultFormatter\ConfigurableBundleTemplatePageSearchResultFormatterPlugin::NAME
     */
    protected const string SEARCH_RESULT_TEMPLATE_COLLECTION = 'ConfigurableBundleTemplateCollection';

    protected const string UNKNOWN_TEMPLATE_UUID = '00000000-0000-0000-0000-000000000000';

    protected const int TEMPLATE_COUNT = 1;

    protected const string RELATIONSHIP_TEMPLATE_IMAGE_SETS = 'configurable-bundle-template-image-sets';

    protected const string RELATIONSHIP_TEMPLATE_SLOTS = 'configurable-bundle-template-slots';

    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATES_WITH_INCLUDES = '/configurable-bundle-templates?include=%s,%s';

    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATE_WITH_INCLUDES = '/configurable-bundle-templates/%s?include=%s,%s';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/configurable-bundle-templates')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedTemplateWhenTheTemplateCollectionIsRequestedThenTheTemplateIsReturned(): void
    {
        // Arrange
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate();
        $this->stubTemplateSearchResult($templateFixture['id']);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_CONFIGURABLE_BUNDLE_TEMPLATES);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::TEMPLATE_COUNT, $data);
        $this->assertSame($templateFixture['uuid'], $data[0][static::JSON_API_KEY_ID]);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_NAME => $templateFixture['name']]);
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedTemplateWhenItIsRequestedByUuidThenTheTemplateIsReturned(): void
    {
        // Arrange
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATES . '/' . $templateFixture['uuid'],
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertSame($templateFixture['uuid'], $data[static::JSON_API_KEY_ID]);
        $this->assertResponseAttributes($response, [static::ATTRIBUTE_NAME => $templateFixture['name']]);
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates')]
    #[CoversApiIncludes('configurable-bundle-template-image-sets', 'configurable-bundle-template-slots')]
    public function testGivenATemplateWithASlotAndAnImageSetWhenTheTemplateCollectionIsRequestedWithBothIncludesThenBothAreInTheCompoundDocument(): void
    {
        // Arrange
        $slotName = uniqid('Configurable bundle slot ', false);
        $imageSetName = uniqid('Configurable bundle image set ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([$slotName], [$imageSetName]);
        $this->stubTemplateSearchResult($templateFixture['id']);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATES_WITH_INCLUDES,
            static::RELATIONSHIP_TEMPLATE_IMAGE_SETS,
            static::RELATIONSHIP_TEMPLATE_SLOTS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_TEMPLATE_IMAGE_SETS, [$imageSetName]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_TEMPLATE_SLOTS, [$templateFixture['slots'][$slotName]]);
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    #[CoversApiIncludes('configurable-bundle-template-image-sets', 'configurable-bundle-template-slots')]
    public function testGivenATemplateWithASlotAndAnImageSetWhenItIsRequestedByUuidWithBothIncludesThenBothAreInTheCompoundDocument(): void
    {
        // Arrange
        $slotName = uniqid('Configurable bundle slot ', false);
        $imageSetName = uniqid('Configurable bundle image set ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([$slotName], [$imageSetName]);

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATE_WITH_INCLUDES,
            $templateFixture['uuid'],
            static::RELATIONSHIP_TEMPLATE_IMAGE_SETS,
            static::RELATIONSHIP_TEMPLATE_SLOTS,
        ));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_TEMPLATE_IMAGE_SETS, [$imageSetName]);
        $this->assertIncludedRelationship($response, static::RELATIONSHIP_TEMPLATE_SLOTS, [$templateFixture['slots'][$slotName]]);
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownUuidWhenATemplateIsRequestedThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATES . '/' . static::UNKNOWN_TEMPLATE_UUID,
        );

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ConfigurableBundlesRestApiConfig::RESPONSE_CODE_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
            ConfigurableBundlesRestApiConfig::RESPONSE_DETAIL_CONFIGURABLE_BUNDLE_TEMPLATE_NOT_FOUND,
        );
    }

    protected function stubTemplateSearchResult(int $idConfigurableBundleTemplate): void
    {
        $this->tester->stubSearchResult([
            static::SEARCH_RESULT_TEMPLATE_COLLECTION => [
                (new ConfigurableBundleTemplatePageSearchTransfer())
                    ->setFkConfigurableBundleTemplate($idConfigurableBundleTemplate),
            ],
        ]);
    }
}
