import { container } from '@utils';
import {
  CustomerItemNumberManagementDynamicFixtures,
  CustomerItemNumberManagementStaticFixtures,
} from '@interfaces/backoffice';
import { CustomerItemNumberFormPage, CustomerItemNumberListPage } from '@pages/backoffice';
import { UserLoginScenario } from '@scenarios/backoffice';

describe(
  'customer item number management',
  {
    tags: [
      '@backoffice',
      '@customer-item-number',
      '@product-experience-management',
      'product-experience-management',
      'spryker-core-back-office',
      'spryker-core',
    ],
  },
  (): void => {
    if (!['suite', 'b2b-mp'].includes(Cypress.env('repositoryId'))) {
      it.skip('skipped because tests run only for suite and b2b-mp', () => {});

      return;
    }

    const customerItemNumberListPage = container.get(CustomerItemNumberListPage);
    const customerItemNumberFormPage = container.get(CustomerItemNumberFormPage);
    const userLoginScenario = container.get(UserLoginScenario);

    let staticFixtures: CustomerItemNumberManagementStaticFixtures;
    let dynamicFixtures: CustomerItemNumberManagementDynamicFixtures;

    before((): void => {
      ({ staticFixtures, dynamicFixtures } = Cypress.env());
    });

    beforeEach((): void => {
      userLoginScenario.execute({
        username: dynamicFixtures.rootUser.username,
        password: staticFixtures.defaultPassword,
      });
    });

    it('backoffice user should be able to add an item number for a product of a company', (): void => {
      customerItemNumberListPage.visit();
      customerItemNumberListPage.openCreatePage();

      customerItemNumberFormPage.selectCompany(dynamicFixtures.company.name);
      customerItemNumberFormPage.fillItemNumber(staticFixtures.itemNumberToCreate);
      customerItemNumberFormPage.selectProduct({
        sku: dynamicFixtures.productToCreate.sku,
        name: dynamicFixtures.productToCreate.localized_attributes[0].name,
      });
      const createAlias = customerItemNumberFormPage.save();

      // The form is only accepted when the controller answers with a redirect, so waiting for the response
      // keeps the save out of the message's timeout and tells a rejected form apart from a missing message.
      cy.wait(`@${createAlias}`).its('response.statusCode').should('eq', 302);
      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToCreate.sku)
        .should('contain', staticFixtures.itemNumberToCreate);
    });

    it('backoffice user should be able to change the item number of an existing record', (): void => {
      customerItemNumberListPage.visit();
      customerItemNumberListPage.openEditPage(dynamicFixtures.productToEdit.sku);

      customerItemNumberFormPage.fillItemNumber(staticFixtures.itemNumberAfterEdit);
      const editAlias = customerItemNumberFormPage.save();

      cy.wait(`@${editAlias}`).its('response.statusCode').should('eq', 302);
      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToEdit.sku)
        .should('contain', staticFixtures.itemNumberAfterEdit)
        .and('not.contain', dynamicFixtures.customerItemNumberToEdit.item_number);
    });

    it('backoffice user should be able to deactivate an item number and activate it again', (): void => {
      customerItemNumberListPage.visit();
      const deactivateAlias = customerItemNumberListPage.deactivate(dynamicFixtures.productToChangeStatus.sku);

      // A status change redirects to the list whether it succeeded or failed, so the status code says
      // nothing here and the wait is only there to let the server finish before the message is looked for.
      cy.wait(`@${deactivateAlias}`);
      customerItemNumberListPage.getSuccessMessage().should('be.visible');

      const activateAlias = customerItemNumberListPage.activate(dynamicFixtures.productToChangeStatus.sku);

      cy.wait(`@${activateAlias}`);
      customerItemNumberListPage.getSuccessMessage().should('be.visible');
    });
  }
);
