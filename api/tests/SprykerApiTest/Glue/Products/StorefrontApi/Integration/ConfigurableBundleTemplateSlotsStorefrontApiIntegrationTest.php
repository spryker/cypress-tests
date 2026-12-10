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
 * The configurable-bundle-template-slots resource serves no operation of its own — it exists only as
 * an `?include=` target on configurable-bundle-templates. What is proven here is therefore the
 * compound document: that the include actually resolves the template's slots out of its published
 * storage payload, and that each one arrives as a fully-formed JSON:API resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ConfigurableBundleTemplateSlotsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ConfigurableBundleTemplateSlotsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATES = '/configurable-bundle-templates';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string RESOURCE_TYPE_TEMPLATE_SLOTS = 'configurable-bundle-template-slots';

    protected const string RELATIONSHIP_TEMPLATE_SLOTS = 'configurable-bundle-template-slots';

    protected const string URI_CONFIGURABLE_BUNDLE_TEMPLATE_SLOTS = '/configurable-bundle-template-slots';

    protected const int SLOT_COUNT = 2;

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithTwoSlotsWhenItIsRequestedWithTheSlotsIncludeThenBothSlotsAreInTheCompoundDocument(): void
    {
        // Arrange
        $firstSlotName = uniqid('Configurable bundle slot ', false);
        $secondSlotName = uniqid('Configurable bundle slot ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([$firstSlotName, $secondSlotName]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithSlotsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $includedSlots = $this->filterIncludedSlots($document);

        $this->assertCount(static::SLOT_COUNT, $includedSlots);

        foreach ([$firstSlotName, $secondSlotName] as $slotName) {
            $slotUuid = $templateFixture['slots'][$slotName];

            $this->assertArrayHasKey($slotUuid, $includedSlots, (string)$response->getContent());
            $this->assertSame(
                $slotName,
                $includedSlots[$slotUuid][static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_NAME],
            );
            $this->assertSame(
                static::DEFAULT_BASE_URL . static::URI_CONFIGURABLE_BUNDLE_TEMPLATE_SLOTS . '/' . $slotUuid,
                $includedSlots[$slotUuid][static::JSON_API_KEY_LINKS][static::JSON_API_KEY_SELF],
            );
        }
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithTwoSlotsWhenItIsRequestedWithTheSlotsIncludeThenTheTemplateLinksToBothSlots(): void
    {
        // Arrange
        $firstSlotName = uniqid('Configurable bundle slot ', false);
        $secondSlotName = uniqid('Configurable bundle slot ', false);
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate([$firstSlotName, $secondSlotName]);

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithSlotsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $template = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $relationship = $template[static::JSON_API_KEY_RELATIONSHIPS][static::RELATIONSHIP_TEMPLATE_SLOTS][static::JSON_API_KEY_DATA];

        $this->assertCount(static::SLOT_COUNT, $relationship);
        $this->assertSame(
            array_values($templateFixture['slots']),
            array_column($relationship, static::JSON_API_KEY_ID),
        );
    }

    #[CoversApiOperation('GET', '/configurable-bundle-templates/{uuid}')]
    public function testGivenATemplateWithNoSlotsWhenItIsRequestedWithTheSlotsIncludeThenTheCompoundDocumentCarriesNoSlots(): void
    {
        // Arrange
        $templateFixture = $this->tester->arrangePublishedConfigurableBundleTemplate();

        // Act
        $response = $this->tester->handleApiRequest('GET', $this->buildTemplateWithSlotsUri($templateFixture['uuid']));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);
        $this->assertSame([], $this->filterIncludedSlots($this->decodeJsonApi($response)));
    }

    protected function buildTemplateWithSlotsUri(string $templateUuid): string
    {
        return sprintf(
            '%s/%s?include=%s',
            static::URI_CONFIGURABLE_BUNDLE_TEMPLATES,
            $templateUuid,
            static::RELATIONSHIP_TEMPLATE_SLOTS,
        );
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, mixed>> The included slot resources, keyed by their JSON:API id.
     */
    protected function filterIncludedSlots(array $document): array
    {
        $includedSlots = [];

        foreach ($document[static::JSON_API_KEY_INCLUDED] ?? [] as $includedResource) {
            if ($includedResource[static::JSON_API_KEY_TYPE] !== static::RESOURCE_TYPE_TEMPLATE_SLOTS) {
                continue;
            }

            $includedSlots[$includedResource[static::JSON_API_KEY_ID]] = $includedResource;
        }

        return $includedSlots;
    }
}
