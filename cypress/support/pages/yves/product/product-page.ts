import { REPOSITORIES, autoWired } from '@utils';
import { inject, injectable } from 'inversify';

import { YvesPage } from '@pages/yves';
import { ProductRepository } from './product-repository';

const CONFIGURE_BUTTON_SELECTOR = '[data-qa="component configuration-form"] button';
const CONFIGURE_BUTTON_RELOAD_ATTEMPTS = 20;
const CONFIGURE_BUTTON_RELOAD_INTERVAL_MS = 3000;
const AVAILABILITY_WIDGET_SELECTOR = '[data-qa="component product-availability-widget"]';
const CLASSIC_B2B_OUT_OF_STOCK_ALERT_SELECTOR = '[data-qa="component product-configurator"] .text-alert';
const IN_STOCK_QUANTITY_PATTERN = /\d+(\.\d+)?\s+in stock/;
// A busy environment can take longer than the default timeouts to send and answer the request that adds the product.
const ADD_TO_CART_REQUEST_TIMEOUT_MS = 30000;

@injectable()
@autoWired
export class ProductPage extends YvesPage {
  @inject(REPOSITORIES.ProductRepository) private repository: ProductRepository;

  protected PAGE_URL = '';

  addToCart = (params?: AddToCartParams): void => {
    if (params?.quantity) {
      this.repository.getQuantityInput().invoke('val', params.quantity.toString());
    }

    this.repository.getAddToCartButton().click({ force: true });
  };

  // The next page visit would cancel the request that adds the product, so the request is waited for.
  addToCartAndWaitForRequest = (params?: AddToCartParams): void => {
    cy.intercept('POST', '**/cart/add/**').as('productPageCartAdd');
    this.addToCart(params);
    cy.wait('@productPageCartAdd', {
      requestTimeout: ADD_TO_CART_REQUEST_TIMEOUT_MS,
      responseTimeout: ADD_TO_CART_REQUEST_TIMEOUT_MS,
    });
  };

  getAddToCartSuccessMessage = (): string => {
    return this.repository.getAddToCartSuccessMessage();
  };

  getAddToCartButton = (): Cypress.Chainable => {
    return this.repository.getAddToCartButton();
  };

  selectSoldByProductOffer = (params: SelectSoldByProductOfferParams): void => {
    this.repository.getSoldByProductOfferRadios().then(($radios) => {
      const targetRadio = $radios.filter(`[value="${params.productOfferReference}"]`);
      if (targetRadio.length) {
        if (targetRadio.is(':checked')) {
          return;
        }

        cy.wrap(targetRadio).check(params.productOfferReference, { force: true });
        // eslint-disable-next-line spryker-cypress/no-assertions-in-page-objects -- Page-navigation guard: checking an offer reloads the page with the offer in the query string.
        cy.location('search').should('include', params.productOfferReference);
      } else {
        cy.url().then((currentUrl) => {
          cy.log('Fallback redirect to the product offer page');
          cy.visit(
            currentUrl +
              '?attribute[selected_merchant_reference_type]=product_offer_reference&attribute[selected_merchant_reference]=' +
              params.productOfferReference
          );
        });
      }
    });
  };

  createMerchantRelationRequest = (params: CreateMerchantRelationRequestParams): void => {
    this.repository
      .getSoldByProductOffers()
      .children()
      .each(($productOffer) => {
        if ($productOffer.find('input[type="radio"]').attr('value') === params.productOfferReference) {
          const $menu = $productOffer.find('details').has(this.repository.getMerchantRelationRequestLinkAttribute());

          if ($menu.length) {
            cy.wrap($menu).find('summary').click();
          }

          cy.wrap($productOffer).find(this.repository.getMerchantRelationRequestLinkAttribute()).click();
        }
      });
  };

  getSoldByProductOffers = (): Cypress.Chainable => {
    return this.repository.getSoldByProductOffers();
  };

