<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\Helper;

use Codeception\Module;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\MerchantProductTransfer;
use Generated\Shared\Transfer\MerchantTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\ProductOfferStockTransfer;
use Generated\Shared\Transfer\ProductOfferTransfer;
use Generated\Shared\Transfer\ProductOptionGroupTransfer;
use Generated\Shared\Transfer\ProductPackagingUnitAmountTransfer;
use Generated\Shared\Transfer\SpyProductMeasurementSalesUnitEntityTransfer;
use Generated\Shared\Transfer\SpyProductPackagingUnitEntityTransfer;
use Generated\Shared\Transfer\StockTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\ProductOfferStorage\Persistence\SpyProductOfferStorageQuery;
use Orm\Zed\ProductOptionStorage\Persistence\SpyProductAbstractOptionStorage;
use Orm\Zed\ProductOptionStorage\Persistence\SpyProductAbstractOptionStorageQuery;
use Orm\Zed\ProductStorage\Persistence\SpyProductConcreteStorage;
use Orm\Zed\ProductStorage\Persistence\SpyProductConcreteStorageQuery;
use PHPUnit\Framework\Assert;
use SprykerTest\Client\Storage\Helper\StorageHelper;
use SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper;
use SprykerTest\Shared\MerchantProduct\Helper\MerchantProductHelper;
use SprykerTest\Shared\ProductMeasurementUnit\Helper\ProductMeasurementUnitDataHelper;
use SprykerTest\Shared\ProductOfferStock\Helper\ProductOfferStockDataHelper;
use SprykerTest\Shared\ProductOption\Helper\ProductOptionGroupDataHelper;
use SprykerTest\Shared\Store\Helper\StoreDataHelperTrait;
use SprykerTest\Shared\Tax\Helper\TaxSetDataHelper;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\Merchant\Helper\MerchantHelper;
use SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper;
use SprykerTest\Zed\ProductPackagingUnit\Helper\ProductPackagingUnitHelper;
use SprykerTest\Zed\ProductPackagingUnit\Helper\ProductPackagingUnitTypeHelper;

/**
 * The products a cart item can be added *as* besides a plain SKU: a product one merchant sells, a
 * merchant's offer of a product, a product sold in a measurement unit and a product with an option.
 * Each arrangement also writes what the Glue-side cart-item expanders read out of storage, since
 * those expanders are what turns the request field into something Zed sees.
 */
class CartItemShapeDataHelper extends Module
{
    use LocatorHelperTrait;
    use StoreDataHelperTrait;

    /**
     * @uses \Spryker\Shared\ProductOffer\ProductOfferConfig::STATUS_APPROVED
     */
    protected const string PRODUCT_OFFER_STATUS_APPROVED = 'approved';

    protected const int PRODUCT_OPTION_NET_AMOUNT = 100;

    protected const int PRODUCT_OPTION_GROSS_AMOUNT = 120;

    /**
     * One sales unit equals one base unit, so any whole amount is valid for it.
     */
    protected const int SALES_UNIT_CONVERSION = 1;

    protected const int SALES_UNIT_PRECISION = 1;

    protected const int PACKAGING_UNIT_DEFAULT_AMOUNT = 1;

    /**
     * A merchant that sells the product outright; the cart accepts the item once the request
     * names that merchant.
     *
     * @return array{sku: string, merchantReference: string}
     */
    public function arrangeMerchantProduct(): array
    {
        $merchantTransfer = $this->haveApprovedMerchant();
        $productConcreteTransfer = $this->getCartsDataHelper()->arrangeSellableProduct();

        $this->getMerchantProductHelper()->haveMerchantProduct([
            MerchantProductTransfer::ID_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
            MerchantProductTransfer::ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
        ]);

        return [
            'sku' => $productConcreteTransfer->getSkuOrFail(),
            'merchantReference' => $merchantTransfer->getMerchantReferenceOrFail(),
        ];
    }

    /**
     * An approved merchant that exists but sells nothing, for a request that names the wrong one.
     */
    public function arrangeOtherMerchantReference(): string
    {
        return $this->haveApprovedMerchant()->getMerchantReferenceOrFail();
    }

