<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Wishlists\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductConfigurationTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Spryker\Shared\ProductOffer\ProductOfferConfig;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Wishlist\Helper\WishlistApiTestHelper;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;

/**
 * The products a wishlist item is added as: a priced product that carries a configuration, and an
 * approved offer of a priced product by an active merchant.
 */
class WishlistItemDataHelper extends Module
{
    use StoreDataHelperTrait;

    public const string PRICE_TYPE_NAME = 'DEFAULT';

    public const int PRODUCT_NET_AMOUNT = 900;

    public const int PRODUCT_GROSS_AMOUNT = 1000;

    public const int CONFIGURATION_NET_AMOUNT = 1234;

    public const int CONFIGURATION_GROSS_AMOUNT = 1500;

    public const string CURRENCY_NAME = 'Euro';

    public const string CURRENCY_SYMBOL = '€';

    protected const string CONFIG_KEY_PRICES = 'prices';

    protected const string PRICE_KEY_PRICE_TYPE_NAME = 'priceTypeName';

    protected const string PRICE_KEY_NET_AMOUNT = 'netAmount';

    protected const string PRICE_KEY_GROSS_AMOUNT = 'grossAmount';

    protected const string PRICE_KEY_CURRENCY = 'currency';

    protected const string CURRENCY_KEY_CODE = 'code';

    protected const string CURRENCY_KEY_NAME = 'name';

    protected const string CURRENCY_KEY_SYMBOL = 'symbol';

    public function havePricedConfigurableProductSku(): string
    {
        $productConcreteTransfer = $this->havePricedProduct();

        $this->getProductConfigurationHelper()->haveProductConfigurationTransferPersisted([
            ProductConfigurationTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductConfigurationTransfer::CONFIGURATOR_KEY => WishlistApiTestHelper::CONFIGURATOR_KEY,
        ]);

        return $productConcreteTransfer->getSkuOrFail();
    }

    public function haveApprovedProductOffer(): ProductOfferTransfer
    {
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();
        $merchantTransfer = $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$storeTransfer->getIdStoreOrFail()],
            ],
        ]);
        $productConcreteTransfer = $this->havePricedProduct();

        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::FK_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => ProductOfferConfig::STATUS_APPROVED,
        ]);
        $this->getProductOfferHelper()->haveProductOfferStore($productOfferTransfer, $storeTransfer);

        return $productOfferTransfer;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildProductConfigurationInstance(): array
    {
        return [
            WishlistApiTestHelper::CONFIG_KEY_DISPLAY_DATA => WishlistApiTestHelper::BODY_EMPTY_JSON_OBJECT,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATION => WishlistApiTestHelper::BODY_EMPTY_JSON_OBJECT,
            WishlistApiTestHelper::CONFIG_KEY_CONFIGURATOR_KEY => WishlistApiTestHelper::CONFIGURATOR_KEY,
            WishlistApiTestHelper::CONFIG_KEY_IS_COMPLETE => true,
            WishlistApiTestHelper::CONFIG_KEY_AVAILABLE_QUANTITY => WishlistApiTestHelper::ITEM_QUANTITY_AVAILABLE,
            static::CONFIG_KEY_PRICES => [$this->buildConfigurationPrice()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildConfigurationPrice(): array
    {
        return [
            static::PRICE_KEY_PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            static::PRICE_KEY_NET_AMOUNT => static::CONFIGURATION_NET_AMOUNT,
            static::PRICE_KEY_GROSS_AMOUNT => static::CONFIGURATION_GROSS_AMOUNT,
            static::PRICE_KEY_CURRENCY => [
                static::CURRENCY_KEY_CODE => $this->getStoreDataHelper()->getCurrentCurrencyCode(),
                static::CURRENCY_KEY_NAME => static::CURRENCY_NAME,
                static::CURRENCY_KEY_SYMBOL => static::CURRENCY_SYMBOL,
            ],
        ];
    }

    protected function havePricedProduct(): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct([
            ProductConcreteTransfer::IS_ACTIVE => true,
        ]);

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

    protected function getProductDataHelper(): ProductDataHelper
    {
        /** @var \SprykerTest\Shared\Product\Helper\ProductDataHelper $productDataHelper */
        $productDataHelper = $this->getModule('\\' . ProductDataHelper::class);

        return $productDataHelper;
    }

    protected function getPriceProductDataHelper(): PriceProductDataHelper
    {
        /** @var \SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper $priceProductDataHelper */
        $priceProductDataHelper = $this->getModule('\\' . PriceProductDataHelper::class);

        return $priceProductDataHelper;
    }

    protected function getProductConfigurationHelper(): ProductConfigurationHelper
    {
        /** @var \SprykerTest\Shared\ProductConfiguration\Helper\ProductConfigurationHelper $productConfigurationHelper */
        $productConfigurationHelper = $this->getModule('\\' . ProductConfigurationHelper::class);

        return $productConfigurationHelper;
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
}
