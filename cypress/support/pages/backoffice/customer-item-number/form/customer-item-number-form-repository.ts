export interface CustomerItemNumberFormRepository {
  getCompanySelect(): Cypress.Chainable;
  getBusinessUnitSelect(): Cypress.Chainable;
  getItemNumberInput(): Cypress.Chainable;
  getProductSelect(): Cypress.Chainable;
  getStatusSelect(): Cypress.Chainable;
  getSaveButton(): Cypress.Chainable;
  getSaveAndAddAnotherButton(): Cypress.Chainable;
  getReadOnlyRows(): Cypress.Chainable;
  getSuccessMessage(): Cypress.Chainable;
  getCompanySuggestUrl(): string;
  getBusinessUnitSuggestUrl(): string;
  getProductSuggestUrl(): string;
}
