<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\Helper;

use Codeception\Module;
use Generated\Shared\DataBuilder\ItemBuilder;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyRoleTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressCollectionTransfer;
use Generated\Shared\Transfer\CompanyUnitAddressTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\PermissionTransfer;
use Generated\Shared\Transfer\PriceProductTransfer;
use Generated\Shared\Transfer\ProductConcreteTransfer;
use Generated\Shared\Transfer\QuoteApprovalRequestTransfer;
use Generated\Shared\Transfer\QuoteApprovalTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\ShipmentMethodTransfer;
use Generated\Shared\Transfer\StockProductTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use Spryker\Client\QuoteApproval\Plugin\Permission\RequestQuoteApprovalPermissionPlugin;
use Spryker\Shared\QuoteApproval\QuoteApprovalConfig;
use Spryker\Zed\Permission\PermissionDependencyProvider;
use Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\ApproveQuotePermissionPlugin;
use Spryker\Zed\QuoteApproval\Communication\Plugin\Permission\PlaceOrderPermissionPlugin;
use SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper;
use SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelper;
use SprykerTest\Shared\PriceProduct\Helper\PriceProductDataHelper;
use SprykerTest\Shared\Product\Helper\ProductDataHelper;
use SprykerTest\Shared\Quote\Helper\PersistentQuoteHelper;
use SprykerTest\Shared\SharedCart\Helper\SharedCartHelper;
use SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelper;
use SprykerTest\Shared\Stock\Helper\StockDataHelper;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;
use SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper;
use SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper;

class QuoteApprovalsStorefrontApiHelper extends Module
{
    use DependencyHelperTrait;
    use LocatorHelperTrait;

    protected const string STORE_NAME = 'DE';

    protected const string CURRENCY_ISO_CODE = 'EUR';

    protected const string PRICE_MODE_GROSS = 'GROSS_MODE';

    protected const int QUOTE_ITEM_QUANTITY = 1;

    protected const int QUOTE_ITEM_UNIT_PRICE = 1;

    protected const string PRICE_TYPE_NAME = 'DEFAULT';

    protected const string READ_SHARED_CART_PERMISSION_KEY = 'ReadSharedCartPermissionPlugin';

    protected const string QUOTE_PERMISSION_GROUP_NAME_PREFIX = 'quote-approvals-read-only-';

    protected const string PAYMENT_PROVIDER_NAME = 'DummyPayment';

    protected const string PAYMENT_METHOD_NAME = 'invoice';

    /**
     * @var array<string, string|bool>
     */
    protected const array ADDRESS = [
        'salutation' => 'Mr',
        'firstName' => 'Kevin',
        'lastName' => 'Sidorov',
        'address1' => 'Julie-Wolfthorn-Strasse',
        'address2' => '1',
        'address3' => 'Floor 3',
        'zipCode' => '10115',
        'city' => 'Berlin',
        'iso2Code' => 'DE',
        'company' => 'Acme Corporation',
        'phone' => '4902890031',
        'email' => 'kevin.sidorov@example.com',
        'isDefaultBilling' => false,
        'isDefaultShipping' => false,
    ];

    public function arrangeBuyerAndApprover(int $approverLimit, ?int $buyerLimit = null): QuoteApprovalParticipants
    {
        $this->registerQuoteApprovalPermissionPlugins();

        $buyerCompanyUserTransfer = $this->getCompanyUserDataHelper()->haveUnpublishedCompanyUserForNewCustomer();
        $buyerPermissionTransfers = [$this->findPermission(RequestQuoteApprovalPermissionPlugin::KEY)];

        if ($buyerLimit !== null) {
            $buyerPermissionTransfers[] = $this->createLimitedPermission(PlaceOrderPermissionPlugin::KEY, $buyerLimit);
        }

        $this->assignRoleWithPermissions($buyerCompanyUserTransfer, $buyerPermissionTransfers);
        $this->getCompanyUserDataHelper()->publishCompanyUserToStorage($buyerCompanyUserTransfer);

        $approverCompanyUserTransfer = $this->haveColleagueOf($buyerCompanyUserTransfer);
        $this->assignRoleWithPermissions(
            $approverCompanyUserTransfer,
            [$this->createLimitedPermission(ApproveQuotePermissionPlugin::KEY, $approverLimit)],
        );

        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($buyerCompanyUserTransfer);

        return new QuoteApprovalParticipants($buyerCompanyUserTransfer, $approverCompanyUserTransfer);
    }

