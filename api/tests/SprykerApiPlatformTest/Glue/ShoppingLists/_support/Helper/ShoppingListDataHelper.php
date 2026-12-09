<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ShoppingLists\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductConfigurationTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ShoppingListItemTransfer;
use Generated\Shared\Transfer\ShoppingListTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use PHPUnit\Framework\Assert;
use Spryker\Glue\ShoppingListsRestApi\ShoppingListsRestApiConfig;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use Spryker\Zed\Merchant\Dependency\MerchantEvents;
use Spryker\Zed\ProductStorage\Communication\Plugin\Event\Subscriber\ProductStorageEventSubscriber;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper;
use SprykerTest\Shared\ShoppingList\Helper\ShoppingListHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;
use SprykerTest\Zed\Publisher\Helper\PublishHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shopping lists and items a scenario arranges, and the requests it sends against them.
 */
class ShoppingListDataHelper extends Module
{
    use ApiRequestHelperTrait;
    use StoreDataHelperTrait;

    protected const string URI_SHOPPING_LIST_COLLECTION = '/shopping-lists';

    protected const string QUERY_PARAMETER_INCLUDE = 'include';

    protected const int ITEM_QUANTITY = 2;

    protected const string ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE = 'productConfigurationInstance';

    protected const string CONFIG_KEY_DISPLAY_DATA = 'displayData';

    protected const string CONFIG_KEY_CONFIGURATION = 'configuration';

    protected const string CONFIG_KEY_CONFIGURATOR_KEY = 'configuratorKey';

    protected const string CONFIG_KEY_IS_COMPLETE = 'isComplete';

    protected const string CONFIG_KEY_AVAILABLE_QUANTITY = 'availableQuantity';

    protected const string ITEM_CONFIGURATOR_KEY = 'DATE_TIME_CONFIGURATOR';

    protected const string BODY_EMPTY_JSON_OBJECT = '{}';

    protected const int ITEM_QUANTITY_AVAILABLE = 7;

    protected const string CONFIG_KEY_PRICES = 'prices';

    protected const string PRICE_KEY_PRICE_TYPE_NAME = 'priceTypeName';

    protected const string PRICE_KEY_NET_AMOUNT = 'netAmount';

    protected const string PRICE_KEY_GROSS_AMOUNT = 'grossAmount';

    protected const string PRICE_KEY_CURRENCY = 'currency';

    protected const string CURRENCY_KEY_CODE = 'code';

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const int CONFIGURATION_NET_AMOUNT = 1234;

    protected const int CONFIGURATION_GROSS_AMOUNT = 1500;

    protected const string CURRENCY_CODE = 'EUR';

    protected const string CURRENCY_KEY_NAME = 'name';

    protected const string CURRENCY_KEY_SYMBOL = 'symbol';

    protected const string CURRENCY_NAME = 'Euro';

    protected const string CURRENCY_SYMBOL = '€';

    public function haveShoppingListOwnedBy(CompanyUserTransfer $companyUserTransfer): ShoppingListTransfer
    {
        return $this->getShoppingListHelper()->haveShoppingList([
            ShoppingListTransfer::CUSTOMER_REFERENCE => $companyUserTransfer->getCustomerOrFail()->getCustomerReferenceOrFail(),
            ShoppingListTransfer::ID_COMPANY_USER => $companyUserTransfer->getIdCompanyUserOrFail(),
        ]);
    }

