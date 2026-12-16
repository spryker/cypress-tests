import { injectable } from 'inversify';

import { CheckoutAddressRepository } from '../checkout-address-repository';

// Leaving the cart can be held back while the storefront reports the checkout start, and the address page loads after it.
const ADDRESS_PAGE_TIMEOUT = 10000;

const AVAILABLE_SERVICE_POINT_SELECTOR = '[data-qa="available-service-point"]:visible';

@injectable()
export class B2bMpCheckoutAddressRepository implements CheckoutAddressRepository {
  // The single-shipment address form offers the service point through its own selector component;
  // the multi-shipment getters above are per address item and do not match here.
  getSelectServicePointButton = (): Cypress.Chainable =>
    cy.get('[data-qa="component service-point-selector"]').find('button');
  // With an active company user the shipping select is rendered with no id and named
  // checkout-full-addresses, so an id-based getter finds nothing. This class sits on the select
  // in both layouts, and is what a business unit address has to be picked through.
  getShippingAddressSelectElement = (): Cypress.Chainable => cy.get('.js-address__form-select-shippingAddress');
  getSelectShippingAddressField = (): Cypress.Chainable => {
    // Waits for the address page first: the step before may still be leaving its page, e.g. while a tracking event is sent.
    cy.get('#addressesForm_shippingAddress_id_customer_address, [name="checkout-full-addresses"]', {
      timeout: ADDRESS_PAGE_TIMEOUT,
    });

    return cy.get('body').then((body) => {
      if (body.find('#addressesForm_shippingAddress_id_customer_address').length === 1) {
        return cy.get('#addressesForm_shippingAddress_id_customer_address');
      }

      return cy.get('[name="checkout-full-addresses"]').first();
    });
  };
  getShippingAddressFirstNameField = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_shippingAddress_first_name');
  getShippingAddressLastNameField = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_shippingAddress_last_name');
  getShippingAddressAddress1Field = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_shippingAddress_address1');
  getShippingAddressAddress2Field = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_shippingAddress_address2');
  getShippingAddressZipCodeField = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_shippingAddress_zip_code');
  getShippingAddressCityField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_shippingAddress_city');
  getShippingAddressCompanyField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_shippingAddress_company');
  getShippingAddressPhoneField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_shippingAddress_phone');
  getShippingAddressBillingSameAsShippingCheckbox = (): Cypress.Chainable =>
    cy.get('#addressesForm_billingSameAsShipping input');
  getNextButton = (): Cypress.Chainable => cy.get('[data-qa="submit-button"]');
  getSelectBillingAddressField = (): Cypress.Chainable => {
    return cy.get('body').then((body) => {
      if (body.find('#addressesForm_billingAddress_id_customer_address').length === 1) {
        return cy.get('#addressesForm_billingAddress_id_customer_address');
      }

      return cy.get('[name="checkout-full-addresses"]').last();
    });
  };
  getBillingAddressFirstNameField = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_billingAddress_first_name');
  getBillingAddressLastNameField = (): Cypress.Chainable =>
    this.revealAndGet('#addressesForm_billingAddress_last_name');
  getBillingAddressAddress1Field = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_address1');
  getBillingAddressAddress2Field = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_address2');
  getBillingAddressZipCodeField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_zip_code');
  getBillingAddressCityField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_city');
  getBillingAddressCompanyField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_company');
  getBillingAddressPhoneField = (): Cypress.Chainable => this.revealAndGet('#addressesForm_billingAddress_phone');
  getMultiShipmentTriggerButton = (): Cypress.Chainable => cy.get('[data-qa="multiple-shipment-trigger-button"]');
  getMultiShipmentAddressItemElement = (): Cypress.Chainable =>
    cy.get('[data-qa="component address-item-form-field-list"]');
  getAddressItemFormFieldListElement = (): Cypress.Chainable =>
    cy.get('[data-qa="component address-item-form-field-list"]');
  getMultiShipmentAddressItemDeliveryRadio = ($addressItem: JQuery<HTMLElement>, index: number): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shipmentType_key [value="delivery"]`);
  getMultiShipmentAddressItemAddressField = ($addressItem: JQuery<HTMLElement>, index: number): Cypress.Chainable => {
    return cy.get('body').then((body) => {
      if (
        body.find(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_id_customer_address`).length === 1
      ) {
        return cy.get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_id_customer_address`);
      }

      return cy.get('[name="checkout-full-addresses"]').eq(index + 1);
    });
  };
  getMultiShipmentAddressItemAddressFirstNameField = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_first_name`);
  getMultiShipmentAddressItemAddressLastNameField = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_last_name`);
  getMultiShipmentAddressItemAddressAddress1Field = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_address1`);
  getMultiShipmentAddressItemAddressAddress2Field = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_address2`);
  getMultiShipmentAddressItemAddressCityField = ($addressItem: JQuery<HTMLElement>, index: number): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_city`);
  getMultiShipmentAddressItemAddressZipCodeField = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_zip_code`);
  getMultiShipmentAddressItemAddressCompanyField = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_company`);
  getMultiShipmentAddressItemAddressPhoneField = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): Cypress.Chainable =>
    cy.wrap($addressItem).get(`#addressesForm_multiShippingAddresses_${index}_shippingAddress_phone`);
  getShipmentTypeRadio = (shipmentType: string): Cypress.Chainable =>
    cy.get(`[data-qa="shipment-type-radio"][value="${shipmentType}"]`);
  getMultiShipmentAddressItemServicePointUuidValue = (
    $addressItem: JQuery<HTMLElement>,
    index: number
  ): string | undefined =>
    ($addressItem.find(`#addressesForm_multiShippingAddresses_${index}_servicePoint_uuid`).val() as
      | string
      | undefined) || undefined;

  getMultiShipmentAddressItemShipmentTypeRadio = (index: number, shipmentTypeKey: string): Cypress.Chainable =>
    cy.get(`#addressesForm_multiShippingAddresses_${index}_shipmentType_key [value="${shipmentTypeKey}"]`);

  getMultiShipmentAddressItemSelectServicePointButton = ($addressItem: JQuery<HTMLElement>): Cypress.Chainable =>
    cy.wrap($addressItem).find('[data-qa="service-point-selector"] button');

  getServicePointFinderInput = (): Cypress.Chainable =>
    cy.get('[data-qa="ssp-service-point-finder-input"] input:visible');

  getServicePointFinderListItem = (servicePointName: string): Cypress.Chainable =>
    cy.get(AVAILABLE_SERVICE_POINT_SELECTOR).filter((_, el) => this.isServicePointNamed(el, servicePointName));

  getAvailableServicePointListItems = ($body: JQuery<HTMLElement>, servicePointName: string): JQuery<HTMLElement> =>
    $body.find(AVAILABLE_SERVICE_POINT_SELECTOR).filter((_, el) => this.isServicePointNamed(el, servicePointName));

  private isServicePointNamed = (el: HTMLElement, servicePointName: string): boolean =>
    Cypress.$(el).closest('.service-point').find('.service-point__name').text().trim() === servicePointName;

  getMultiShipmentAddressItemServicePointUuidInput = (index: number): Cypress.Chainable =>
    cy.get(`#addressesForm_multiShippingAddresses_${index}_servicePoint_uuid`);

  private revealAndGet = (selector: string): Cypress.Chainable =>
    cy.get(selector).then(($el) => {
      $el.parents('.is-hidden').removeClass('is-hidden');

      return $el;
    });
  getSameAddressForAllItemsCheckboxSelector = (): string => 'input[name$="[isSingleAddressPerShipmentType]"]';
  // The self-service portal nests the item forms in one block per shipment type, so the list's children are those
  // blocks; every theme wraps each item form in its own wrapper.
  getMultiShipmentAddressItemsWithOwnAddress = (): Cypress.Chainable =>
    cy.get('[data-qa="component address-item-form-field-list"] .address-item-form-field-list__wrapper');
}