    public function arrangeBuyerWithoutRequestPermissionAndApprover(int $approverLimit): QuoteApprovalParticipants
    {
        $this->registerQuoteApprovalPermissionPlugins();

        $buyerCompanyUserTransfer = $this->getCompanyUserDataHelper()->haveUnpublishedCompanyUserForNewCustomer();
        $this->assignRoleWithPermissions($buyerCompanyUserTransfer, []);
        $this->getCompanyUserDataHelper()->publishCompanyUserToStorage($buyerCompanyUserTransfer);

        $approverCompanyUserTransfer = $this->haveColleagueOf($buyerCompanyUserTransfer);
        $this->assignRoleWithPermissions(
            $approverCompanyUserTransfer,
            [$this->createLimitedPermission(ApproveQuotePermissionPlugin::KEY, $approverLimit)],
        );

        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($buyerCompanyUserTransfer);

        return new QuoteApprovalParticipants($buyerCompanyUserTransfer, $approverCompanyUserTransfer);
    }

    public function arrangePersistedCart(CustomerTransfer $customerTransfer, ?int $grandTotal = null): QuoteTransfer
    {
        $grandTotal ??= static::QUOTE_ITEM_UNIT_PRICE;
        // Applying a shipment replaces the items through the cart, which drops an item without price or stock.
        $productConcreteTransfer = $this->arrangeSellableProduct($grandTotal);

        return $this->getPersistentQuoteHelper()->havePersistentQuote($this->buildQuoteSeed($customerTransfer, $grandTotal) + [
            QuoteTransfer::ITEMS => [(new ItemBuilder([
                ItemTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
                ItemTransfer::ABSTRACT_SKU => $productConcreteTransfer->getAbstractSkuOrFail(),
                ItemTransfer::ID => $productConcreteTransfer->getIdProductConcreteOrFail(),
                ItemTransfer::ID_PRODUCT_ABSTRACT => $productConcreteTransfer->getFkProductAbstractOrFail(),
                ItemTransfer::QUANTITY => static::QUOTE_ITEM_QUANTITY,
                ItemTransfer::UNIT_PRICE => $grandTotal,
                ItemTransfer::UNIT_GROSS_PRICE => $grandTotal,
                ItemTransfer::SUM_GROSS_PRICE => $grandTotal,
            ]))->build()],
        ]);
    }

    protected function arrangeSellableProduct(int $grossPrice): ProductConcreteTransfer
    {
        $productConcreteTransfer = $this->getProductDataHelper()->haveFullProduct();

        $this->getStockDataHelper()->haveProductInStockForStore(
            $this->getLocator()->store()->facade()->getStoreByName(static::STORE_NAME),
            [
                StockProductTransfer::SKU => $productConcreteTransfer->getSkuOrFail(),
                StockProductTransfer::IS_NEVER_OUT_OF_STOCK => true,
            ],
        );

        $this->getPriceProductDataHelper()->havePriceProduct([
            PriceProductTransfer::SKU_PRODUCT_ABSTRACT => $productConcreteTransfer->getAbstractSkuOrFail(),
            PriceProductTransfer::SKU_PRODUCT => $productConcreteTransfer->getSkuOrFail(),
            PriceProductTransfer::ID_PRODUCT => $productConcreteTransfer->getIdProductConcreteOrFail(),
            PriceProductTransfer::PRICE_TYPE_NAME => static::PRICE_TYPE_NAME,
            PriceProductTransfer::MONEY_VALUE => [
                MoneyValueTransfer::NET_AMOUNT => $grossPrice,
                MoneyValueTransfer::GROSS_AMOUNT => $grossPrice,
            ],
        ]);

        return $productConcreteTransfer;
    }

    public function arrangeEmptyPersistedCart(CustomerTransfer $customerTransfer): QuoteTransfer
    {
        return $this->getPersistentQuoteHelper()->havePersistentQuote($this->buildQuoteSeed($customerTransfer, 0));
    }

