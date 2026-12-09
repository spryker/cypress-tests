<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated example of every cart operation against a cart that exists: a customer's
 * cart for the customer operations, a guest cart for the guest ones, holding an item - or a
 * configured bundle for the configured-bundle operations - so the example reaches the cart instead
 * of stopping at an unknown id. An example that must reference a fixture (a sku, a template, an
 * order) is pointed at one.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartsOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('carts', 'items', 'cart-codes', 'vouchers', 'configured-bundles', 'customers-carts', 'cart-reorder', 'cart-permission-groups', 'guest-carts', 'guest-cart-items', 'guest-configured-bundles')]
class CartsOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_PREFIX_GUEST = '/guest-';

    protected const string URI_SEGMENT_CONFIGURED_BUNDLES = 'configured-bundles';

    protected const string URI_CARTS_ITEM = '/carts/{uuid}';

    protected const string URI_CART_ITEMS = '/carts/{cartId}/items';

    protected const string URI_GUEST_CART_ITEMS = '/guest-cart-items';

    protected const string URI_GUEST_CART_ITEMS_OF_CART = '/guest-carts/{cartId}/guest-cart-items';

    protected const string URI_CART_REORDER = '/cart-reorder';

    protected const string VERB_POST = 'POST';

    /**
     * @var array<string>
     */
    protected const array ENTITY_TAG_GUARDED_VERBS = ['PATCH', 'DELETE'];

    protected const string ATTRIBUTE_ORDER_REFERENCE = 'orderReference';

    protected const string UNKNOWN_VOUCHER_CODE = 'replayed-voucher-code';

    protected CartsApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        $isGuestOperation = str_starts_with($operation->uriTemplate, static::URI_PREFIX_GUEST);
        $customerTransfer = $isGuestOperation ? null : $this->tester->arrangeAuthenticatedCustomer();

        [$cartUuid, $groupKey] = $this->arrangeCartFor($operation, $isGuestOperation);

        return new OpenApiExampleReplayContext(
            uriVariables: [
                'uuid' => $cartUuid,
                'cartId' => $cartUuid,
                'cartUuid' => $cartUuid,
                'guestCartId' => $cartUuid,
                'groupKey' => $groupKey,
                'code' => static::UNKNOWN_VOUCHER_CODE,
                'voucherCode' => static::UNKNOWN_VOUCHER_CODE,
                'customerReference' => $customerTransfer?->getCustomerReferenceOrFail() ?? '',
                'idQuotePermissionGroup' => (string)$this->tester->findFirstCartPermissionGroupId(),
            ],
            headers: $this->buildHeaders($operation, $isGuestOperation, $cartUuid),
            bodyAttributeOverrides: $this->buildBodyAttributeOverrides($operation, $customerTransfer),
        );
    }

    /**
     * @return array{0: string, 1: string} The cart uuid and the group key of what it holds.
     */
    protected function arrangeCartFor(ApiOperation $operation, bool $isGuestOperation): array
    {
        if (str_contains($operation->uriTemplate, static::URI_SEGMENT_CONFIGURED_BUNDLES)) {
            return $isGuestOperation
                ? $this->tester->arrangeGuestCartWithConfiguredBundle()
                : $this->tester->arrangeCartWithConfiguredBundle();
        }

        return $isGuestOperation ? $this->tester->arrangeGuestCartWithItem() : $this->tester->arrangeCartWithItem();
    }

    /**
     * @return array<string, string>
     */
    protected function buildHeaders(ApiOperation $operation, bool $isGuestOperation, string $cartUuid): array
    {
        if ($isGuestOperation) {
            return $this->tester->getAnonymousCustomerHeaders();
        }

        if ($operation->uriTemplate === static::URI_CARTS_ITEM && in_array(strtoupper($operation->verb), static::ENTITY_TAG_GUARDED_VERBS, true)) {
            return $this->tester->getIfMatchHeaders($cartUuid);
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildBodyAttributeOverrides(ApiOperation $operation, ?CustomerTransfer $customerTransfer): array
    {
        if (strtoupper($operation->verb) !== static::VERB_POST) {
            return [];
        }

        if (in_array($operation->uriTemplate, [static::URI_CART_ITEMS, static::URI_GUEST_CART_ITEMS, static::URI_GUEST_CART_ITEMS_OF_CART], true)) {
            return [RestCartItemsAttributesTransfer::SKU => $this->tester->arrangeSellableProduct()->getSkuOrFail()];
        }

        if (str_contains($operation->uriTemplate, static::URI_SEGMENT_CONFIGURED_BUNDLES)) {
            [$templateUuid, $slotUuid, $sku] = $this->tester->arrangeConfigurableBundleTemplate();

            return $this->tester->buildConfiguredBundleAttributes($templateUuid, $slotUuid, $sku);
        }

        if ($operation->uriTemplate === static::URI_CART_REORDER && $customerTransfer !== null) {
            return [static::ATTRIBUTE_ORDER_REFERENCE => $this->tester->arrangeAmendableOrder($customerTransfer)];
        }

        return [];
    }
}