    /**
     * An active, approved offer of a sellable product with its own stock in the current store,
     * published to storage so the Glue expander resolves its merchant. The item is priced off the
     * product, since the contract under test is the offer reference rather than the offer price.
     */
    public function arrangeSellableProductOffer(): ProductOfferTransfer
    {
        $merchantTransfer = $this->haveApprovedMerchant();
        $productConcreteTransfer = $this->getCartsDataHelper()->arrangeSellableProduct();
        $storeTransfer = $this->getStoreDataHelper()->getCurrentStore();

        $productOfferTransfer = $this->getProductOfferHelper()->haveProductOffer([
            ProductOfferTransfer::CONCRETE_SKU => $productConcreteTransfer->getSkuOrFail(),
            ProductOfferTransfer::ID_PRODUCT_CONCRETE => $productConcreteTransfer->getIdProductConcreteOrFail(),
            ProductOfferTransfer::FK_MERCHANT => $merchantTransfer->getIdMerchantOrFail(),
            ProductOfferTransfer::MERCHANT_REFERENCE => $merchantTransfer->getMerchantReferenceOrFail(),
            ProductOfferTransfer::IS_ACTIVE => true,
            ProductOfferTransfer::APPROVAL_STATUS => static::PRODUCT_OFFER_STATUS_APPROVED,
        ]);
        $this->getProductOfferHelper()->haveProductOfferStore($productOfferTransfer, $storeTransfer);

        $this->getProductOfferStockDataHelper()->haveProductOfferStock([
            ProductOfferStockTransfer::ID_PRODUCT_OFFER => $productOfferTransfer->getIdProductOfferOrFail(),
            ProductOfferStockTransfer::PRODUCT_OFFER_REFERENCE => $productOfferTransfer->getProductOfferReferenceOrFail(),
            ProductOfferStockTransfer::IS_NEVER_OUT_OF_STOCK => true,
            ProductOfferStockTransfer::STOCK => [
                StockTransfer::STORE_RELATION => [StoreRelationTransfer::ID_STORES => [$storeTransfer->getIdStoreOrFail()]],
            ],
        ]);

        $this->publishProductOffer($productOfferTransfer);

        return $productOfferTransfer;
    }

    /**
     * A sellable product whose abstract has a base unit and whose concrete is sold in one sales
     * unit of it, in the current store. The amount a `salesUnit` carries is only accepted for a
     * product in a packaging unit, so the product is also its own lead product in one.
     *
     * @return array{sku: string, idSalesUnit: int}
     */
    public function arrangeProductWithSalesUnit(): array
    {
        $productConcreteTransfer = $this->getCartsDataHelper()->arrangeSellableProduct();
        $productMeasurementUnitDataHelper = $this->getProductMeasurementUnitDataHelper();

        $idProductMeasurementUnit = $productMeasurementUnitDataHelper->haveProductMeasurementUnit()
            ->getIdProductMeasurementUnitOrFail();
        $idProductMeasurementBaseUnit = $productMeasurementUnitDataHelper->haveProductMeasurementBaseUnit(
            $productConcreteTransfer->getFkProductAbstractOrFail(),
            $idProductMeasurementUnit,
        )->getIdProductMeasurementBaseUnitOrFail();

        $salesUnitEntityTransfer = $productMeasurementUnitDataHelper->haveProductMeasurementSalesUnit(
            $productConcreteTransfer->getIdProductConcreteOrFail(),
            $idProductMeasurementUnit,
            $idProductMeasurementBaseUnit,
            [
                SpyProductMeasurementSalesUnitEntityTransfer::CONVERSION => static::SALES_UNIT_CONVERSION,
                SpyProductMeasurementSalesUnitEntityTransfer::PRECISION => static::SALES_UNIT_PRECISION,
                SpyProductMeasurementSalesUnitEntityTransfer::IS_DEFAULT => true,
                SpyProductMeasurementSalesUnitEntityTransfer::IS_DISPLAYED => true,
            ],
        );
        Assert::assertInstanceOf(SpyProductMeasurementSalesUnitEntityTransfer::class, $salesUnitEntityTransfer);

        $this->getProductPackagingUnitHelper()->haveProductPackagingUnit(
            [
                SpyProductPackagingUnitEntityTransfer::FK_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
                SpyProductPackagingUnitEntityTransfer::FK_LEAD_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
                SpyProductPackagingUnitEntityTransfer::FK_PRODUCT_PACKAGING_UNIT_TYPE => $this->getProductPackagingUnitTypeHelper()
                    ->haveProductPackagingUnitType()
                    ->getIdProductPackagingUnitTypeOrFail(),
            ],
            [
                ProductPackagingUnitAmountTransfer::IS_AMOUNT_VARIABLE => false,
                ProductPackagingUnitAmountTransfer::DEFAULT_AMOUNT => static::PACKAGING_UNIT_DEFAULT_AMOUNT,
            ],
        );

        return [
            'sku' => $productConcreteTransfer->getSkuOrFail(),
            'idSalesUnit' => $salesUnitEntityTransfer->getIdProductMeasurementSalesUnitOrFail(),
        ];
    }