  getProductOfferRadio(params: GetProductOfferRadioParams): Cypress.Chainable {
    return this.repository.getSoldByProductOfferRadios().filter(`[value="${params.productOfferReference}"]`);
  }

  getProductOfferPrice(params: GetProductOfferRadioParams): Cypress.Chainable {
    return this.getProductOfferRadio(params)
      .parent()
      .parent()
      .parent()
      .parent()
      .find('[data-qa="component volume-price"]');
  }

  getMerchantRelationRequestLinkAttribute = (): string => {
    return this.repository.getMerchantRelationRequestLinkAttribute();
  };

  getInputRadioSelector = (): string => {
    return this.repository.getInputRadioSelector();
  };

  getProductConfigurationStatus = (): Cypress.Chainable => {
    return this.repository.getProductConfigurationStatus();
  };

  configure = (): void => {
    this.repository.getConfigureButton().click();
  };

  // A freshly created product's configuration can still be propagating to storage, and until it
  // lands the detail page renders no configure button at all.
  reloadUntilConfigurable = (): void => {
    cy.url().then((productUrl: string) => {
      cy.reloadUntilFound(
        productUrl,
        CONFIGURE_BUTTON_SELECTOR,
        'body',
        CONFIGURE_BUTTON_RELOAD_ATTEMPTS,
        CONFIGURE_BUTTON_RELOAD_INTERVAL_MS
      );
    });
  };

  getProductConfigurator = (): Cypress.Chainable => {
    return this.repository.getProductConfigurator();
  };

  toggleProductComparisonList = (): void => {
    this.repository.getToggleComparisonListButton().click();
  };

  getAddToComparisonListSuccessMessage = (): string => {
    return this.repository.getAddToComparisonListSuccessMessage();
  };

  getRemoveFromComparisonListSuccessMessage = (): string => {
    return this.repository.getRemoveFromComparisonListSuccessMessage();
  };

  getAddToComparisonListLimitExceededErrorMessage = (): string => {
    return this.repository.getAddToComparisonListLimitExceededErrorMessage();
  };

  selectShipmentType(shipmentTypeName: string): void {
    this.repository.getShipmentTypeRadioButton(shipmentTypeName).click({ force: true });

    this.repository.getServicePointBlockLoader().should('not.be.visible');
  }

  selectServicePoint(servicePointName: string): void {
    this.repository.getSelectServicePointButton().first().click({ force: true });
    this.repository.getServicePointFinderResults?.().should('have.length.at.least', 1);
    this.repository.getServicePointSearchInput().clear({ force: true }).type(servicePointName, { force: true });
    this.repository.getServicePointListItem(servicePointName).first().click({ force: true });
  }

  selectAsset(): void {
    this.repository.getSelectAssetButton().click();
    this.repository.getAssetOptions().first().click();
  }

  getSelectedServicePointName(): Cypress.Chainable {
    return this.repository.getSelectedServicePointName();
  }

  getSspAssetNameBlock = (): Cypress.Chainable => this.repository.getSspAssetNameBlock();

  getAvailabilityStatusBlock = ($productOffer: Cypress.Chainable<JQuery<HTMLElement>>): Cypress.Chainable =>
    $productOffer.get('[data-qa="component status"]');

  getAttachmentsListSelector = (): string => this.repository.getAttachmentsListSelector();

  getAttachmentsList = (): Cypress.Chainable => this.repository.getAttachmentsList();

  getAttachmentItems = (): Cypress.Chainable => this.repository.getAttachmentItems();

  visitProductDetailPage = (params: VisitProductDetailPageParams): void => {
    cy.visit(params.url);
  };

  // The B2B and B2C themes dress the select up with select2, which covers the native one; the form submitter
  // still listens to the native select's change event.
  selectVariantAttribute = (params: SelectVariantAttributeParams): void => {
    this.repository.getVariantAttributeSelect(params.attributeKey).select(params.attributeValue, { force: true });
  };

  getVariantAttributeOptions = (attributeKey: string): Cypress.Chainable => {
    return this.repository.getVariantAttributeOptions(attributeKey);
  };

