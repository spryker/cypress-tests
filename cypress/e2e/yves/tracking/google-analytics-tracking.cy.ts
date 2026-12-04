import { container, getPaymentMethodBasedOnEnv } from '@utils';
import { GoogleAnalyticsTrackingDynamicFixtures, GoogleAnalyticsTrackingStaticFixtures } from '@interfaces/yves';
import {
  CartPage,
  CatalogPage,
  GoogleAnalyticsEvent,
  GoogleAnalyticsItem,
  GoogleAnalyticsTraffic,
  ProductPage,
  TrackingPage,
} from '@pages/yves';
import { CheckoutScenario, CustomerLoginScenario, GoogleAnalyticsTrackingSetupScenario } from '@scenarios/yves';

// gtag sends the hits of a page in batches, a few seconds after the events.
const GOOGLE_ANALYTICS_HIT_TIMEOUT = 30000;
const VIEW_ITEM_EVENT = 'view_item';
const ADD_TO_CART_EVENT = 'add_to_cart';
const VIEW_ITEM_LIST_EVENT = 'view_item_list';
const SELECT_ITEM_EVENT = 'select_item';
const VIEW_CART_EVENT = 'view_cart';
const BEGIN_CHECKOUT_EVENT = 'begin_checkout';
const ADD_SHIPPING_INFO_EVENT = 'add_shipping_info';
const ADD_PAYMENT_INFO_EVENT = 'add_payment_info';
const PURCHASE_EVENT = 'purchase';
// GA4 sends text event parameters as `ep.<name>`, numbers as `epn.<name>` and the currency as `cu`.
const CURRENCY_PARAMETER = 'cu';
const VALUE_PARAMETER = 'epn.value';
const ITEM_LIST_ID_PARAMETER = 'ep.item_list_id';
const ITEM_LIST_NAME_PARAMETER = 'ep.item_list_name';
const SHIPPING_TIER_PARAMETER = 'ep.shipping_tier';
const PAYMENT_TYPE_PARAMETER = 'ep.payment_type';
const TRANSACTION_ID_PARAMETER = 'ep.transaction_id';
const FIRST_LIST_POSITION = '0';