    /**
     * A sellable product whose abstract carries one active option value priced in the current
     * store and currency, published to storage so the Glue expander resolves the option's sku.
     *
     * @return array{sku: string, optionValueSku: string, optionPrice: int}
     */
    public function arrangeProductWithOption(): array
    {
        return $this->arrangeOptionFor($this->getCartsDataHelper()->arrangeSellableProduct());
    }

    /**
     * @return array{sku: string, optionValueSku: string, optionPrice: int}
     */
    public function arrangeConfigurableProductWithOption(): array
    {
        $productConcreteTransfer = $this->getCartsDataHelper()->arrangeSellableProduct();
        $this->getProductConfigurationDataHelper()->publishProductConfigurationFor($productConcreteTransfer);

        return $this->arrangeOptionFor($productConcreteTransfer);
    }

    /**
     * @return array{sku: string, optionValueSku: string, optionPrice: int}
     */
    protected function arrangeOptionFor(ProductConcreteTransfer $productConcreteTransfer): array
    {
        $idProductAbstract = $productConcreteTransfer->getFkProductAbstractOrFail();

        $productOptionGroupTransfer = $this->getProductOptionGroupDataHelper()->haveProductOptionGroupWithValues(
            [
                ProductOptionGroupTransfer::FK_TAX_SET => $this->getTaxSetDataHelper()->haveTaxSet()->getIdTaxSetOrFail(),
                ProductOptionGroupTransfer::ACTIVE => true,
                ProductOptionGroupTransfer::PRODUCTS_TO_BE_ASSIGNED => [$idProductAbstract],
            ],
            [
                [
                    [],
                    [
                        [
                            ProductOptionGroupDataHelper::STORE_NAME => $this->getStoreDataHelper()->getCurrentStoreName(),
                            ProductOptionGroupDataHelper::CURRENCY_CODE => $this->getStoreDataHelper()->getCurrentCurrencyCode(),
                            MoneyValueTransfer::NET_AMOUNT => static::PRODUCT_OPTION_NET_AMOUNT,
                            MoneyValueTransfer::GROSS_AMOUNT => static::PRODUCT_OPTION_GROSS_AMOUNT,
                        ],
                    ],
                ],
            ],
        );

        /** @var \Generated\Shared\Transfer\ProductOptionValueTransfer $productOptionValueTransfer */
        $productOptionValueTransfer = $productOptionGroupTransfer->getProductOptionValues()->getIterator()->current();

        $this->publishProductConcrete($productConcreteTransfer);
        $this->publishProductAbstractOptions($idProductAbstract);

        return [
            'sku' => $productConcreteTransfer->getSkuOrFail(),
            'optionValueSku' => $productOptionValueTransfer->getSkuOrFail(),
            // The cart prices in gross mode, so the selected option answers the gross amount.
            'optionPrice' => static::PRODUCT_OPTION_GROSS_AMOUNT,
        ];
    }