  getVariantAttributeSelect = (attributeKey: string): Cypress.Chainable => {
    return this.repository.getVariantAttributeSelect(attributeKey);
  };

  getSelectedVariantAttributeValue = (attributeKey: string): Cypress.Chainable => {
    return this.repository.getSelectedVariantAttributeInput(attributeKey).invoke('val');
  };

  getRelatedProductsCarousel = (): Cypress.Chainable => this.repository.getRelatedProductsCarousel();

  getRelatedProductsSection = (): Cypress.Chainable => cy.get(this.repository.getRelatedProductsSectionSelector());

  getProductDetailPrice = (): Cypress.Chainable => this.repository.getProductDetailPrice();

  getProductDetailOriginalPrice = (): Cypress.Chainable => this.repository.getProductDetailOriginalPrice();

  getAlternativeProductsSlider = (): Cypress.Chainable => this.repository.getAlternativeProductsSlider();

  setQuantity = (params: SetQuantityParams): void => {
    this.repository.setQuantity(params.quantity);
  };

  selectSalesUnit = (params: SelectSalesUnitParams): void => {
    this.repository.selectSalesUnit(params.salesUnitName);
  };

  getMeasurementUnitChoice = (): Cypress.Chainable => this.repository.getMeasurementUnitChoice();

  setAmount = (params: SetAmountParams): void => {
    this.repository.setAmount(params.amount);
  };

  getPackagingUnitChoice = (): Cypress.Chainable => this.repository.getPackagingUnitChoice();

  getBundleItems = (): Cypress.Chainable => this.repository.getBundleItems();

  getOutOfStockNotice = (): Cypress.Chainable => this.repository.getOutOfStockNotice();

  // A product in stock reads "Available" (never out of stock) or "<n> in stock". The classic B2B theme
  // renders no availability widget at all and only flags a product that cannot be bought.
  isShownAsAvailable = ($body: JQuery<HTMLElement>): boolean => {
    const text = $body.text();

    if (text.includes('Available') || IN_STOCK_QUANTITY_PATTERN.test(text)) {
      return true;
    }

    return (
      $body.find(AVAILABILITY_WIDGET_SELECTOR).length === 0 &&
      $body.find(CLASSIC_B2B_OUT_OF_STOCK_ALERT_SELECTOR).length === 0
    );
  };

  getAvailabilityNotificationEmailField = (): Cypress.Chainable =>
    this.repository.getAvailabilityNotificationEmailField();

  getAvailabilityNotificationUnsubscribeForm = (): Cypress.Chainable =>
    this.repository.getAvailabilityNotificationUnsubscribeForm();

  getFlashMessages = (): Cypress.Chainable => this.repository.getFlashMessages();

  subscribeToAvailabilityNotification = (params: SubscribeToAvailabilityNotificationParams): void => {
    this.repository.getAvailabilityNotificationEmailField().clear();
    this.repository.getAvailabilityNotificationEmailField().type(params.email);
    this.repository.getAvailabilityNotificationSubscribeForm().submit();
  };

  unsubscribeFromAvailabilityNotification = (): void => {
    this.repository.getAvailabilityNotificationUnsubscribeForm().submit();
  };
}

interface SelectSoldByProductOfferParams {
  productOfferReference: string;
}

interface CreateMerchantRelationRequestParams {
  productOfferReference: string;
}

interface AddToCartParams {
  quantity?: number;
}

interface GetProductOfferRadioParams {
  productOfferReference: string;
}

interface VisitProductDetailPageParams {
  url: string;
}

interface SubscribeToAvailabilityNotificationParams {
  email: string;
}

interface SetAmountParams {
  amount: number;
}

interface SelectSalesUnitParams {
  salesUnitName: string;
}

interface SetQuantityParams {
  quantity: number;
}

interface SelectVariantAttributeParams {
  attributeKey: string;
  attributeValue: string;
}
