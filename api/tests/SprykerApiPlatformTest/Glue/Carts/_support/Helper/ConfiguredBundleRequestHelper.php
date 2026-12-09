<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\ConfigurableBundleTemplateSlotTransfer;
use Generated\Shared\Transfer\ConfigurableBundleTemplateSlotTranslationTransfer;
use Generated\Shared\Transfer\ConfigurableBundleTemplateTransfer;
use Generated\Shared\Transfer\ConfigurableBundleTemplateTranslationTransfer;
use Orm\Zed\ConfigurableBundleStorage\Persistence\SpyConfigurableBundleTemplateStorageQuery;
use PHPUnit\Framework\Assert;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Glue\ConfigurableBundleCartsRestApi\ConfigurableBundleCartsRestApiConfig;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Client\Storage\Helper\StorageHelper;
use SprykerTest\Shared\ConfigurableBundle\Helper\ConfigurableBundleDataHelper;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use Symfony\Component\HttpFoundation\Response;

/**
 * An active configurable-bundle template with one slot, a sellable product for that slot, and the
 * requests the configured-bundle resources answer for both the customer and the guest cart.
 */
class ConfiguredBundleRequestHelper extends Module
{
    use ApiRequestHelperTrait;
    use LocatorHelperTrait;

    protected const string ATTRIBUTE_QUANTITY = 'quantity';

    protected const string ATTRIBUTE_TEMPLATE_UUID = 'templateUuid';

    protected const string ATTRIBUTE_ITEMS = 'items';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_SLOT_UUID = 'slotUuid';

    protected const string ATTRIBUTE_CONFIGURED_BUNDLE = 'configuredBundle';

    protected const string ATTRIBUTE_GROUP_KEY = 'groupKey';

    protected const string ATTRIBUTE_TEMPLATE = 'template';

    protected const string ATTRIBUTE_UUID = 'uuid';

    protected const string TEMPLATE_NAME = 'configurable_bundle.templates.storefront-api';

    protected const string TEMPLATE_SLOT_NAME = 'configurable_bundle.template_slots.storefront-api';

    protected const string TRANSLATION_NAME = 'Storefront API bundle';

    protected const int BUNDLE_QUANTITY_ONE = 1;

    /**
     * An active template with one slot, published and readable. The lane has no Redis, so the row
     * the publisher wrote - and the uuid mapping the synchronization behavior derived with it - are
     * handed to the in-memory storage the Storage client reads here.
     *
     * @return array{0: string, 1: string, 2: string} Template uuid, slot uuid and the sku sellable in that slot.
     */
    public function arrangeConfigurableBundleTemplate(): array
    {
        $configurableBundleTemplateTransfer = $this->getConfigurableBundleDataHelper()->haveConfigurableBundleTemplate([
            ConfigurableBundleTemplateTransfer::NAME => static::TEMPLATE_NAME,
            ConfigurableBundleTemplateTransfer::UUID => uniqid('template', true),
            ConfigurableBundleTemplateTransfer::IS_ACTIVE => true,
            ConfigurableBundleTemplateTransfer::TRANSLATIONS => $this->buildTemplateTranslations(),
        ]);

        $configurableBundleTemplateSlotTransfer = $this->getConfigurableBundleDataHelper()->haveConfigurableBundleTemplateSlot([
            ConfigurableBundleTemplateSlotTransfer::FK_CONFIGURABLE_BUNDLE_TEMPLATE => $configurableBundleTemplateTransfer->getIdConfigurableBundleTemplateOrFail(),
            ConfigurableBundleTemplateSlotTransfer::NAME => static::TEMPLATE_SLOT_NAME,
            ConfigurableBundleTemplateSlotTransfer::UUID => uniqid('slot', true),
            ConfigurableBundleTemplateSlotTransfer::TRANSLATIONS => $this->buildTemplateSlotTranslations(),
        ]);

        $this->publishConfigurableBundleTemplate($configurableBundleTemplateTransfer->getIdConfigurableBundleTemplateOrFail());

        return [
            $configurableBundleTemplateTransfer->getUuidOrFail(),
            $configurableBundleTemplateSlotTransfer->getUuidOrFail(),
            $this->getCartsDataHelper()->arrangeSellableProduct()->getSkuOrFail(),
        ];
    }