    protected function haveApprovedMerchant(): MerchantTransfer
    {
        return $this->getMerchantHelper()->haveActiveMerchantWithStore([
            MerchantTransfer::STORE_RELATION => [
                StoreRelationTransfer::ID_STORES => [$this->getStoreDataHelper()->getCurrentStore()->getIdStoreOrFail()],
            ],
        ]);
    }

    /**
     * The offer is read back through `getMulti()`, which answers the raw JSON on Redis but the
     * already-decoded value on the in-memory double. Encoding the row twice hands the reader the
     * string it decodes itself, the same as in production.
     */
    protected function publishProductOffer(ProductOfferTransfer $productOfferTransfer): void
    {
        $this->getLocator()->productOfferStorage()->facade()->writeProductOfferStorageCollectionByProductOfferEvents([
            (new EventEntityTransfer())->setId($productOfferTransfer->getIdProductOfferOrFail()),
        ]);

        $productOfferStorageEntity = SpyProductOfferStorageQuery::create()
            ->filterByProductOfferReference($productOfferTransfer->getProductOfferReferenceOrFail())
            ->findOne();

        Assert::assertNotNull($productOfferStorageEntity, 'The product offer was not published.');

        $this->getStorageHelper()->mockStorageData(
            $productOfferStorageEntity->getKey(),
            (string)json_encode((string)json_encode($productOfferStorageEntity->getData())),
        );
    }

    protected function publishProductConcrete(ProductConcreteTransfer $productConcreteTransfer): void
    {
        $this->getLocator()->productStorage()->facade()->publishConcreteProducts([
            $productConcreteTransfer->getIdProductConcreteOrFail(),
        ]);

        $this->mirrorStorageEntities(
            SpyProductConcreteStorageQuery::create()
                ->filterByFkProduct($productConcreteTransfer->getIdProductConcreteOrFail())
                ->find()
                ->getData(),
            'product concrete',
        );
    }

    protected function publishProductAbstractOptions(int $idProductAbstract): void
    {
        $this->getLocator()->productOptionStorage()->facade()->publish([$idProductAbstract]);

        $this->mirrorStorageEntities(
            SpyProductAbstractOptionStorageQuery::create()
                ->filterByFkProductAbstract($idProductAbstract)
                ->find()
                ->getData(),
            'product abstract option',
        );
    }

    /**
     * The suite reads storage in memory rather than out of the storage tables, so every row the
     * publisher wrote - and each alias key it carries, which is how a mapping such as sku to id is
     * resolved - is handed to the in-memory storage.
     *
     * @param array<\Orm\Zed\ProductStorage\Persistence\SpyProductConcreteStorage|\Orm\Zed\ProductOptionStorage\Persistence\SpyProductAbstractOptionStorage> $storageEntities
     */
    protected function mirrorStorageEntities(array $storageEntities, string $description): void
    {
        Assert::assertNotEmpty($storageEntities, sprintf('The %s was not published.', $description));

        foreach ($storageEntities as $storageEntity) {
            $this->mirrorStorageEntity($storageEntity);
        }
    }

    protected function mirrorStorageEntity(SpyProductConcreteStorage|SpyProductAbstractOptionStorage $storageEntity): void
    {
        $this->getStorageHelper()->mockStorageData(
            $storageEntity->getKey(),
            (string)json_encode($storageEntity->getData()),
        );

        $aliasKeys = json_decode((string)$storageEntity->getAliasKeys(), true) ?? [];

        foreach ($aliasKeys as $aliasKey => $aliasValue) {
            $this->getStorageHelper()->mockStorageData((string)$aliasKey, (string)json_encode($aliasValue));
        }
    }

    protected function getProductConfigurationDataHelper(): ProductConfigurationDataHelper
    {
        /** @var \SprykerTest\Glue\ProductConfigurationsRestApi\Helper\ProductConfigurationDataHelper $productConfigurationDataHelper */
        $productConfigurationDataHelper = $this->getModule('\\' . ProductConfigurationDataHelper::class);

        return $productConfigurationDataHelper;
    }

