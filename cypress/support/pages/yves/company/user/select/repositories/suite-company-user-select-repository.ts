import { injectable } from 'inversify';
import { CompanyUserSelectRepository } from '../company-user-select-repository';

@injectable()
export class SuiteCompanyUserSelectRepository implements CompanyUserSelectRepository {
  selectBusinessUnit = (idCompanyUser: number): void => {
    cy.get('[data-qa="company-user-select-list"]').find(`button[data-value="${idCompanyUser}"]`).click();
  };
  getSubmitButton = (): Cypress.Chainable =>
    cy.get('form[name=company_user_account_selector_form]').find('[type="submit"]');
  getBusinessUnitOptions = (): Cypress.Chainable => cy.get('[data-qa="company-user-select-list"] button');
  // The top navigation names the business unit the customer is currently acting for.
  getActiveBusinessUnit = (): Cypress.Chainable =>
    cy.get('[data-qa="component navigation-top"] a[href*="/company/user/select"]');
}
