import { injectable } from 'inversify';
import { CustomerItemNumberListRepository } from '../customer-item-number-list-repository';

@injectable()
export class SuiteCustomerItemNumberListRepository implements CustomerItemNumberListRepository {
  getSuccessMessage(): Cypress.Chainable {
    return cy.get('[data-qa="success-message"]');
  }

  getAddButton(): Cypress.Chainable {
    return cy.get('a[href^="/product-experience-management/customer-item-number/create"]');
  }

  getEditButtonSelector(): string {
    return 'a[href^="/product-experience-management/customer-item-number/edit"]';
  }

  // Activate and deactivate change a status, so the table posts them from a form that carries a CSRF token
  // instead of offering a link.
  getActivateButtonSelector(): string {
    return 'form[action^="/product-experience-management/customer-item-number/activate"] button';
  }

  getDeactivateButtonSelector(): string {
    return 'form[action^="/product-experience-management/customer-item-number/deactivate"] button';
  }

  getTableUrl(): string {
    return '**/customer-item-number/table**';
  }

  getStatusChangeUrl(): string {
    return '**/product-experience-management/customer-item-number/{activate,deactivate}*';
  }
}
