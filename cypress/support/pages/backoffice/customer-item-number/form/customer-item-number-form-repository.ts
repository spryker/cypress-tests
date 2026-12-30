export interface CustomerItemNumberFormRepository {
  getCompanySelect(): Cypress.Chainable;
  getBusinessUnitSelect(): Cypress.Chainable;
  getItemNumberInput(): Cypress.Chainable;
  getProductSelect(): Cypress.Chainable;
  getStatusSelect(): Cypress.Chainable;
  getSaveButton(): Cypress.Chainable;
  getSaveUrl(): string;
  getCompanySuggestUrl(): string;
  getBusinessUnitSuggestUrl(): string;
  getProductSuggestUrl(): string;
}