describe('google analytics tracking', { tags: ['@yves', '@google-analytics', 'spryker-core'] }, (): void => {
  if (!['suite', 'b2b-mp'].includes(Cypress.env('repositoryId'))) {
    it.skip('skipped because the tracking tests run only for suite and b2b-mp', (): void => {});
    return;
  }

  const catalogPage = container.get(CatalogPage);
  const productPage = container.get(ProductPage);
  const cartPage = container.get(CartPage);
  const trackingPage = container.get(TrackingPage);
  const customerLoginScenario = container.get(CustomerLoginScenario);
  const checkoutScenario = container.get(CheckoutScenario);
  const googleAnalyticsTrackingSetupScenario = container.get(GoogleAnalyticsTrackingSetupScenario);

  let staticFixtures: GoogleAnalyticsTrackingStaticFixtures;
  let dynamicFixtures: GoogleAnalyticsTrackingDynamicFixtures;

  before((): void => {
    ({ staticFixtures, dynamicFixtures } = Cypress.env());

    setUpGoogleAnalyticsTracking();
  });

  // No consent is stored yet, so the pages of the clearing send no hits that a test could record.
  beforeEach((): void => {
    loginCustomer();
    cartPage.visit();
    cartPage.clearCartIfNotEmpty();
  });

  it('customer who has given no tracking consent should not be tracked, and gtag.js should not be loaded', (): void => {
    trackingPage.removeTrackingConsent();
    cartPage.visit();
    trackingPage.getGoogleAnalyticsAdapter().should('have.prop', 'isMounted', true);
    const traffic = trackingPage.recordGoogleAnalyticsTraffic();

    // Without consent gtag.js does not load, so only the adapter is waited for: once it is mounted, the orchestrator has
    // decided whether it may start.
    catalogPage.openProductPageFromSuggestions({ query: dynamicFixtures.product.sku });
    trackingPage.getGoogleAnalyticsAdapter().should('have.prop', 'isMounted', true);
    trackingPage.getGtagScript().should('not.exist');

    cy.location('pathname').then((productPagePath: string): void => {
      productPage.addToCartAndWaitForRequest();
      cartPage.visit();
      trackingPage.getGoogleAnalyticsAdapter().should('have.prop', 'isMounted', true);
      trackingPage.getGtagScript().should('not.exist');

      cy.then((): void => {
        expect(
          trackingPage.getRecordedEvents(traffic, ADD_TO_CART_EVENT),
          trackingPage.describeRecordedEvents(traffic)
        ).to.have.length(0);
        expect(
          trackingPage.getRecordedPageViews(traffic, productPagePath),
          trackingPage.describeRecordedEvents(traffic)
        ).to.have.length(0);
      });
    });
  });

  it('customer with statistics consent should be tracked from the category list to the cart', (): void => {
    const idCategoryNode = dynamicFixtures.category.category_node.id_category_node;
    const abstractSku = dynamicFixtures.product.abstract_sku;
    trackingPage.grantTrackingConsent([staticFixtures.statisticsConsentPurpose]);
    const traffic = trackingPage.recordGoogleAnalyticsTraffic();

    trackingPage.getCategoryUrl(idCategoryNode, staticFixtures.storefrontLanguage).then((categoryUrl: string) => {
      trackingPage.visitStorefrontPage(categoryUrl);
    });

    // The click leaves the page, so the list view is waited for before.
    cy.wrap(traffic, { timeout: GOOGLE_ANALYTICS_HIT_TIMEOUT }).should((recordedTraffic: GoogleAnalyticsTraffic) => {
      const listViews = trackingPage.getRecordedEvents(recordedTraffic, VIEW_ITEM_LIST_EVENT);

      expect(listViews, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length.greaterThan(0);
      expect(listViews[0].parameters[ITEM_LIST_ID_PARAMETER]).to.equal(
        `${staticFixtures.categoryListIdPrefix}${idCategoryNode}`
      );
      expect(listViews[0].parameters[ITEM_LIST_NAME_PARAMETER]).to.equal(dynamicFixtures.categoryAttributes.name);
      expect(listViews[0].items[0].index).to.equal(FIRST_LIST_POSITION);
    });

    trackingPage.openFirstItemListCard(staticFixtures.categoryListIdPrefix);
    trackingPage.waitForGoogleAnalyticsToLoad();

    // The product page sends the click; it is waited for before the page is left.
    cy.wrap(traffic, { timeout: GOOGLE_ANALYTICS_HIT_TIMEOUT }).should((recordedTraffic: GoogleAnalyticsTraffic) => {
      const listView = trackingPage.getRecordedEvents(recordedTraffic, VIEW_ITEM_LIST_EVENT)[0];
      const selectItems = trackingPage.getRecordedEvents(recordedTraffic, SELECT_ITEM_EVENT);

      expect(selectItems, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length(1);
      expect(selectItems[0].parameters[ITEM_LIST_ID_PARAMETER]).to.equal(listView.parameters[ITEM_LIST_ID_PARAMETER]);
      expect(selectItems[0].items).to.have.length(1);
      expect(selectItems[0].items[0].id).to.equal(listView.items[0].id);
      expect(selectItems[0].items[0].index).to.equal(FIRST_LIST_POSITION);
    });

    // The header search of the product page opened from the list sends no suggestion request in b2b-mp, so the product is
    // searched from the cart page, as in the other tests. The cart is still empty, so its page sends no view_cart.
    cartPage.visit();
    trackingPage.waitForGoogleAnalyticsToLoad();
    catalogPage.openProductPageFromSuggestions({ query: dynamicFixtures.product.sku });
    trackingPage.waitForGoogleAnalyticsToLoad();
    productPage.addToCartAndWaitForRequest();
    cartPage.visitAndWaitForCartItems();
    trackingPage.waitForGoogleAnalyticsToLoad();

    cy.wrap(traffic, { timeout: GOOGLE_ANALYTICS_HIT_TIMEOUT }).should((recordedTraffic: GoogleAnalyticsTraffic) => {
      // The product opened from the list sends its own view_item, so the events of the fixture product are picked. The
      // product page is shown again after the add, e.g. b2b-mp reloads it, so its view_item can be sent twice.
      const viewItems = trackingPage.getRecordedProductEvents(recordedTraffic, VIEW_ITEM_EVENT, abstractSku);
      const addToCarts = trackingPage.getRecordedProductEvents(recordedTraffic, ADD_TO_CART_EVENT, abstractSku);

      expect(viewItems, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length.greaterThan(0);
      expectProductEvent(viewItems[0]);
      expect(addToCarts, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length(1);
      expectProductEvent(addToCarts[0]);

      const viewCarts = trackingPage.getRecordedEvents(recordedTraffic, VIEW_CART_EVENT);

      expect(viewCarts, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length(1);
      expectProductEvent(viewCarts[0], Number(staticFixtures.productPriceAfterDiscounts));
    });
  });

  // Last: it leaves add_to_cart switched off, which the next run's setup switches on again.
  it('customer placing an order should be tracked with the checkout events and purchase, but not with add_to_cart when it is switched off in the Back Office', (): void => {
    setUpGoogleAnalyticsTracking([ADD_TO_CART_EVENT]);
    // The setup left the Back Office open.
    loginCustomer();
    trackingPage.grantTrackingConsent([staticFixtures.statisticsConsentPurpose]);
    const traffic = trackingPage.recordGoogleAnalyticsTraffic();

    // The page the clearing left may still be loading, so the product is searched from a cart page that has loaded.
    cartPage.visit();
    trackingPage.waitForGoogleAnalyticsToLoad();
    catalogPage.openProductPageFromSuggestions({ query: dynamicFixtures.product.sku });
    trackingPage.waitForGoogleAnalyticsToLoad();
    productPage.addToCartAndWaitForRequest();
    checkoutScenario.execute({
      idCustomerAddress: dynamicFixtures.address.id_customer_address,
      paymentMethod: getPaymentMethodBasedOnEnv(),
    });

    cy.wrap(traffic, { timeout: GOOGLE_ANALYTICS_HIT_TIMEOUT }).should((recordedTraffic: GoogleAnalyticsTraffic) => {
      [BEGIN_CHECKOUT_EVENT, ADD_SHIPPING_INFO_EVENT, ADD_PAYMENT_INFO_EVENT].forEach((eventName: string): void => {
        const events = trackingPage.getRecordedEvents(recordedTraffic, eventName);

        expect(events, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length(1);
        expectProductEvent(events[0], Number(staticFixtures.productPriceAfterDiscounts));
      });
      expect(
        trackingPage.getRecordedEvents(recordedTraffic, ADD_SHIPPING_INFO_EVENT)[0].parameters[SHIPPING_TIER_PARAMETER]
      ).to.equal(staticFixtures.shippingTier);
      expect(
        trackingPage.getRecordedEvents(recordedTraffic, ADD_PAYMENT_INFO_EVENT)[0].parameters[PAYMENT_TYPE_PARAMETER]
      ).to.equal(staticFixtures.paymentType);

      const purchases = trackingPage.getRecordedEvents(recordedTraffic, PURCHASE_EVENT);

      expect(purchases, trackingPage.describeRecordedEvents(recordedTraffic)).to.have.length(1);
      expectPurchaseEvent(purchases[0]);
      // The checkout events are sent after the add, so the add's hit would have been sent by now.
      expect(
        trackingPage.getRecordedEvents(recordedTraffic, ADD_TO_CART_EVENT),
        trackingPage.describeRecordedEvents(recordedTraffic)
      ).to.have.length(0);
    });
  });

  function loginCustomer(): void {
    cy.resetYvesCookies();
    customerLoginScenario.execute({
      email: dynamicFixtures.customer.email,
      password: staticFixtures.defaultPassword,
      withoutSession: true,
    });
  }

  // Every event is switched on except the given ones, and consent is required, whatever an earlier run left.
  function setUpGoogleAnalyticsTracking(disabledEvents: string[] = []): void {
    googleAnalyticsTrackingSetupScenario.execute({
      username: dynamicFixtures.rootUser.username,
      password: staticFixtures.defaultPassword,
      googleAnalyticsTab: staticFixtures.googleAnalyticsTab,
      measurementIdSetting: staticFixtures.measurementIdSetting,
      measurementId: staticFixtures.measurementId,
      eventSettings: staticFixtures.eventSettings,
      disabledEvents,
      trackingConsentTab: staticFixtures.trackingConsentTab,
      consentRequiredSetting: staticFixtures.consentRequiredSetting,
    });
  }

  // The product is reported by its abstract SKU, abstract name and brand, with the concrete SKU as a custom item parameter.
  function expectProductEvent(event: GoogleAnalyticsEvent, productPrice = Number(staticFixtures.productPrice)): void {
    expect(event.parameters[CURRENCY_PARAMETER], event.name).to.equal(staticFixtures.currency);
    expect(Number(event.parameters[VALUE_PARAMETER]), event.name).to.equal(productPrice);
    expectFixtureProductItem(event);
    expect(Number(event.items[0].price), event.name).to.equal(productPrice);
  }

  // The order is reported by its reference. Its price is paid without tax, as tax and shipping are reported on their own,
  // so the price depends on the tax set and is not checked.
  function expectPurchaseEvent(event: GoogleAnalyticsEvent): void {
    expect(event.parameters[TRANSACTION_ID_PARAMETER], event.name).to.not.be.empty;
    expect(event.parameters[CURRENCY_PARAMETER], event.name).to.equal(staticFixtures.currency);
    expectFixtureProductItem(event);
  }

  // The concrete product has a name of its own, so this also shows the concrete name is not sent. The fixture product has a
  // brand, but a single concrete product and no category, so it has no variant or category path to report.
  function expectFixtureProductItem(event: GoogleAnalyticsEvent): void {
    expect(event.items, event.name).to.have.length(1);

    const item: GoogleAnalyticsItem = event.items[0];

    expect(item.id, event.name).to.equal(dynamicFixtures.product.abstract_sku);
    expect(item.name, event.name).to.equal(dynamicFixtures.abstractLocalizedAttributes.name);
    expect(item.name, event.name).to.not.equal(dynamicFixtures.concreteLocalizedAttributes.name);
    expect(item.brand, event.name).to.equal(dynamicFixtures.abstractLocalizedAttributes.attributes.brand);
    expect(item.variant, event.name).to.be.empty;
    expect(item.categories, event.name).to.be.empty;
    expect(Number(item.quantity), event.name).to.equal(1);
    expect(item.customParameters[staticFixtures.concreteSkuParameter], event.name).to.equal(
      dynamicFixtures.product.sku
    );
  }
});
