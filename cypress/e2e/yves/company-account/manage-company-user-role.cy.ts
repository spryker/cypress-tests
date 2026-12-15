import { container } from '@utils';
import { ManageCompanyRoleUserPage } from '@pages/yves';
import { CompanyRoleDynamicFixtures, CompanyRoleStaticFixtures } from '@interfaces/yves';
import { CustomerLoginScenario } from '@scenarios/yves';

describe(
  'manage company user',
  {
    tags: [
      '@yves',
      '@company-account',
      '@company-user-role',
      'company-account',
      'customer-account-management',
      'customer-access',
      'spryker-core',
      'acl',
    ],
  },
  (): void => {
    if (['b2c', 'b2c-mp'].includes(Cypress.env('repositoryId'))) {
      it.skip('skipped because tests run only for suite and b2b and b2b-mp', () => {});
      return;
    }
    const customerLoginScenario = container.get(CustomerLoginScenario);
    const manageCompanyRoleUserPage = container.get(ManageCompanyRoleUserPage);

    let dynamicFixtures: CompanyRoleDynamicFixtures;
    let staticFixtures: CompanyRoleStaticFixtures;

    before((): void => {
      ({ staticFixtures, dynamicFixtures } = Cypress.env());
    });

    beforeEach((): void => {
      customerLoginScenario.execute({
        email: dynamicFixtures.customer.email,
        password: staticFixtures.defaultPassword,
        withoutSession: true,
      });

      manageCompanyRoleUserPage.visit({}, dynamicFixtures.companyRole.id_company_role);
    });

    it('customer should be able to assign a user to a company role', (): void => {
      // The company role carries the permission the acting customer needs to assign anyone at all,
      // so the test drives the OTHER company user of the company. Unassigning the acting customer
      // takes that permission away and the assign that follows is answered with 403.
      const idCompanyUser = dynamicFixtures.companyUser.id_company_user;

      manageCompanyRoleUserPage.unassignUser(idCompanyUser);
      manageCompanyRoleUserPage.assignUser(idCompanyUser);
      manageCompanyRoleUserPage.getUserUnassignButton(idCompanyUser).should('be.visible');
    });

    it('customer should be unable to unassign a company role without a CSRF token', (): void => {
      manageCompanyRoleUserPage
        .requestUnassignUrl(dynamicFixtures.companyRole.id_company_role, dynamicFixtures.companyUser.id_company_user)
        .then(() => {
          cy.url().should('include', 'error-page/403');
        });
    });
  }
);