    public function haveAddableProductOffer(): ProductOfferTransfer
    {
        $this->getPublishHelper()->registerEventSubscribers([new ProductStorageEventSubscriber()]);
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [StoreRelationTransfer::ID_STORES => [$storeTransfer->getIdStoreOrFail()]],
        ]);
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct([ProductConcreteTransfer::IS_ACTIVE => true]);

        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::FK_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
        ]);
        $this->getProductOfferHelper()->haveProductOfferStore($productOfferTransfer, $storeTransfer);

        $this->getPublishHelper()->publishEntities(MerchantEvents::MERCHANT_PUBLISH, [$merchantTransfer->getIdMerchantOrFail()]);
        $this->getPublishHelper()->publishPendingEvents();

        return $productOfferTransfer;
    }

    public function haveAddableProductSku(): string
    {
        return $this->getProductDataHelper()->haveFullProduct([ProductConcreteTransfer::IS_ACTIVE => true])->getSkuOrFail();
    }

    protected function getShoppingListHelper(): ShoppingListHelper
    {
        /** @var \SprykerTest\Shared\ShoppingList\Helper\ShoppingListHelper $shoppingListHelper */
        $shoppingListHelper = $this->getModule('\\' . ShoppingListHelper::class);

        return $shoppingListHelper;
    }

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    /**
     * A published company user owning one shopping list, authenticated for the next request.
     */
    public function arrangeShoppingListForAuthenticatedCompanyUser(): ShoppingListTransfer
    {
        $companyUserTransfer = $this->getCompanyUserDataHelper()->haveCompanyUserForNewCustomer();
        $shoppingListTransfer = $this->haveShoppingListOwnedBy($companyUserTransfer);

        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($companyUserTransfer);

        return $shoppingListTransfer;
    }

    /**
     * A published company user owning one shopping list that holds one item, authenticated for the
     * next request.
     *
     * The item is added through the resource's own POST rather than
     * {@see \SprykerTest\Shared\ShoppingList\Helper\ShoppingListHelper::haveShoppingListItem()}:
     * adding an item queues a Messenger success message whose Zed translation plugin reads the
     * Spryker application container, and nothing has put one there until an application boots - so
     * the helper only works once some earlier request in the process has booted the kernel, which
     * makes it order-dependent. A request does the arrange without that dependency.
     *
     * @return array{\Generated\Shared\Transfer\ShoppingListTransfer, \Generated\Shared\Transfer\ShoppingListItemTransfer}
     */
    public function arrangeShoppingListWithItemForAuthenticatedCompanyUser(): array
    {
        $shoppingListTransfer = $this->arrangeShoppingListForAuthenticatedCompanyUser();
        $sku = $this->haveConfigurableProductSku();

        $response = $this->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [
            ShoppingListItemTransfer::SKU => $sku,
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
            static::ATTRIBUTE_PRODUCT_CONFIGURATION_INSTANCE => $this->buildProductConfigurationInstance(),
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        $shoppingListItemTransfer = (new ShoppingListItemTransfer())
            ->setUuid($this->readCreatedId($response))
            ->setSku($sku)
            ->setQuantity(static::ITEM_QUANTITY);

        return [$shoppingListTransfer, $shoppingListItemTransfer];
    }

    /**
     * @return array{\Generated\Shared\Transfer\ShoppingListTransfer, \Generated\Shared\Transfer\ShoppingListItemTransfer}
     */
    public function arrangeShoppingListWithProductOfferItemForAuthenticatedCompanyUser(): array
    {
        $shoppingListTransfer = $this->arrangeShoppingListForAuthenticatedCompanyUser();
        $productOfferTransfer = $this->haveAddableProductOffer();

        $response = $this->postShoppingListItem($shoppingListTransfer->getUuidOrFail(), [
            ShoppingListItemTransfer::SKU => $productOfferTransfer->getConcreteSkuOrFail(),
            ShoppingListItemTransfer::QUANTITY => static::ITEM_QUANTITY,
            ShoppingListItemTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
        ]);

        Assert::assertSame(Response::HTTP_CREATED, $response->getStatusCode(), (string)$response->getContent());

        $shoppingListItemTransfer = (new ShoppingListItemTransfer())
            ->setUuid($this->readCreatedId($response))
            ->setSku($productOfferTransfer->getConcreteSkuOrFail())
            ->setQuantity(static::ITEM_QUANTITY)
            ->setProductOfferReference($productOfferTransfer->getProductOfferReferenceOrFail())
            ->setMerchantReference($productOfferTransfer->getMerchantReferenceOrFail());

        return [$shoppingListTransfer, $shoppingListItemTransfer];
    }

    /**
     * A product that carries a configuration, so an item built on it round-trips the configuration
     * block the resource declares rather than answering it as absent.
     *
     * `haveFullProduct()` rather than `haveProduct()`: adding an item runs the pre-add checks, and
     * one of them rejects a product whose abstract carries no relation to the current store.
     */
    public function haveConfigurableProductSku(): string
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct([
            ProductConcreteTransfer::IS_ACTIVE => true,
        ]);

        $this->getProductConfigurationHelper()->haveProductConfigurationTransferPersisted([
            ProductConfigurationTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductConfigurationTransfer::CONFIGURATOR_KEY => static::ITEM_CONFIGURATOR_KEY,
        ]);

        return $productConcreteTransfer->getSkuOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildProductConfigurationInstance(): array
    {
        return [
            static::CONFIG_KEY_DISPLAY_DATA => static::BODY_EMPTY_JSON_OBJECT,
            static::CONFIG_KEY_CONFIGURATION => static::BODY_EMPTY_JSON_OBJECT,
            static::CONFIG_KEY_CONFIGURATOR_KEY => static::ITEM_CONFIGURATOR_KEY,
            static::CONFIG_KEY_IS_COMPLETE => true,
            static::CONFIG_KEY_AVAILABLE_QUANTITY => static::ITEM_QUANTITY_AVAILABLE,
            static::CONFIG_KEY_PRICES => [
                [
                    static::PRICE_KEY_PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
                    static::PRICE_KEY_NET_AMOUNT => static::CONFIGURATION_NET_AMOUNT,
                    static::PRICE_KEY_GROSS_AMOUNT => static::CONFIGURATION_GROSS_AMOUNT,
                    static::PRICE_KEY_CURRENCY => [
                        static::CURRENCY_KEY_CODE => static::CURRENCY_CODE,
                        static::CURRENCY_KEY_NAME => static::CURRENCY_NAME,
                        static::CURRENCY_KEY_SYMBOL => static::CURRENCY_SYMBOL,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string> $includes
     */
    public function getShoppingLists(array $includes = []): Response
    {
        return $this->handleApiRequest('GET', $this->appendIncludes(static::URI_SHOPPING_LIST_COLLECTION, $includes));
    }

    /**
     * @param array<string> $includes
     */
    public function getShoppingList(string $shoppingListUuid, array $includes = []): Response
    {
        return $this->handleApiRequest('GET', $this->appendIncludes($this->shoppingListUri($shoppingListUuid), $includes));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postShoppingList(array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_SHOPPING_LIST_COLLECTION,
            $this->encodeShoppingListBody($attributes),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchShoppingList(string $shoppingListUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->shoppingListUri($shoppingListUuid),
            $this->encodeShoppingListBody($attributes, $shoppingListUuid),
        );
    }

    public function deleteShoppingList(string $shoppingListUuid): Response
    {
        return $this->handleApiRequest('DELETE', $this->shoppingListUri($shoppingListUuid));
    }

    /**
     * @param array<string> $includes
     */
    public function getShoppingListItems(string $shoppingListUuid, array $includes = []): Response
    {
        return $this->handleApiRequest('GET', $this->appendIncludes($this->shoppingListItemCollectionUri($shoppingListUuid), $includes));
    }

    /**
     * @param array<string> $includes
     */
    public function getShoppingListItem(string $shoppingListUuid, string $itemUuid, array $includes = []): Response
    {
        return $this->handleApiRequest('GET', $this->appendIncludes($this->shoppingListItemUri($shoppingListUuid, $itemUuid), $includes));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postShoppingListItem(string $shoppingListUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            $this->shoppingListItemCollectionUri($shoppingListUuid),
            $this->encodeShoppingListItemBody($attributes),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchShoppingListItem(string $shoppingListUuid, string $itemUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->shoppingListItemUri($shoppingListUuid, $itemUuid),
            $this->encodeShoppingListItemBody($attributes, $itemUuid),
        );
    }

    public function deleteShoppingListItem(string $shoppingListUuid, string $itemUuid): Response
    {
        return $this->handleApiRequest('DELETE', $this->shoppingListItemUri($shoppingListUuid, $itemUuid));
    }

    protected function readCreatedId(Response $response): string
    {
        /** @var array{data: array{id: string}} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $document['data']['id'];
    }

    /**
     * The resource path a self-link ends with - the one thing about a self link a test asserts,
     * since the rest of the IRI is the router's RequestContext and so a harness artifact.
     */
    public function shoppingListPath(string $shoppingListUuid): string
    {
        return $this->shoppingListUri($shoppingListUuid);
    }

    /**
     * The nested resource path, for the same reason as {@see shoppingListPath()}.
     */
    public function shoppingListItemPath(string $shoppingListUuid, string $itemUuid): string
    {
        return $this->shoppingListItemUri($shoppingListUuid, $itemUuid);
    }

    /**
     * @param array<string> $includes
     */
    protected function appendIncludes(string $uri, array $includes): string
    {
        if ($includes === []) {
            return $uri;
        }

        return sprintf('%s?%s=%s', $uri, static::QUERY_PARAMETER_INCLUDE, implode(',', $includes));
    }

    protected function shoppingListUri(string $shoppingListUuid): string
    {
        return sprintf('%s/%s', static::URI_SHOPPING_LIST_COLLECTION, $shoppingListUuid);
    }

    protected function shoppingListItemCollectionUri(string $shoppingListUuid): string
    {
        return sprintf('%s/shopping-list-items', $this->shoppingListUri($shoppingListUuid));
    }

    protected function shoppingListItemUri(string $shoppingListUuid, string $itemUuid): string
    {
        return sprintf('%s/%s', $this->shoppingListItemCollectionUri($shoppingListUuid), $itemUuid);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function encodeShoppingListBody(array $attributes, ?string $uuid = null): string
    {
        return $this->encodeJsonApiBody(ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LISTS, $attributes, $uuid);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function encodeShoppingListItemBody(array $attributes, ?string $uuid = null): string
    {
        return $this->encodeJsonApiBody(ShoppingListsRestApiConfig::RESOURCE_SHOPPING_LIST_ITEMS, $attributes, $uuid);
    }

    protected function getCompanyUserDataHelper(): CompanyUserDataHelper
    {
        /** @var \SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper $companyUserDataHelper */
        $companyUserDataHelper = $this->getModule('\\' . CompanyUserDataHelper::class);

        return $companyUserDataHelper;
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
    }

    protected function getProductOfferHelper(): ProductOfferHelper
    {
        /** @var \SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper $productOfferHelper */
        $productOfferHelper = $this->getModule('\\' . ProductOfferHelper::class);

        return $productOfferHelper;
    }

    protected function getPublishHelper(): PublishHelper
    {
        /** @var \SprykerTest\Zed\Publisher\Helper\PublishHelper $publishHelper */
        $publishHelper = $this->getModule('\\' . PublishHelper::class);

        return $publishHelper;
    }

    protected function getProductConfigurationHelper(): ProductConfigurationHelper
    {
        /** @var \SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper $productConfigurationHelper */
        $productConfigurationHelper = $this->getModule('\\' . ProductConfigurationHelper::class);

        return $productConfigurationHelper;
    }
}