    protected function getCartsDataHelper(): CartsDataHelper
    {
        /** @var \SprykerApiPlatformTest\Glue\Carts\Helper\CartsDataHelper $cartsDataHelper */
        $cartsDataHelper = $this->getModule('\\' . CartsDataHelper::class);

        return $cartsDataHelper;
    }

    protected function getStorageHelper(): StorageHelper
    {
        /** @var \SprykerTest\Client\Storage\Helper\StorageHelper $storageHelper */
        $storageHelper = $this->getModule('\\' . StorageHelper::class);

        return $storageHelper;
    }

    protected function getMerchantHelper(): MerchantHelper
    {
        /** @var \SprykerTest\Zed\Merchant\Helper\MerchantHelper $merchantHelper */
        $merchantHelper = $this->getModule('\\' . MerchantHelper::class);

        return $merchantHelper;
    }

    protected function getMerchantProductHelper(): MerchantProductHelper
    {
        /** @var \SprykerTest\Shared\MerchantProduct\Helper\MerchantProductHelper $merchantProductHelper */
        $merchantProductHelper = $this->getModule('\\' . MerchantProductHelper::class);

        return $merchantProductHelper;
    }

    protected function getProductOfferHelper(): ProductOfferHelper
    {
        /** @var \SprykerTest\Zed\ProductOffer\Helper\ProductOfferHelper $productOfferHelper */
        $productOfferHelper = $this->getModule('\\' . ProductOfferHelper::class);

        return $productOfferHelper;
    }

    protected function getProductOfferStockDataHelper(): ProductOfferStockDataHelper
    {
        /** @var \SprykerTest\Shared\ProductOfferStock\Helper\ProductOfferStockDataHelper $productOfferStockDataHelper */
        $productOfferStockDataHelper = $this->getModule('\\' . ProductOfferStockDataHelper::class);

        return $productOfferStockDataHelper;
    }

    protected function getProductMeasurementUnitDataHelper(): ProductMeasurementUnitDataHelper
    {
        /** @var \SprykerTest\Shared\ProductMeasurementUnit\Helper\ProductMeasurementUnitDataHelper $productMeasurementUnitDataHelper */
        $productMeasurementUnitDataHelper = $this->getModule('\\' . ProductMeasurementUnitDataHelper::class);

        return $productMeasurementUnitDataHelper;
    }

    protected function getProductOptionGroupDataHelper(): ProductOptionGroupDataHelper
    {
        /** @var \SprykerTest\Shared\ProductOption\Helper\ProductOptionGroupDataHelper $productOptionGroupDataHelper */
        $productOptionGroupDataHelper = $this->getModule('\\' . ProductOptionGroupDataHelper::class);

        return $productOptionGroupDataHelper;
    }

    protected function getProductPackagingUnitHelper(): ProductPackagingUnitHelper
    {
        /** @var \SprykerTest\Zed\ProductPackagingUnit\Helper\ProductPackagingUnitHelper $productPackagingUnitHelper */
        $productPackagingUnitHelper = $this->getModule('\\' . ProductPackagingUnitHelper::class);

        return $productPackagingUnitHelper;
    }

    protected function getProductPackagingUnitTypeHelper(): ProductPackagingUnitTypeHelper
    {
        /** @var \SprykerTest\Zed\ProductPackagingUnit\Helper\ProductPackagingUnitTypeHelper $productPackagingUnitTypeHelper */
        $productPackagingUnitTypeHelper = $this->getModule('\\' . ProductPackagingUnitTypeHelper::class);

        return $productPackagingUnitTypeHelper;
    }

    protected function getTaxSetDataHelper(): TaxSetDataHelper
    {
        /** @var \SprykerTest\Shared\Tax\Helper\TaxSetDataHelper $taxSetDataHelper */
        $taxSetDataHelper = $this->getModule('\\' . TaxSetDataHelper::class);

        return $taxSetDataHelper;
    }
}
