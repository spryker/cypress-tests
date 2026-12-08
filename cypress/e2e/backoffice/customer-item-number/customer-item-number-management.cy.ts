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
      customerItemNumberFormPage.save();

      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToCreate.sku)
        .should('contain', staticFixtures.itemNumberToCreate)
        .and('contain', dynamicFixtures.company.name)
        .and('contain', staticFixtures.activeStatusLabel);
    });

    it('backoffice user should stay on an empty create page after saving with save and add another', (): void => {
      customerItemNumberFormPage.visit();

      customerItemNumberFormPage.selectCompany(dynamicFixtures.company.name);
      customerItemNumberFormPage.fillItemNumber(staticFixtures.itemNumberToCreateNext);
      customerItemNumberFormPage.selectProduct({
        sku: dynamicFixtures.productToCreateNext.sku,
        name: dynamicFixtures.productToCreateNext.localized_attributes[0].name,
      });
      customerItemNumberFormPage.saveAndAddAnother();

      customerItemNumberFormPage.getSuccessMessage().should('be.visible');
      cy.url().should('include', customerItemNumberFormPage.getCreatePageUrl());
      customerItemNumberFormPage.getItemNumberInput().should('have.value', '');
    });

    it('backoffice user should be able to change the item number of an existing record', (): void => {
      customerItemNumberListPage.visit();
      customerItemNumberListPage.openEditPage(dynamicFixtures.productToEdit.sku);

      customerItemNumberFormPage.getReadOnlyRows().should('contain', dynamicFixtures.company.name);
      customerItemNumberFormPage.fillItemNumber(staticFixtures.itemNumberAfterEdit);
      customerItemNumberFormPage.save();

      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToEdit.sku)
        .should('contain', staticFixtures.itemNumberAfterEdit)
        .and('not.contain', dynamicFixtures.customerItemNumberToEdit.item_number);
    });

    it('backoffice user should be able to deactivate an active item number', (): void => {
      customerItemNumberListPage.visit();
      customerItemNumberListPage.deactivate(dynamicFixtures.productToDeactivate.sku);

      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToDeactivate.sku)
        .should('contain', staticFixtures.inactiveStatusLabel);
    });

    it('backoffice user should be able to activate an inactive item number', (): void => {
      customerItemNumberListPage.visit();
      customerItemNumberListPage.activate(dynamicFixtures.productToActivate.sku);

      customerItemNumberListPage.getSuccessMessage().should('be.visible');
      customerItemNumberListPage
        .findRowByProductSku(dynamicFixtures.productToActivate.sku)
        .should('contain', staticFixtures.activeStatusLabel);
    });
  }
);
