import { REPOSITORIES, autoWired } from '@utils';
import { inject, injectable } from 'inversify';

import { BackofficePage } from '@pages/backoffice';
import { CustomerItemNumberListRepository } from './customer-item-number-list-repository';

@injectable()
@autoWired
export class CustomerItemNumberListPage extends BackofficePage {
  @inject(REPOSITORIES.CustomerItemNumberListRepository) private repository: CustomerItemNumberListRepository;

  protected PAGE_URL = '/product-experience-management/customer-item-number';

  getSuccessMessage = (): Cypress.Chainable => this.repository.getSuccessMessage();

  openCreatePage = (): void => {
    this.repository.getAddButton().click();
  };

  /**
   * The product of an item number is unique within a test run, while the number itself is not, so the sku is
   * what identifies the row the test arranged.
   */
  findRowByProductSku = (sku: string): Cypress.Chainable => {
    return this.find({
      searchQuery: sku,
      interceptTableUrl: this.repository.getTableUrl(),
      expectedCount: 1,
      expectedToSeeInTable: sku,
    }).then((getRow) => {
      if (!getRow) {
        return cy.wrap(null);
      }

      return getRow();
    });
  };

  openEditPage = (sku: string): void => {
    this.findRowByProductSku(sku).find(this.repository.getEditButtonSelector()).click();
  };

  activate = (sku: string): void => {
    this.findRowByProductSku(sku).find(this.repository.getActivateButtonSelector()).click();
  };

  deactivate = (sku: string): void => {
    this.findRowByProductSku(sku).find(this.repository.getDeactivateButtonSelector()).click();
  };
}