    /**
     * @return array{0: string, 1: string} The cart uuid and the group key of the configured bundle that was added.
     */
    public function arrangeCartWithConfiguredBundle(): array
    {
        [$templateUuid, $slotUuid, $sku] = $this->arrangeConfigurableBundleTemplate();
        $cartUuid = $this->getCartsDataHelper()->arrangeCart();

        $response = $this->postConfiguredBundle($cartUuid, $this->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku));

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return [$cartUuid, $this->readConfiguredBundleGroupKey($response, CartsRestApiConfig::RESOURCE_CART_ITEMS)];
    }

    /**
     * @return array{0: string, 1: string} The guest cart uuid and the group key of the configured bundle that was added.
     */
    public function arrangeGuestCartWithConfiguredBundle(): array
    {
        [$templateUuid, $slotUuid, $sku] = $this->arrangeConfigurableBundleTemplate();
        [$cartUuid] = $this->getCartsDataHelper()->arrangeGuestCartWithItem();

        $response = $this->postGuestConfiguredBundle($cartUuid, $this->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku));

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return [$cartUuid, $this->readConfiguredBundleGroupKey($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS)];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildConfiguredBundleAttributes(
        string $templateUuid,
        string $slotUuid,
        string $sku,
        ?int $quantity = null,
    ): array {
        $quantity ??= static::BUNDLE_QUANTITY_ONE;

        return [
            static::ATTRIBUTE_QUANTITY => $quantity,
            static::ATTRIBUTE_TEMPLATE_UUID => $templateUuid,
            static::ATTRIBUTE_ITEMS => [
                [
                    static::ATTRIBUTE_SKU => $sku,
                    static::ATTRIBUTE_QUANTITY => $quantity,
                    static::ATTRIBUTE_SLOT_UUID => $slotUuid,
                ],
            ],
        ];
    }

    /**
     * Unlike the cart-items processor, this one does not pre-resolve the items relationship, so the
     * bundle the write created is only visible when the include is asked for.
     *
     * @param array<string, mixed> $attributes
     */
    public function postConfiguredBundle(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            sprintf('/carts/%s/configured-bundles?include=%s', $cartUuid, CartsRestApiConfig::RESOURCE_CART_ITEMS),
            $this->encodeConfiguredBundleBody($attributes),
        );
    }

    public function patchConfiguredBundle(string $cartUuid, string $groupKey, int $quantity): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('/carts/%s/configured-bundles/%s', $cartUuid, $groupKey),
            $this->encodeConfiguredBundleBody([static::ATTRIBUTE_QUANTITY => $quantity], $groupKey),
        );
    }

    /**
     * The update with a body of the caller's own, for a quantity the typed helper cannot carry.
     *
     * @param array<string, mixed> $attributes
     */
    public function patchConfiguredBundleWithAttributes(string $cartUuid, string $groupKey, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('/carts/%s/configured-bundles/%s', $cartUuid, $groupKey),
            $this->encodeConfiguredBundleBody($attributes, $groupKey),
        );
    }

    public function deleteConfiguredBundle(string $cartUuid, string $groupKey): Response
    {
        return $this->handleApiRequest('DELETE', sprintf('/carts/%s/configured-bundles/%s', $cartUuid, $groupKey));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postGuestConfiguredBundle(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            sprintf('/guest-carts/%s/guest-configured-bundles?include=%s', $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
            $this->encodeGuestConfiguredBundleBody($attributes),
            $this->getCartsDataHelper()->getAnonymousCustomerHeaders(),
        );
    }

    public function patchGuestConfiguredBundle(string $cartUuid, string $groupKey, int $quantity): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('/guest-carts/%s/guest-configured-bundles/%s', $cartUuid, $groupKey),
            $this->encodeGuestConfiguredBundleBody([static::ATTRIBUTE_QUANTITY => $quantity], $groupKey),
            $this->getCartsDataHelper()->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchGuestConfiguredBundleWithAttributes(string $cartUuid, string $groupKey, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('/guest-carts/%s/guest-configured-bundles/%s', $cartUuid, $groupKey),
            $this->encodeGuestConfiguredBundleBody($attributes, $groupKey),
            $this->getCartsDataHelper()->getAnonymousCustomerHeaders(),
        );
    }

    public function deleteGuestConfiguredBundle(string $cartUuid, string $groupKey): Response
    {
        return $this->handleApiRequest(
            'DELETE',
            sprintf('/guest-carts/%s/guest-configured-bundles/%s', $cartUuid, $groupKey),
            null,
            $this->getCartsDataHelper()->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * The same write without the anonymous-customer header, for the case that asserts a guest cart
     * cannot be reached without one.
     *
     * @param array<string, mixed> $attributes
     */
    public function postGuestConfiguredBundleWithoutAnonymousCustomer(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            sprintf('/guest-carts/%s/guest-configured-bundles?include=%s', $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
            $this->encodeGuestConfiguredBundleBody($attributes),
        );
    }

    public function patchGuestConfiguredBundleWithoutAnonymousCustomer(string $cartUuid, string $groupKey, int $quantity): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('/guest-carts/%s/guest-configured-bundles/%s', $cartUuid, $groupKey),
            $this->encodeGuestConfiguredBundleBody([static::ATTRIBUTE_QUANTITY => $quantity], $groupKey),
        );
    }

    public function deleteGuestConfiguredBundleWithoutAnonymousCustomer(string $cartUuid, string $groupKey): Response
    {
        return $this->handleApiRequest(
            'DELETE',
            sprintf('/guest-carts/%s/guest-configured-bundles/%s', $cartUuid, $groupKey),
        );
    }

    /**
     * A write answers with the parent cart and its items as `included`; the bundle instance the
     * write created is identified by the group key those items carry.
     */
    public function readConfiguredBundleGroupKey(Response $response, string $itemResourceType): string
    {
        /** @var array{included?: array<array{type: string, attributes: array<string, mixed>}>} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        foreach ($document['included'] ?? [] as $includedResource) {
            if ($includedResource['type'] !== $itemResourceType) {
                continue;
            }

            $groupKey = $includedResource['attributes'][static::ATTRIBUTE_CONFIGURED_BUNDLE][static::ATTRIBUTE_GROUP_KEY] ?? null;

            if (is_string($groupKey) && $groupKey !== '') {
                return $groupKey;
            }
        }

        Assert::fail(sprintf('No configured bundle on the returned cart: %s', (string)$response->getContent()));
    }

    public function readConfiguredBundleTemplateUuid(Response $response, string $itemResourceType): string
    {
        foreach ($this->readConfiguredBundles($response, $itemResourceType) as $configuredBundle) {
            $templateUuid = $configuredBundle[static::ATTRIBUTE_TEMPLATE][static::ATTRIBUTE_UUID] ?? null;

            if (is_string($templateUuid) && $templateUuid !== '') {
                return $templateUuid;
            }
        }

        Assert::fail(sprintf('No configured bundle on the returned cart: %s', (string)$response->getContent()));
    }

    /**
     * How many of the configured bundle the cart holds, as the cart reports it. The write answers
     * with the cart alone, so this reads a cart document that compounded its items in.
     */
    public function readConfiguredBundleQuantity(Response $response, string $itemResourceType): int
    {
        foreach ($this->readConfiguredBundles($response, $itemResourceType) as $configuredBundle) {
            $quantity = $configuredBundle[static::ATTRIBUTE_QUANTITY] ?? null;

            if (is_int($quantity)) {
                return $quantity;
            }
        }

        Assert::fail(sprintf('No configured bundle on the returned cart: %s', (string)$response->getContent()));
    }

    /**
     * Every configured-bundle group key the cart still carries, so a removal can be asserted by
     * what is no longer there.
     *
     * @return array<string>
     */
    public function readConfiguredBundleGroupKeys(Response $response, string $itemResourceType): array
    {
        $groupKeys = [];

        foreach ($this->readConfiguredBundles($response, $itemResourceType) as $configuredBundle) {
            $groupKey = $configuredBundle[static::ATTRIBUTE_GROUP_KEY] ?? null;

            if (!is_string($groupKey) || $groupKey === '') {
                continue;
            }

            $groupKeys[] = $groupKey;
        }

        return array_values(array_unique($groupKeys));
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function readConfiguredBundles(Response $response, string $itemResourceType): array
    {
        /** @var array{included?: array<array{type: string, attributes: array<string, mixed>}>} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $configuredBundles = [];

        foreach ($document['included'] ?? [] as $includedResource) {
            if ($includedResource['type'] !== $itemResourceType) {
                continue;
            }

            $configuredBundle = $includedResource['attributes'][static::ATTRIBUTE_CONFIGURED_BUNDLE] ?? null;

            if (!is_array($configuredBundle)) {
                continue;
            }

            $configuredBundles[] = $configuredBundle;
        }

        return $configuredBundles;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function encodeConfiguredBundleBody(array $attributes, ?string $groupKey = null): string
    {
        return $this->encodeJsonApiBody(
            ConfigurableBundleCartsRestApiConfig::RESOURCE_CONFIGURED_BUNDLES,
            $attributes,
            $groupKey,
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function encodeGuestConfiguredBundleBody(array $attributes, ?string $groupKey = null): string
    {
        return $this->encodeJsonApiBody(
            ConfigurableBundleCartsRestApiConfig::RESOURCE_GUEST_CONFIGURED_BUNDLES,
            $attributes,
            $groupKey,
        );
    }

    protected function publishConfigurableBundleTemplate(int $idConfigurableBundleTemplate): void
    {
        $this->getLocator()->configurableBundleStorage()->facade()
            ->publishConfigurableBundleTemplate([$idConfigurableBundleTemplate]);

        $configurableBundleTemplateStorageEntity = SpyConfigurableBundleTemplateStorageQuery::create()
            ->filterByFkConfigurableBundleTemplate($idConfigurableBundleTemplate)
            ->findOne();

        Assert::assertNotNull($configurableBundleTemplateStorageEntity, 'The configurable bundle template was not published.');

        $this->getStorageHelper()->mockStorageData(
            $configurableBundleTemplateStorageEntity->getKey(),
            (string)json_encode($configurableBundleTemplateStorageEntity->getData()),
        );

        $aliasKeys = json_decode((string)$configurableBundleTemplateStorageEntity->getAliasKeys(), true) ?? [];

        foreach ($aliasKeys as $aliasKey => $aliasValue) {
            $this->getStorageHelper()->mockStorageData((string)$aliasKey, (string)json_encode($aliasValue));
        }
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function buildTemplateTranslations(): array
    {
        $translations = [];

        foreach ($this->getLocator()->locale()->facade()->getLocaleCollection() as $localeTransfer) {
            $translations[] = [
                ConfigurableBundleTemplateTranslationTransfer::NAME => static::TRANSLATION_NAME,
                ConfigurableBundleTemplateTranslationTransfer::LOCALE => $localeTransfer,
            ];
        }

        return $translations;
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function buildTemplateSlotTranslations(): array
    {
        $translations = [];

        foreach ($this->getLocator()->locale()->facade()->getLocaleCollection() as $localeTransfer) {
            $translations[] = [
                ConfigurableBundleTemplateSlotTranslationTransfer::NAME => static::TRANSLATION_NAME,
                ConfigurableBundleTemplateSlotTranslationTransfer::LOCALE => $localeTransfer,
            ];
        }

        return $translations;
    }

    protected function getCartsDataHelper(): CartsDataHelper
    {
        /** @var \SprykerApiPlatformTest\Glue\Carts\Helper\CartsDataHelper $cartsDataHelper */
        $cartsDataHelper = $this->getModule('\\' . CartsDataHelper::class);

        return $cartsDataHelper;
    }

    protected function getConfigurableBundleDataHelper(): ConfigurableBundleDataHelper
    {
        /** @var \SprykerTest\Shared\ConfigurableBundle\Helper\ConfigurableBundleDataHelper $configurableBundleDataHelper */
        $configurableBundleDataHelper = $this->getModule('\\' . ConfigurableBundleDataHelper::class);

        return $configurableBundleDataHelper;
    }

    protected function getStorageHelper(): StorageHelper
    {
        /** @var \SprykerTest\Client\Storage\Helper\StorageHelper $storageHelper */
        $storageHelper = $this->getModule('\\' . StorageHelper::class);

        return $storageHelper;
    }
}
