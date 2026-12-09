<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\DiscountConfiguratorTransfer;
use Generated\Shared\Transfer\DiscountGeneralTransfer;
use Generated\Shared\Transfer\DiscountPromotionTransfer;
use Generated\Shared\Transfer\DiscountTransfer;
use Generated\Shared\Transfer\DiscountVoucherTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductBundleTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductForBundleTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestCartItemsAttributesTransfer;
use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Generated\Shared\Transfer\SalesOrderThresholdLocalizedMessageTransfer;
use Generated\Shared\Transfer\SalesOrderThresholdTransfer;
use Generated\Shared\Transfer\SalesOrderThresholdTypeTransfer;
use Generated\Shared\Transfer\SalesOrderThresholdValueTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\Company\Persistence\SpyCompany;
use Orm\Zed\CompanyBusinessUnit\Persistence\SpyCompanyBusinessUnit;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUser;
use Orm\Zed\Quote\Persistence\SpyQuoteQuery;
use Orm\Zed\SharedCart\Persistence\SpyQuoteCompanyUser;
use Orm\Zed\SharedCart\Persistence\SpyQuotePermissionGroupQuery;
use PHPUnit\Framework\Assert;
use Spryker\Glue\CartReorderRestApi\CartReorderRestApiConfig;
use Spryker\Glue\CartsRestApi\CartsRestApiConfig;
use Spryker\Shared\Price\PriceConfig;
use Spryker\Shared\SalesOrderThreshold\SalesOrderThresholdConfig;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelper;
use SprykerTest\Shared\Discount\Helper\DiscountDataHelper;
use SprykerTest\Shared\DiscountPromotion\Helper\DiscountPromotionDataHelper;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\ProductBundle\Helper\ProductBundleHelper;
use SprykerTest\Shared\Sales\Helper\SalesDataHelper;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Oms\Helper\OmsHelper;
use SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper;
use SprykerTest\Zed\SalesOrderThreshold\Helper\SalesOrderThresholdHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The data the cart suites arrange - a sellable product, a voucher the cart actually accepts, a
 * persisted cart reached through the API itself - and the requests they send against the cart,
 * guest-cart and cart-item resources.
 */
class CartsDataHelper extends Module
{
    use ApiRequestHelperTrait;
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    protected const string URI_CART_REORDER = '/cart-reorder';

    protected const int BUNDLED_PRODUCT_QUANTITY = 2;

    /**
     * @uses \Spryker\Shared\Discount\DiscountConstants::TYPE_CART_RULE
     */
    protected const string DISCOUNT_TYPE_CART_RULE = 'cart_rule';

    /**
     * @uses \Spryker\Zed\Discount\Communication\Plugin\Calculator\PercentagePlugin
     */
    protected const string CALCULATOR_PLUGIN_PERCENTAGE = 'PLUGIN_CALCULATOR_PERCENTAGE';

    /**
     * A percentage in basis points - ten percent off, which the calculator applies to the whole cart.
     */
    protected const int DISCOUNT_PERCENTAGE_AMOUNT = 1000;

    protected const string DECISION_RULE_ALWAYS_APPLIES = "sub-total >= '0'";

    protected const string COLLECTOR_EVERY_ITEM = "sku = '*'";

    protected const string COLLECTOR_NO_ITEM = "sku = 'no-item-has-this-sku'";

    /**
     * @uses \Spryker\Shared\Discount\DiscountConstants::TYPE_VOUCHER
     */
    protected const string DISCOUNT_TYPE_VOUCHER = 'voucher';

    /**
     * Far above what any arranged cart adds up to, so the soft threshold always reports a delta.
     */
    protected const int THRESHOLD_ABOVE_ANY_CART_SUBTOTAL = 100000000;

    protected const string SALES_ORDER_THRESHOLD_MESSAGE = 'Storefront API soft minimum threshold';

    protected const int SALES_ORDER_THRESHOLD_FIXED_FEE = 500;

    protected const string STATE_MACHINE_PROCESS_NAME = 'Test01';

    protected const string AMENDABLE_STATE_MACHINE_PROCESS_NAME = 'CartReorderAmendmentTest01';

    protected const string STATE_MACHINE_DIRECTORY = 'state-machine';

    protected const string COMPANY_STATUS_APPROVED = 'approved';

    protected const string COMPANY_NAME_PREFIX = 'Storefront API shared cart company ';

    protected const string URI_CARTS = '/carts';

    protected const string URI_GUEST_CARTS = '/guest-carts';

    protected const string URI_GUEST_CART_ITEMS = '/guest-cart-items';

    protected const string SEGMENT_ITEMS = 'items';

    protected const string SEGMENT_GUEST_CART_ITEMS = 'guest-cart-items';

    protected const string HEADER_IF_MATCH = 'If-Match';

    protected const string HEADER_ETAG = 'ETag';

    protected const string ANONYMOUS_CUSTOMER_UNIQUE_ID = 'carts-storefront-api-guest';

