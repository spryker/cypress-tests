export interface CustomerItemNumberListRepository {
  getSuccessMessage(): Cypress.Chainable;
  getAddButton(): Cypress.Chainable;
  getEditButtonSelector(): string;
  getActivateButtonSelector(): string;
  getDeactivateButtonSelector(): string;
  getTableUrl(): string;
  getStatusChangeUrl(): string;
}
