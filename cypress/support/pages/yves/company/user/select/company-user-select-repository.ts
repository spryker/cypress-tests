export interface CompanyUserSelectRepository {
  selectBusinessUnit(idCompanyUser: number): void;
  getSubmitButton(): Cypress.Chainable;
  getBusinessUnitOptions(): Cypress.Chainable;
  getActiveBusinessUnit(): Cypress.Chainable;
}