    protected const string CART_NAME = 'Storefront API cart';

    protected const int QUANTITY_ONE = 1;

    /**
     * @uses \Spryker\Glue\CartsRestApi\resources\api\storefront\carts.validation.yml
     */
    protected const int CART_NAME_MAX_LENGTH = 30;

    protected const int PRODUCT_NET_AMOUNT = 777;

    protected const int PRODUCT_GROSS_AMOUNT = 888;

    public const string PRICE_TYPE_NAME = 'DEFAULT';

    /**
     * A concrete product with stock and a price in the current store — the minimum a cart item
     * needs to pass the Zed-side cart pre-checks.
     */
    public function arrangeSellableProduct(): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $this->getStockDataHelper()->haveProductInStockForStore(
            $this->getStoreDataHelper()->getCurrentStore(),
            [
                StockProductTransfer::SKU => $productConcreteTransfer->getSku(),
                StockProductTransfer::IS_NEVER_OUT_OF_STOCK => 1,
            ],
        );

        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSku(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSku(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcrete(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => static::PRODUCT_NET_AMOUNT,
                MoneyValueTransfer::GROSS_AMOUNT => static::PRODUCT_GROSS_AMOUNT,
            ],
        ]);

        return $productConcreteTransfer;
    }

    public function haveValidPercentageVoucherCodeForCurrentStore(): string
    {
        $idStore = $this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail();

        return $this->getDiscountDataHelper()->havePercentageDiscountVoucher([$idStore])->getCodeOrFail();
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getStockDataHelper(): StockDataHelper
    {
        /** @var \SprykerTest\Shared\Stock\Helper\StockDataHelper $stockDataHelper */
        $stockDataHelper = $this->getModule('\\' . StockDataHelper::class);

        return $stockDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }

    protected function getCustomerDataHelper(): CustomerDataHelper
    {
        /** @var \SprykerTest\Shared\Customer\Helper\CustomerDataHelper $customerDataHelper */
        $customerDataHelper = $this->getModule('\\' . CustomerDataHelper::class);

        return $customerDataHelper;
    }

    protected function getDiscountDataHelper(): DiscountDataHelper
    {
        /** @var \SprykerTest\Shared\Discount\Helper\DiscountDataHelper $discountDataHelper */
        $discountDataHelper = $this->getModule('\\' . DiscountDataHelper::class);

        return $discountDataHelper;
    }

    protected function getDiscountPromotionDataHelper(): DiscountPromotionDataHelper
    {
        /** @var \SprykerTest\Shared\DiscountPromotion\Helper\DiscountPromotionDataHelper $discountPromotionDataHelper */
        $discountPromotionDataHelper = $this->getModule('\\' . DiscountPromotionDataHelper::class);

        return $discountPromotionDataHelper;
    }

    /**
     * Creates the cart through `POST /carts` rather than the Quote facade: the persistent-cart
     * stack owns the default-cart bookkeeping the later assertions depend on.
     *
     * @return string The cart uuid.
     */
    public function arrangeCart(?string $name = null): string
    {
        $response = $this->postCart([
            RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
            RestCartsAttributesTransfer::CURRENCY => $this->getStoreDataHelper()->getCurrentCurrencyCode(),
            RestCartsAttributesTransfer::STORE => $this->getStoreDataHelper()->getCurrentStoreName(),
            RestCartsAttributesTransfer::NAME => $name ?? static::CART_NAME,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return $this->readId($response);
    }

    /**
     * @return array{0: string, 1: string} The cart uuid and the group key of the item that was added.
     */
    public function arrangeCartWithItem(): array
    {
        $sku = $this->arrangeSellableProduct()->getSkuOrFail();
        $cartUuid = $this->arrangeCart();

        $response = $this->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return [$cartUuid, $this->readIncludedId($response, CartsRestApiConfig::RESOURCE_CART_ITEMS)];
    }

    /**
     * @return array{0: string, 1: string} The guest cart uuid and the group key of the item that was added.
     */
    public function arrangeGuestCartWithItem(): array
    {
        $sku = $this->arrangeSellableProduct()->getSkuOrFail();

        $response = $this->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return [$this->readId($response), $this->readIncludedId($response, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS)];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postCart(array $attributes): Response
    {
        return $this->handleApiRequest('POST', static::URI_CARTS, $this->encodeCartBody($attributes));
    }

    /**
     * `PATCH /carts/{uuid}` is declared `ifMatchRequired`, so the update carries the entity tag the
     * `GET` emits for the current state of the cart.
     *
     * @param array<string, mixed> $attributes
     */
    public function patchCart(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->cartUri($cartUuid),
            $this->encodeCartBody($attributes, $cartUuid),
            $this->getIfMatchHeaders($cartUuid),
        );
    }

    /**
     * The same update without the entity tag, for the case that asserts the precondition is
     * enforced.
     *
     * @param array<string, mixed> $attributes
     */
    public function patchCartWithoutEntityTag(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->cartUri($cartUuid),
            $this->encodeCartBody($attributes, $cartUuid),
        );
    }

    public function getCart(string $cartUuid): Response
    {
        return $this->handleApiRequest('GET', $this->cartUri($cartUuid));
    }

    /**
     * The cart with its items compounded in, which is how a test reads back what a write to a
     * nested resource did - the cart read on its own carries no `included`.
     */
    public function getCartIncludingItems(string $cartUuid): Response
    {
        return $this->handleApiRequest(
            'GET',
            sprintf('%s?include=%s', $this->cartUri($cartUuid), CartsRestApiConfig::RESOURCE_CART_ITEMS),
        );
    }

    /**
     * The guest counterpart of {@see static::getCartIncludingItems()}.
     */
    public function getGuestCartIncludingItems(string $cartUuid): Response
    {
        return $this->handleApiRequest(
            'GET',
            sprintf('%s/%s?include=%s', static::URI_GUEST_CARTS, $cartUuid, CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS),
            null,
            $this->getAnonymousCustomerHeaders(),
        );
    }

    public function getCarts(): Response
    {
        return $this->handleApiRequest('GET', static::URI_CARTS);
    }

    public function deleteCart(string $cartUuid): Response
    {
        return $this->handleApiRequest('DELETE', $this->cartUri($cartUuid));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postCartItem(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            $this->cartItemCollectionUri($cartUuid),
            $this->encodeCartItemBody($attributes),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchCartItem(string $cartUuid, string $groupKey, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->cartItemUri($cartUuid, $groupKey),
            $this->encodeCartItemBody($attributes, $groupKey),
        );
    }

    public function deleteCartItem(string $cartUuid, string $groupKey): Response
    {
        return $this->handleApiRequest('DELETE', $this->cartItemUri($cartUuid, $groupKey));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postGuestCartItem(array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_GUEST_CART_ITEMS,
            $this->encodeGuestCartItemBody($attributes),
            $this->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchGuestCartItem(string $cartUuid, string $groupKey, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->guestCartItemUri($cartUuid, $groupKey),
            $this->encodeGuestCartItemBody($attributes, $groupKey),
            $this->getAnonymousCustomerHeaders(),
        );
    }

    public function deleteGuestCartItem(string $cartUuid, string $groupKey): Response
    {
        return $this->handleApiRequest(
            'DELETE',
            $this->guestCartItemUri($cartUuid, $groupKey),
            null,
            $this->getAnonymousCustomerHeaders(),
        );
    }

    public function getGuestCarts(): Response
    {
        return $this->handleApiRequest('GET', static::URI_GUEST_CARTS, null, $this->getAnonymousCustomerHeaders());
    }

    /**
     * The header that identifies the anonymous customer a guest cart belongs to.
     *
     * @return array<string, string>
     */
    public function getAnonymousCustomerHeaders(): array
    {
        return [CartsRestApiConfig::HEADER_ANONYMOUS_CUSTOMER_UNIQUE_ID => static::ANONYMOUS_CUSTOMER_UNIQUE_ID];
    }

    /**
     * The longest name the resource refuses, built from the declared maximum so the fixture cannot
     * drift away from the rule.
     *
     * @uses \Spryker\Glue\CartsRestApi\resources\api\storefront\carts.validation.yml
     */
    public function buildOverlongCartName(): string
    {
        return str_repeat('a', static::CART_NAME_MAX_LENGTH + 1);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function encodeCartBody(array $attributes, ?string $cartUuid = null): string
    {
        return $this->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_CARTS, $attributes, $cartUuid);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function encodeGuestCartBody(array $attributes, ?string $cartUuid = null): string
    {
        return $this->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_GUEST_CARTS, $attributes, $cartUuid);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function encodeCartItemBody(array $attributes, ?string $groupKey = null): string
    {
        return $this->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_CART_ITEMS, $attributes, $groupKey);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function encodeGuestCartItemBody(array $attributes, ?string $groupKey = null): string
    {
        return $this->encodeJsonApiBody(CartsRestApiConfig::RESOURCE_GUEST_CARTS_ITEMS, $attributes, $groupKey);
    }

    public function cartUri(string $cartUuid): string
    {
        return sprintf('%s/%s', static::URI_CARTS, $cartUuid);
    }

    public function cartItemCollectionUri(string $cartUuid): string
    {
        return sprintf('%s/%s/%s', static::URI_CARTS, $cartUuid, static::SEGMENT_ITEMS);
    }

    public function cartItemUri(string $cartUuid, string $groupKey): string
    {
        return sprintf('%s/%s', $this->cartItemCollectionUri($cartUuid), $groupKey);
    }

    public function guestCartItemUri(string $cartUuid, string $groupKey): string
    {
        return sprintf('%s/%s/%s/%s', static::URI_GUEST_CARTS, $cartUuid, static::SEGMENT_GUEST_CART_ITEMS, $groupKey);
    }

    /**
     * @return array<string, string>
     */
    public function getIfMatchHeaders(string $cartUuid): array
    {
        return [static::HEADER_IF_MATCH => $this->readCartEntityTag($cartUuid)];
    }

    /**
     * The entity tag the `GET` emits for the current state of the cart.
     */
    public function readCartEntityTag(string $cartUuid): string
    {
        $response = $this->getCart($cartUuid);

        Assert::assertSame(Response::HTTP_OK, $response->getStatusCode(), (string)$response->getContent());

        return (string)$response->headers->get(static::HEADER_ETAG);
    }

    protected function readId(Response $response): string
    {
        return $this->decode($response)['data']['id'];
    }

    protected function readIncludedId(Response $response, string $resourceType): string
    {
        foreach ($this->decode($response)['included'] ?? [] as $includedResource) {
            if ($includedResource['type'] === $resourceType) {
                return (string)$includedResource['id'];
            }
        }

        Assert::fail(sprintf('No included "%s" resource in: %s', $resourceType, (string)$response->getContent()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function decode(Response $response): array
    {
        /** @var array<string, mixed> $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $document;
    }

    /**
     * @return string The SKU of a sellable product carrying a published product configuration.
     */
    public function arrangeConfigurableProduct(): string
    {
        $productConcreteTransfer = $this->arrangeSellableProduct();

        $this->getProductConfigurationDataHelper()->publishProductConfigurationFor($productConcreteTransfer);

        return $productConcreteTransfer->getSkuOrFail();
    }

    /**
     * A bundle product whose single component is sellable in its own right, added to a cart through
     * the API so the cart stack explodes it into component items and records the bundle alongside
     * them.
     *
     * @return array{cartUuid: string, bundleSku: string, componentSku: string, componentAbstractSku: string}
     */
    public function arrangeCartWithProductBundle(): array
    {
        $productBundle = $this->arrangeProductBundle();
        $cartUuid = $this->arrangeCart();

        $response = $this->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $productBundle['bundleSku'],
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return ['cartUuid' => $cartUuid] + $productBundle;
    }

    /**
     * @return array{sharedCartUuid: string, idCartPermissionGroup: int}
     */
    public function arrangeShareOfCart(string $cartUuid): array
    {
        $companyEntity = (new SpyCompany())
            ->setName(uniqid(static::COMPANY_NAME_PREFIX, false))
            ->setIsActive(true)
            ->setStatus(static::COMPANY_STATUS_APPROVED);
        $companyEntity->save();

        $companyBusinessUnitEntity = (new SpyCompanyBusinessUnit())
            ->setFkCompany($companyEntity->getIdCompany())
            ->setName(uniqid(static::COMPANY_NAME_PREFIX, false));
        $companyBusinessUnitEntity->save();

        $companyUserEntity = (new SpyCompanyUser())
            ->setFkCompany($companyEntity->getIdCompany())
            ->setFkCompanyBusinessUnit($companyBusinessUnitEntity->getIdCompanyBusinessUnit())
            ->setFkCustomer($this->getCustomerDataHelper()->haveCustomer()->getIdCustomerOrFail());
        $companyUserEntity->save();

        $idCartPermissionGroup = $this->findFirstCartPermissionGroupId();

        $quoteCompanyUserEntity = (new SpyQuoteCompanyUser())
            ->setFkQuote(SpyQuoteQuery::create()->findOneByUuid($cartUuid)->getIdQuote())
            ->setFkCompanyUser($companyUserEntity->getIdCompanyUser())
            ->setFkQuotePermissionGroup($idCartPermissionGroup);
        $quoteCompanyUserEntity->save();

        return [
            'sharedCartUuid' => (string)$quoteCompanyUserEntity->getUuid(),
            'idCartPermissionGroup' => $idCartPermissionGroup,
        ];
    }

    public function findFirstCartPermissionGroupId(): int
    {
        return SpyQuotePermissionGroupQuery::create()->orderByIdQuotePermissionGroup()->findOne()->getIdQuotePermissionGroup();
    }

    /**
     * @return array{bundleSku: string, componentSku: string, componentAbstractSku: string}
     */
    public function arrangeProductBundle(): array
    {
        $componentProductTransfer = $this->arrangeSellableProduct();
        $bundleProductTransfer = $this->arrangeSellableProduct();

        $this->getProductBundleHelper()->haveProductBundle($bundleProductTransfer, [
            ProductBundleTransfer::BUNDLED_PRODUCTS => [
                [
                    ProductForBundleTransfer::ID_PRODUCT_CONCRETE => $componentProductTransfer->getIdProductConcreteOrFail(),
                    ProductForBundleTransfer::QUANTITY => static::BUNDLED_PRODUCT_QUANTITY,
                ],
            ],
        ]);

        return [
            'bundleSku' => $bundleProductTransfer->getSkuOrFail(),
            'componentSku' => $componentProductTransfer->getSkuOrFail(),
            'componentAbstractSku' => $componentProductTransfer->getAbstractSkuOrFail(),
        ];
    }

    /**
     * The compounded resources of one type, keyed by their JSON:API id.
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, mixed>>
     */
    public function filterIncludedByType(array $document, string $resourceType): array
    {
        $included = [];

        foreach ($document['included'] ?? [] as $includedResource) {
            if ($includedResource['type'] !== $resourceType) {
                continue;
            }

            $included[$includedResource['id']] = $includedResource;
        }

        return $included;
    }

    /**
     * An active, store-scoped percentage cart rule whose decision rule and collector both match any
     * cart - what makes it apply during calculation rather than merely sit in the table.
     *
     * @return array{id: int, displayName: string}
     */
    public function arrangeCartRuleDiscount(): array
    {
        $displayName = uniqid('Storefront API cart rule ', false);

        $discountGeneralTransfer = $this->getDiscountDataHelper()->haveDiscount([
            DiscountConfiguratorTransfer::DISCOUNT_GENERAL => [
                DiscountTransfer::DISCOUNT_TYPE => static::DISCOUNT_TYPE_CART_RULE,
                DiscountTransfer::DISPLAY_NAME => $displayName,
                DiscountTransfer::IS_ACTIVE => true,
                DiscountGeneralTransfer::STORE_RELATION => [
                    StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
                ],
            ],
            DiscountConfiguratorTransfer::DISCOUNT_CALCULATOR => [
                DiscountTransfer::DECISION_RULE_QUERY_STRING => static::DECISION_RULE_ALWAYS_APPLIES,
                DiscountTransfer::COLLECTOR_QUERY_STRING => static::COLLECTOR_EVERY_ITEM,
                DiscountTransfer::AMOUNT => static::DISCOUNT_PERCENTAGE_AMOUNT,
                DiscountTransfer::CALCULATOR_PLUGIN => static::CALCULATOR_PLUGIN_PERCENTAGE,
            ],
        ]);

        return [
            'id' => $discountGeneralTransfer->getIdDiscountOrFail(),
            'displayName' => $displayName,
        ];
    }

    /**
     * A promotion hangs off a cart rule: the rule is what the engine evaluates, and the promotion is
     * what it then offers. The promotional product needs stock of its own — the collector caps the
     * offer at what is available.
     *
     * @return array{uuid: string, abstractSku: string, sku: string, displayName: string}
     */
    public function arrangePromotionalItem(int $quantity): array
    {
        $promotionalProductTransfer = $this->arrangeSellableProduct();
        $abstractSku = $promotionalProductTransfer->getAbstractSkuOrFail();
        $cartRuleDiscount = $this->arrangeCartRuleDiscount();

        $discountPromotionTransfer = $this->getDiscountPromotionDataHelper()->haveDiscountPromotion([
            DiscountPromotionTransfer::FK_DISCOUNT => $cartRuleDiscount['id'],
            DiscountPromotionTransfer::ABSTRACT_SKU => $abstractSku,
            DiscountPromotionTransfer::ABSTRACT_SKUS => [$abstractSku],
            DiscountPromotionTransfer::QUANTITY => $quantity,
        ]);

        return [
            'uuid' => $discountPromotionTransfer->getUuidOrFail(),
            'abstractSku' => $abstractSku,
            'sku' => $promotionalProductTransfer->getSkuOrFail(),
            'displayName' => $cartRuleDiscount['displayName'],
        ];
    }

    /**
     * An order the authenticated customer can reorder from. It has to carry a product that is still
     * sellable, because the reorder puts its items back through the cart pre-checks - an order item
     * whose sku never existed as a product is rejected rather than reordered.
     *
     * @return string The order reference.
     */
    public function arrangeReorderableOrder(CustomerTransfer $customerTransfer): string
    {
        $this->getOmsHelper()->configureTestStateMachine([static::STATE_MACHINE_PROCESS_NAME]);

        $saveOrderTransfer = $this->getSalesDataHelper()->haveOrder([
            QuoteTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReference(),
            StoreTransfer::NAME => $this->getStoreDataHelper()->getCurrentStoreName(),
            CurrencyTransfer::CODE => $this->getStoreDataHelper()->getCurrentCurrencyCode(),
            ItemTransfer::SKU => $this->arrangeSellableProduct()->getSkuOrFail(),
            // The reorder copies the price mode off the persisted order, and the sales fixture
            // leaves it unset unless the quote it saves carries one.
            QuoteTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
        ], static::STATE_MACHINE_PROCESS_NAME);

        return $saveOrderTransfer->getOrderReferenceOrFail();
    }

    public function arrangeAmendableOrder(CustomerTransfer $customerTransfer): string
    {
        $this->getOmsTriggerLockHelper()->useDatabaseBackedOmsTriggerLock();
        $this->getOmsHelper()->configureTestStateMachine(
            [static::AMENDABLE_STATE_MACHINE_PROCESS_NAME],
            codecept_data_dir(static::STATE_MACHINE_DIRECTORY),
        );

        $saveOrderTransfer = $this->getSalesDataHelper()->haveOrder([
            QuoteTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReference(),
            StoreTransfer::NAME => $this->getStoreDataHelper()->getCurrentStoreName(),
            CurrencyTransfer::CODE => $this->getStoreDataHelper()->getCurrentCurrencyCode(),
            ItemTransfer::SKU => $this->arrangeSellableProduct()->getSkuOrFail(),
            QuoteTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS,
        ], static::AMENDABLE_STATE_MACHINE_PROCESS_NAME);

        return $saveOrderTransfer->getOrderReferenceOrFail();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postCartReorder(array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_CART_REORDER,
            $this->encodeJsonApiBody(CartReorderRestApiConfig::RESOURCE_CART_REORDER, $attributes),
        );
    }

    protected function getProductConfigurationDataHelper(): ProductConfigurationDataHelper
    {
        /** @var \SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper $productConfigurationDataHelper */
        $productConfigurationDataHelper = $this->getModule('\\' . ProductConfigurationDataHelper::class);

        return $productConfigurationDataHelper;
    }

    protected function getProductBundleHelper(): ProductBundleHelper
    {
        /** @var \SprykerTest\Shared\ProductBundle\Helper\ProductBundleHelper $productBundleHelper */
        $productBundleHelper = $this->getModule('\\' . ProductBundleHelper::class);

        return $productBundleHelper;
    }

    protected function getSalesDataHelper(): SalesDataHelper
    {
        /** @var \SprykerTest\Shared\Sales\Helper\SalesDataHelper $salesDataHelper */
        $salesDataHelper = $this->getModule('\\' . SalesDataHelper::class);

        return $salesDataHelper;
    }

    protected function getOmsTriggerLockHelper(): OmsTriggerLockHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsTriggerLockHelper $omsTriggerLockHelper */
        $omsTriggerLockHelper = $this->getModule('\\' . OmsTriggerLockHelper::class);

        return $omsTriggerLockHelper;
    }

    protected function getOmsHelper(): OmsHelper
    {
        /** @var \SprykerTest\Zed\Oms\Helper\OmsHelper $omsHelper */
        $omsHelper = $this->getModule('\\' . OmsHelper::class);

        return $omsHelper;
    }

    /**
     * Locks the persisted cart the way the quote-request and approval flows do, so every later
     * write against it is refused.
     */
    public function lockCart(string $cartUuid): void
    {
        $quoteFacade = $this->getLocator()->quote()->facade();
        $quoteTransfer = $quoteFacade->findQuoteByUuid((new QuoteTransfer())->setUuid($cartUuid))->getQuoteTransferOrFail();
        // The persisted quote carries only the owner's reference, which the update plugins read off
        // the customer.
        $quoteTransfer->setCustomer((new CustomerTransfer())->setCustomerReference($quoteTransfer->getCustomerReferenceOrFail()));

        $quoteResponseTransfer = $quoteFacade->updateQuote($quoteFacade->lockQuote($quoteTransfer));

        Assert::assertTrue($quoteResponseTransfer->getIsSuccessful(), sprintf('cart %s could not be locked', $cartUuid));
    }

    /**
     * A voucher that is valid in every respect except that its collector matches no item, so it
     * is accepted by the discount but never applies to a cart.
     */
    public function haveVoucherCodeNotApplicableToAnyItem(): string
    {
        $discountGeneralTransfer = $this->getDiscountDataHelper()->haveDiscount([
            DiscountConfiguratorTransfer::DISCOUNT_GENERAL => [
                DiscountTransfer::DISCOUNT_TYPE => static::DISCOUNT_TYPE_VOUCHER,
                DiscountTransfer::AMOUNT => static::DISCOUNT_PERCENTAGE_AMOUNT,
                DiscountGeneralTransfer::STORE_RELATION => [
                    StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
                ],
            ],
            DiscountConfiguratorTransfer::DISCOUNT_CALCULATOR => [
                DiscountTransfer::DECISION_RULE_QUERY_STRING => static::DECISION_RULE_ALWAYS_APPLIES,
                DiscountTransfer::COLLECTOR_QUERY_STRING => static::COLLECTOR_NO_ITEM,
                DiscountTransfer::AMOUNT => static::DISCOUNT_PERCENTAGE_AMOUNT,
                DiscountTransfer::CALCULATOR_PLUGIN => static::CALCULATOR_PLUGIN_PERCENTAGE,
            ],
        ]);

        $discountVoucherTransfer = $this->getDiscountDataHelper()->haveGeneratedVoucherCodes([
            DiscountVoucherTransfer::ID_DISCOUNT => $discountGeneralTransfer->getIdDiscountOrFail(),
        ]);

        Assert::assertInstanceOf(DiscountVoucherTransfer::class, $discountVoucherTransfer);

        return $discountVoucherTransfer->getCodeOrFail();
    }

    /**
     * @return array{code: string, displayName: string}
     */
    public function arrangeApplicableVoucher(): array
    {
        $displayName = uniqid('Storefront API voucher ', false);

        $discountGeneralTransfer = $this->getDiscountDataHelper()->haveDiscount([
            DiscountConfiguratorTransfer::DISCOUNT_GENERAL => [
                DiscountTransfer::DISCOUNT_TYPE => static::DISCOUNT_TYPE_VOUCHER,
                DiscountTransfer::DISPLAY_NAME => $displayName,
                DiscountTransfer::IS_ACTIVE => true,
                DiscountGeneralTransfer::STORE_RELATION => [
                    StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
                ],
            ],
            DiscountConfiguratorTransfer::DISCOUNT_CALCULATOR => [
                DiscountTransfer::DECISION_RULE_QUERY_STRING => static::DECISION_RULE_ALWAYS_APPLIES,
                DiscountTransfer::COLLECTOR_QUERY_STRING => static::COLLECTOR_EVERY_ITEM,
                DiscountTransfer::AMOUNT => static::DISCOUNT_PERCENTAGE_AMOUNT,
                DiscountTransfer::CALCULATOR_PLUGIN => static::CALCULATOR_PLUGIN_PERCENTAGE,
            ],
        ]);

        $discountVoucherTransfer = $this->getDiscountDataHelper()->haveGeneratedVoucherCodes([
            DiscountVoucherTransfer::ID_DISCOUNT => $discountGeneralTransfer->getIdDiscountOrFail(),
        ]);

        Assert::assertInstanceOf(DiscountVoucherTransfer::class, $discountVoucherTransfer);

        return [
            'code' => $discountVoucherTransfer->getCodeOrFail(),
            'displayName' => $displayName,
        ];
    }

    /**
     * @return array{type: string, threshold: int, fee: int, message: string}
     */
    public function arrangeSoftMinimumSalesOrderThresholdWithFixedFee(): array
    {
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();

        $this->getSalesOrderThresholdHelper()->haveSalesOrderThreshold([
            SalesOrderThresholdTransfer::STORE => $storeTransfer,
            SalesOrderThresholdTransfer::CURRENCY => $this->getLocator()->currency()->facade()->fromIsoCode(
                $storeTransfer->getDefaultCurrencyIsoCodeOrFail(),
            ),
            SalesOrderThresholdValueTransfer::THRESHOLD => static::THRESHOLD_ABOVE_ANY_CART_SUBTOTAL,
            SalesOrderThresholdValueTransfer::FEE => static::SALES_ORDER_THRESHOLD_FIXED_FEE,
            SalesOrderThresholdTypeTransfer::KEY => SalesOrderThresholdConfig::THRESHOLD_STRATEGY_KEY_SOFT_FIXED_FEE,
            SalesOrderThresholdTypeTransfer::THRESHOLD_GROUP => SalesOrderThresholdConfig::GROUP_SOFT,
            SalesOrderThresholdTransfer::LOCALIZED_MESSAGES => $this->buildSalesOrderThresholdMessages(),
        ]);

        return [
            'type' => SalesOrderThresholdConfig::THRESHOLD_STRATEGY_KEY_SOFT_FIXED_FEE,
            'threshold' => static::THRESHOLD_ABOVE_ANY_CART_SUBTOTAL,
            'fee' => static::SALES_ORDER_THRESHOLD_FIXED_FEE,
            'message' => static::SALES_ORDER_THRESHOLD_MESSAGE,
        ];
    }

    /**
     * A soft minimum threshold in the current store and currency that no arranged cart reaches,
     * so every cart with totals reports it.
     */
    public function arrangeSoftMinimumSalesOrderThreshold(): void
    {
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();

        $this->getSalesOrderThresholdHelper()->haveSalesOrderThreshold([
            SalesOrderThresholdTransfer::STORE => $storeTransfer,
            SalesOrderThresholdTransfer::CURRENCY => $this->getLocator()->currency()->facade()->fromIsoCode(
                $storeTransfer->getDefaultCurrencyIsoCodeOrFail(),
            ),
            SalesOrderThresholdValueTransfer::THRESHOLD => static::THRESHOLD_ABOVE_ANY_CART_SUBTOTAL,
            SalesOrderThresholdTypeTransfer::KEY => SalesOrderThresholdConfig::THRESHOLD_STRATEGY_KEY_SOFT,
            SalesOrderThresholdTypeTransfer::THRESHOLD_GROUP => SalesOrderThresholdConfig::GROUP_SOFT,
            SalesOrderThresholdTransfer::LOCALIZED_MESSAGES => $this->buildSalesOrderThresholdMessages(),
        ]);
    }

    /**
     * The cart reader translates the threshold message into the request locale and fails on a
     * missing translation, so every locale gets one.
     *
     * @return array<array<string, string>>
     */
    protected function buildSalesOrderThresholdMessages(): array
    {
        $localizedMessages = [];

        foreach ($this->getLocator()->locale()->facade()->getLocaleCollection() as $localeTransfer) {
            $localizedMessages[] = [
                SalesOrderThresholdLocalizedMessageTransfer::LOCALE_CODE => $localeTransfer->getLocaleNameOrFail(),
                SalesOrderThresholdLocalizedMessageTransfer::MESSAGE => static::SALES_ORDER_THRESHOLD_MESSAGE,
            ];
        }

        return $localizedMessages;
    }

    /**
     * A currency the current store accepts besides its default one, read from the store so the
     * fixture follows the store configuration.
     */
    public function getAlternativeCurrencyCodeOfCurrentStore(): string
    {
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();

        foreach ($storeTransfer->getAvailableCurrencyIsoCodes() as $currencyIsoCode) {
            if ($currencyIsoCode !== $storeTransfer->getDefaultCurrencyIsoCodeOrFail()) {
                return $currencyIsoCode;
            }
        }

        Assert::fail(sprintf('store %s accepts no currency besides its default one', $storeTransfer->getNameOrFail()));
    }

    /**
     * A guest cart only comes into existence with its first item, so an empty one is a guest cart
     * whose only item was removed again.
     *
     * @return string The guest cart uuid.
     */
    public function arrangeEmptyGuestCart(): string
    {
        [$cartUuid, $groupKey] = $this->arrangeGuestCartWithItem();

        $response = $this->deleteGuestCartItem($cartUuid, $groupKey);

        Assert::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode(), (string)$response->getContent());

        return $cartUuid;
    }

    /**
     * A cart holding one item whose product is priced in the default currency and in the given
     * one, so switching the cart to that currency keeps the item sellable.
     *
     * @return string The cart uuid.
     */
    public function arrangeCartWithItemPricedInCurrency(string $currencyIsoCode): string
    {
        $sku = $this->arrangeSellableProductPricedInCurrency($currencyIsoCode);
        $cartUuid = $this->arrangeCart();

        $response = $this->postCartItem($cartUuid, [
            RestCartItemsAttributesTransfer::SKU => $sku,
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return $cartUuid;
    }

    /**
     * The guest counterpart of {@see static::arrangeCartWithItemPricedInCurrency()}.
     *
     * @return string The guest cart uuid.
     */
    public function arrangeGuestCartWithItemPricedInCurrency(string $currencyIsoCode): string
    {
        $response = $this->postGuestCartItem([
            RestCartItemsAttributesTransfer::SKU => $this->arrangeSellableProductPricedInCurrency($currencyIsoCode),
            RestCartItemsAttributesTransfer::QUANTITY => static::QUANTITY_ONE,
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        return $this->readId($response);
    }

    /**
     * `PATCH /guest-carts/{uuid}` is not entity-tagged, so the update carries only the anonymous
     * customer header.
     *
     * @param array<string, mixed> $attributes
     */
    public function patchGuestCart(string $cartUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            sprintf('%s/%s', static::URI_GUEST_CARTS, $cartUuid),
            $this->encodeGuestCartBody($attributes, $cartUuid),
            $this->getAnonymousCustomerHeaders(),
        );
    }

    public function getGuestCart(string $cartUuid): Response
    {
        return $this->handleApiRequest(
            'GET',
            sprintf('%s/%s', static::URI_GUEST_CARTS, $cartUuid),
            null,
            $this->getAnonymousCustomerHeaders(),
        );
    }

    /**
     * The concrete price row of a sellable product already exists for the default currency, so
     * the second currency is priced on the abstract product, which the price resolution falls back
     * to per currency.
     */
    protected function arrangeSellableProductPricedInCurrency(string $currencyIsoCode): string
    {
        $productConcreteTransfer = $this->arrangeSellableProduct();

        $this->getPriceProductDataHelper()->havePriceProductAbstract($productConcreteTransfer->getFkProductAbstractOrFail(), [
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSku(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => static::PRODUCT_NET_AMOUNT,
                MoneyValueTransfer::GROSS_AMOUNT => static::PRODUCT_GROSS_AMOUNT,
                MoneyValueTransfer::CURRENCY => $this->getLocator()->currency()->facade()->fromIsoCode($currencyIsoCode),
            ],
        ]);

        return $productConcreteTransfer->getSkuOrFail();
    }

    protected function getSalesOrderThresholdHelper(): SalesOrderThresholdHelper
    {
        /** @var \SprykerTest\Zed\SalesOrderThreshold\Helper\SalesOrderThresholdHelper $salesOrderThresholdHelper */
        $salesOrderThresholdHelper = $this->getModule('\\' . SalesOrderThresholdHelper::class);

        return $salesOrderThresholdHelper;
    }
}
