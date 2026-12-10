<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\Helper;

use Codeception\Module;
use Generated\Shared\DataBuilder\ItemBuilder;
use Generated\Shared\DataBuilder\QuoteBuilder;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\QuoteRequestFilterTransfer;
use Generated\Shared\Transfer\QuoteRequestTransfer;
use Generated\Shared\Transfer\QuoteRequestVersionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\QuoteRequest\Business\QuoteRequestFacadeInterface;
use SprykerTest\Shared\Quote\Helper\PersistentQuoteHelper;
use SprykerTest\Shared\QuoteRequest\Helper\QuoteRequestHelper;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * The quote requests a storefront or agent scenario acts on, one method per lifecycle status.
 *
 * Only `draft` has a storefront endpoint that reaches it; the rest of the lifecycle is the
 * back-office half, which is why the later statuses are walked through the QuoteRequest facade
 * rather than over the API.
 *
 * A quote request needs a quote carrying at least one item - the Zed writer rejects an empty one -
 * and that quote needs a store, a currency and a price mode, because every write path recalculates
 * it through the Calculation facade.
 */
class QuoteRequestDataHelper extends Module
{
    use LocatorHelperTrait;

    protected const int QUOTE_ITEM_QUANTITY = 1;

    protected const int QUOTE_ITEM_UNIT_PRICE = 1;

    protected const string PRICE_MODE_GROSS = 'GROSS_MODE';

    protected const string CURRENCY_ISO_CODE = 'EUR';

    protected const string STORE_NAME = 'DE';

    /**
     * The initial status - the only one the update, cancel and send-to-user flows accept.
     *
     * @param array<string, mixed> $seed Overrides for the quote request itself, e.g. an expiry a
     *   contract test needs populated.
     */
    public function arrangeDraftQuoteRequest(CompanyUserTransfer $companyUserTransfer, array $seed = []): QuoteRequestTransfer
    {
        return $this->getQuoteRequestHelper()->haveQuoteRequest($seed + [
            QuoteRequestTransfer::COMPANY_USER => $companyUserTransfer,
            QuoteRequestTransfer::LATEST_VERSION => $this->getQuoteRequestHelper()->haveQuoteRequestVersion([
                QuoteRequestVersionTransfer::QUOTE => $this->buildQuoteWithSingleItem($companyUserTransfer->getCustomerOrFail()),
                QuoteRequestVersionTransfer::METADATA => [],
            ]),
        ]);
    }

    public function arrangeDraftQuoteRequestForProduct(CompanyUserTransfer $companyUserTransfer, string $sku): QuoteRequestTransfer
    {
        return $this->getQuoteRequestHelper()->haveQuoteRequest([
            QuoteRequestTransfer::COMPANY_USER => $companyUserTransfer,
            QuoteRequestTransfer::LATEST_VERSION => $this->getQuoteRequestHelper()->haveQuoteRequestVersion([
                QuoteRequestVersionTransfer::QUOTE => $this->buildQuoteWithSingleItem(
                    $companyUserTransfer->getCustomerOrFail(),
                    [ItemTransfer::SKU => $sku],
                ),
                QuoteRequestVersionTransfer::METADATA => [],
            ]),
        ]);
    }

    /**
     * The `waiting` status a quote request reaches once it has been sent to the back-office user.
     * Cancelling is still allowed there; updating and sending again are not.
     */
    public function arrangeWaitingQuoteRequest(CompanyUserTransfer $companyUserTransfer): QuoteRequestTransfer
    {
        $quoteRequestTransfer = $this->arrangeDraftQuoteRequest($companyUserTransfer);

        return $this->getQuoteRequestFacade()
            ->sendQuoteRequestToUser($this->buildQuoteRequestFilter($quoteRequestTransfer, $companyUserTransfer))
            ->getQuoteRequestOrFail();
    }

    /**
     * The `in-progress` status the back-office user's revision puts a quote request into. Nothing
     * on the storefront can cancel, revise, update or send from there.
     */
    public function arrangeInProgressQuoteRequest(CompanyUserTransfer $companyUserTransfer): QuoteRequestTransfer
    {
        $quoteRequestTransfer = $this->arrangeWaitingQuoteRequest($companyUserTransfer);

        return $this->getQuoteRequestFacade()
            ->reviseQuoteRequestForCompanyUser($this->buildQuoteRequestFilter($quoteRequestTransfer, $companyUserTransfer))
            ->getQuoteRequestOrFail();
    }

    public function arrangeInProgressQuoteRequestForProduct(CompanyUserTransfer $companyUserTransfer, string $sku): QuoteRequestTransfer
    {
        $quoteRequestFilterTransfer = $this->buildQuoteRequestFilter(
            $this->arrangeDraftQuoteRequestForProduct($companyUserTransfer, $sku),
            $companyUserTransfer,
        );
        $this->getQuoteRequestFacade()->sendQuoteRequestToUser($quoteRequestFilterTransfer);

        return $this->getQuoteRequestFacade()
            ->reviseQuoteRequestForCompanyUser($quoteRequestFilterTransfer)
            ->getQuoteRequestOrFail();
    }