    public function arrangeCartSharedWithBuyer(QuoteApprovalParticipants $participants): QuoteTransfer
    {
        $quoteTransfer = $this->arrangePersistedCart($participants->getApprover()->getCustomerOrFail());

        $this->getSharedCartHelper()->haveQuoteCompanyUser(
            $participants->getBuyer(),
            $quoteTransfer,
            $this->getSharedCartHelper()->haveQuotePermissionGroup(
                uniqid(static::QUOTE_PERMISSION_GROUP_NAME_PREFIX, true),
                [static::READ_SHARED_CART_PERMISSION_KEY],
            ),
        );

        return $quoteTransfer;
    }

    /**
     * @return array<string, mixed>
     */
    public function arrangeCheckoutDataAttributes(): array
    {
        $shipmentMethodTransfer = $this->getShipmentMethodDataHelper()->haveShipmentMethod(
            [ShipmentMethodTransfer::IS_ACTIVE => true],
            [],
            ShipmentMethodDataHelper::DEFAULT_PRICE_LIST,
            [$this->getLocator()->store()->facade()->getStoreByName(static::STORE_NAME)->getIdStoreOrFail()],
        );

        return [
            'billingAddress' => static::ADDRESS,
            'shippingAddress' => static::ADDRESS,
            'shipment' => ['idShipmentMethod' => $shipmentMethodTransfer->getIdShipmentMethodOrFail()],
            'payments' => [['paymentProviderName' => static::PAYMENT_PROVIDER_NAME, 'paymentMethodName' => static::PAYMENT_METHOD_NAME]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function arrangeCheckoutDataAttributesReferencingAnAddress(string $addressKey, string $addressUuid): array
    {
        return [
            'billingAddress' => [$addressKey => $addressUuid],
            'shippingAddress' => [$addressKey => $addressUuid],
        ] + $this->arrangeCheckoutDataAttributes();
    }

    public function arrangeAddressOfCompanyBusinessUnit(CompanyUserTransfer $companyUserTransfer): CompanyUnitAddressTransfer
    {
        $companyUnitAddressTransfer = (new CompanyUnitAddressTransfer())->fromArray(
            $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddress([
                CompanyUnitAddressTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            ])->toArray(),
            true,
        );

        $this->getCompanyUnitAddressDataHelper()->haveCompanyUnitAddressToCompanyBusinessUnitRelation(
            (new CompanyBusinessUnitTransfer())
                ->setIdCompanyBusinessUnit($companyUserTransfer->getFkCompanyBusinessUnitOrFail())
                ->setAddressCollection((new CompanyUnitAddressCollectionTransfer())->addCompanyUnitAddress($companyUnitAddressTransfer)),
        );

        return $companyUnitAddressTransfer;
    }

    public function haveCartWaitingForApproval(QuoteApprovalParticipants $participants, int $grandTotal): QuoteTransfer
    {
        $quoteTransfer = $this->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail(), $grandTotal);

        $quoteApprovalResponseTransfer = $this->getLocator()->quoteApproval()->facade()->createQuoteApproval(
            (new QuoteApprovalRequestTransfer())
                ->setQuote($quoteTransfer)
                ->setApproverCompanyUserId($participants->getApprover()->getIdCompanyUserOrFail())
                ->setRequesterCompanyUserId($participants->getBuyer()->getIdCompanyUserOrFail()),
        );
        $this->assertTrue(
            $quoteApprovalResponseTransfer->getIsSuccessful(),
            sprintf('The approval of cart %s could not be requested.', $quoteTransfer->getUuidOrFail()),
        );

        return $this->reloadQuote($quoteTransfer);
    }

    public function haveApprovedCart(QuoteApprovalParticipants $participants, int $grandTotal): QuoteTransfer
    {
        $quoteTransfer = $this->haveCartWaitingForApproval($participants, $grandTotal);
        $this->approveAsApprover($participants, $quoteTransfer);

        return $this->reloadQuote($quoteTransfer);
    }

    public function approveAsApprover(QuoteApprovalParticipants $participants, QuoteTransfer $quoteTransfer): void
    {
        $quoteApprovalResponseTransfer = $this->getLocator()->quoteApproval()->facade()->approveQuoteApproval(
            (new QuoteApprovalRequestTransfer())
                ->setIdQuoteApproval($this->findWaitingQuoteApproval($this->reloadQuote($quoteTransfer))->getIdQuoteApprovalOrFail())
                ->setApproverCompanyUserId($participants->getApprover()->getIdCompanyUserOrFail()),
        );
        $this->assertTrue(
            $quoteApprovalResponseTransfer->getIsSuccessful(),
            sprintf('The approval of cart %s could not be approved.', $quoteTransfer->getUuidOrFail()),
        );
    }

    public function authenticateAsApprover(QuoteApprovalParticipants $participants): void
    {
        $this->getCompanyUserDataHelper()->publishCompanyUserToStorage($participants->getApprover());
        $this->getCompanyUserDataHelper()->authenticateAsCompanyUser($participants->getApprover());
    }

    public function reloadQuote(QuoteTransfer $quoteTransfer): QuoteTransfer
    {
        return $this->getLocator()->quote()->facade()
            ->findQuoteById($quoteTransfer->getIdQuoteOrFail())
            ->getQuoteTransferOrFail();
    }

    public function isQuoteApplicableForApprovalProcess(QuoteTransfer $quoteTransfer): bool
    {
        return $this->getLocator()->quoteApproval()->client()->isQuoteApplicableForApprovalProcess($quoteTransfer);
    }

    protected function findWaitingQuoteApproval(QuoteTransfer $quoteTransfer): QuoteApprovalTransfer
    {
        foreach ($quoteTransfer->getQuoteApprovals() as $quoteApprovalTransfer) {
            if ($quoteApprovalTransfer->getStatus() === QuoteApprovalConfig::STATUS_WAITING) {
                return $quoteApprovalTransfer;
            }
        }

        $this->fail(sprintf('Cart %s has no waiting approval.', $quoteTransfer->getUuidOrFail()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildQuoteSeed(CustomerTransfer $customerTransfer, int $grandTotal): array
    {
        return [
            QuoteTransfer::CUSTOMER => $customerTransfer,
            QuoteTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReferenceOrFail(),
            QuoteTransfer::PRICE_MODE => static::PRICE_MODE_GROSS,
            QuoteTransfer::CURRENCY => $this->getLocator()->currency()->facade()->fromIsoCode(static::CURRENCY_ISO_CODE),
            QuoteTransfer::STORE => $this->getLocator()->store()->facade()->getStoreByName(static::STORE_NAME),
            QuoteTransfer::TOTALS => [TotalsTransfer::SUBTOTAL => $grandTotal, TotalsTransfer::GRAND_TOTAL => $grandTotal],
            QuoteTransfer::EXPENSES => [],
        ];
    }

    public function arrangePersistedCartOfAnotherCompanyUser(): QuoteTransfer
    {
        $companyUserTransfer = $this->getCompanyUserDataHelper()->haveCompanyUserForNewCustomer();

        return $this->arrangePersistedCart($companyUserTransfer->getCustomerOrFail());
    }

    protected function registerQuoteApprovalPermissionPlugins(): void
    {
        $this->getDependencyHelper()->setDependency(PermissionDependencyProvider::PLUGINS_PERMISSION, [
            new PlaceOrderPermissionPlugin(),
            new ApproveQuotePermissionPlugin(),
            new RequestQuoteApprovalPermissionPlugin(),
        ]);
        $this->getLocator()->permission()->facade()->syncPermissionPlugins();
    }

    protected function findPermission(string $permissionKey): PermissionTransfer
    {
        $permissionTransfer = $this->getLocator()->permission()->facade()->findPermissionByKey($permissionKey);
        $this->assertNotNull($permissionTransfer, sprintf('Permission "%s" is not synced.', $permissionKey));

        return $permissionTransfer;
    }

    protected function createLimitedPermission(string $permissionKey, int $limit): PermissionTransfer
    {
        return $this->findPermission($permissionKey)->setConfiguration([
            ApproveQuotePermissionPlugin::FIELD_STORE_MULTI_CURRENCY => [
                static::STORE_NAME => [static::CURRENCY_ISO_CODE => $limit],
            ],
        ]);
    }

    protected function haveColleagueOf(CompanyUserTransfer $companyUserTransfer): CompanyUserTransfer
    {
        $customerTransfer = $this->getCustomerDataHelper()->haveCustomer();

        return $this->getCompanyUserHelper()->haveCompanyUser([
            CompanyUserTransfer::CUSTOMER => $customerTransfer,
            CompanyUserTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomerOrFail(),
            CompanyUserTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail(),
            CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyUserTransfer->getFkCompanyBusinessUnitOrFail(),
            CompanyUserTransfer::IS_ACTIVE => true,
        ])->setCustomer($customerTransfer);
    }

    /**
     * @param list<\Generated\Shared\Transfer\PermissionTransfer> $permissionTransfers
     */
    protected function assignRoleWithPermissions(CompanyUserTransfer $companyUserTransfer, array $permissionTransfers): void
    {
        $companyRoleTransfer = $this->getCompanyRoleHelper()->haveCompanyRoleWithPermissions(
            [CompanyRoleTransfer::FK_COMPANY => $companyUserTransfer->getFkCompanyOrFail()],
            $permissionTransfers,
        );
        $this->getCompanyRoleHelper()->assignCompanyRoles($companyUserTransfer, [$companyRoleTransfer]);
    }

    protected function getCompanyUserDataHelper(): CompanyUserDataHelper
    {
        /** @var \SprykerTest\Glue\CompanyUsersRestApi\Helper\CompanyUserDataHelper $companyUserDataHelper */
        $companyUserDataHelper = $this->getModule('\\' . CompanyUserDataHelper::class);

        return $companyUserDataHelper;
    }

    protected function getCompanyUserHelper(): CompanyUserHelper
    {
        /** @var \SprykerTest\Shared\CompanyUser\Helper\CompanyUserHelper $companyUserHelper */
        $companyUserHelper = $this->getModule('\\' . CompanyUserHelper::class);

        return $companyUserHelper;
    }

    protected function getCompanyRoleHelper(): CompanyRoleHelper
    {
        /** @var \SprykerTest\Zed\CompanyRole\Helper\CompanyRoleHelper $companyRoleHelper */
        $companyRoleHelper = $this->getModule('\\' . CompanyRoleHelper::class);

        return $companyRoleHelper;
    }

    protected function getCustomerDataHelper(): CustomerDataHelper
    {
        /** @var \SprykerTest\Shared\Customer\Helper\CustomerDataHelper $customerDataHelper */
        $customerDataHelper = $this->getModule('\\' . CustomerDataHelper::class);

        return $customerDataHelper;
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

    protected function getCompanyUnitAddressDataHelper(): CompanyUnitAddressDataHelper
    {
        /** @var \SprykerTest\Zed\CompanyUnitAddress\Helper\CompanyUnitAddressDataHelper $companyUnitAddressDataHelper */
        $companyUnitAddressDataHelper = $this->getModule('\\' . CompanyUnitAddressDataHelper::class);

        return $companyUnitAddressDataHelper;
    }

    protected function getSharedCartHelper(): SharedCartHelper
    {
        /** @var \SprykerTest\Shared\SharedCart\Helper\SharedCartHelper $sharedCartHelper */
        $sharedCartHelper = $this->getModule('\\' . SharedCartHelper::class);

        return $sharedCartHelper;
    }

    protected function getShipmentMethodDataHelper(): ShipmentMethodDataHelper
    {
        /** @var \SprykerTest\Shared\Shipment\Helper\ShipmentMethodDataHelper $shipmentMethodDataHelper */
        $shipmentMethodDataHelper = $this->getModule('\\' . ShipmentMethodDataHelper::class);

        return $shipmentMethodDataHelper;
    }

    protected function getPersistentQuoteHelper(): PersistentQuoteHelper
    {
        /** @var \SprykerTest\Shared\Quote\Helper\PersistentQuoteHelper $persistentQuoteHelper */
        $persistentQuoteHelper = $this->getModule('\\' . PersistentQuoteHelper::class);

        return $persistentQuoteHelper;
    }
}
