import { injectable } from 'inversify';
import { CustomerItemNumberFormRepository } from '../customer-item-number-form-repository';

@injectable()
export class SuiteCustomerItemNumberFormRepository implements CustomerItemNumberFormRepository {
  getCompanySelect(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-company"]');
  }

  getBusinessUnitSelect(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-business-unit"]');
  }

  getItemNumberInput(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-item-number"]');
  }

  getProductSelect(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-product"]');
  }

  getStatusSelect(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-status"]');
  }

  getSaveButton(): Cypress.Chainable {
    return cy.get('[data-qa="submit-button"]');
  }

  getSaveAndAddAnotherButton(): Cypress.Chainable {
    return cy.get('[data-qa="submit-and-add-another-button"]');
  }

  getReadOnlyRows(): Cypress.Chainable {
    return cy.get('[data-qa="customer-item-number-read-only"]');
  }

  getSuccessMessage(): Cypress.Chainable {
    return cy.get('[data-qa="success-message"]');
  }

  getCompanySuggestUrl(): string {
    return '**/company-gui/suggest*';
  }

  getBusinessUnitSuggestUrl(): string {
    return '**/company-business-unit-gui/suggest*';
  }

  getProductSuggestUrl(): string {
    return '**/product-experience-management/suggest/product-concrete*';
  }
}