    /**
     * The `ready` status, the only one the revise and convert-to-quote flows accept. No `validUntil`
     * is set; the sender treats an unset one as "never expires" and turns the latest version visible
     * itself.
     */
    public function arrangeReadyQuoteRequest(CompanyUserTransfer $companyUserTransfer): QuoteRequestTransfer
    {
        $quoteRequestTransfer = $this->arrangeInProgressQuoteRequest($companyUserTransfer);

        return $this->getQuoteRequestFacade()
            ->sendQuoteRequestToCompanyUser($this->buildQuoteRequestFilter($quoteRequestTransfer, $companyUserTransfer))
            ->getQuoteRequestOrFail();
    }

    /**
     * The terminal status no action accepts any more - the only way to reach it is to cancel, which
     * has no second storefront or agent endpoint that would take it further.
     */
    public function arrangeCanceledQuoteRequest(CompanyUserTransfer $companyUserTransfer): QuoteRequestTransfer
    {
        $quoteRequestTransfer = $this->arrangeDraftQuoteRequest($companyUserTransfer);

        return $this->getQuoteRequestFacade()
            ->cancelQuoteRequestForCompanyUser($this->buildQuoteRequestFilter($quoteRequestTransfer, $companyUserTransfer))
            ->getQuoteRequestOrFail();
    }

    /**
     * The cart a quote request is created from over the API: persisted, owned by the company user's
     * customer, and carrying the company-user identity the Zed creator reads back off it.
     */
    public function arrangePersistedCart(CompanyUserTransfer $companyUserTransfer): QuoteTransfer
    {
        $customerTransfer = (new CustomerTransfer())
            ->fromArray($companyUserTransfer->getCustomerOrFail()->toArray(), true)
            ->setCompanyUserTransfer($companyUserTransfer);

        return $this->getPersistentQuoteHelper()->havePersistentQuote(
            $this->buildQuoteSeed($customerTransfer) + [
                QuoteTransfer::CUSTOMER => $customerTransfer,
                QuoteTransfer::ITEMS => [(new ItemBuilder($this->buildQuoteItemSeed()))->build()],
            ],
        );
    }

    protected function buildQuoteRequestFilter(
        QuoteRequestTransfer $quoteRequestTransfer,
        CompanyUserTransfer $companyUserTransfer,
    ): QuoteRequestFilterTransfer {
        return (new QuoteRequestFilterTransfer())
            ->setQuoteRequestReference($quoteRequestTransfer->getQuoteRequestReference())
            ->setIdCompanyUser($companyUserTransfer->getIdCompanyUser());
    }

    /**
     * @param array<string, mixed> $itemSeed
     */
    protected function buildQuoteWithSingleItem(CustomerTransfer $customerTransfer, array $itemSeed = []): QuoteTransfer
    {
        return (new QuoteBuilder($this->buildQuoteSeed($customerTransfer)))
            ->withCustomer([CustomerTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReference()])
            ->withItem($itemSeed + $this->buildQuoteItemSeed())
            ->build();
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildQuoteSeed(CustomerTransfer $customerTransfer): array
    {
        return [
            QuoteTransfer::CUSTOMER_REFERENCE => $customerTransfer->getCustomerReference(),
            QuoteTransfer::PRICE_MODE => static::PRICE_MODE_GROSS,
            QuoteTransfer::CURRENCY => $this->getLocator()->currency()->facade()->fromIsoCode(static::CURRENCY_ISO_CODE),
            QuoteTransfer::STORE => $this->getLocator()->store()->facade()->getStoreByName(static::STORE_NAME),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildQuoteItemSeed(): array
    {
        return [
            ItemTransfer::QUANTITY => static::QUOTE_ITEM_QUANTITY,
            ItemTransfer::UNIT_PRICE => static::QUOTE_ITEM_UNIT_PRICE,
        ];
    }

    protected function getQuoteRequestFacade(): QuoteRequestFacadeInterface
    {
        return $this->getLocator()->quoteRequest()->facade();
    }

    protected function getQuoteRequestHelper(): QuoteRequestHelper
    {
        /** @var \SprykerTest\Shared\QuoteRequest\Helper\QuoteRequestHelper $quoteRequestHelper */
        $quoteRequestHelper = $this->getModule('\\' . QuoteRequestHelper::class);

        return $quoteRequestHelper;
    }

    protected function getPersistentQuoteHelper(): PersistentQuoteHelper
    {
        /** @var \SprykerTest\Shared\Quote\Helper\PersistentQuoteHelper $persistentQuoteHelper */
        $persistentQuoteHelper = $this->getModule('\\' . PersistentQuoteHelper::class);

        return $persistentQuoteHelper;
    }
}
