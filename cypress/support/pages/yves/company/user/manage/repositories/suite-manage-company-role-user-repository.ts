import { injectable } from 'inversify';
import { ManageCompanyRoleUserRepository } from '../manage-company-role-user-repository';

@injectable()
export class SuiteManageCompanyRoleUserRepository implements ManageCompanyRoleUserRepository {
  getUserUnassignButton = (idCompanyUser: number): Cypress.Chainable =>
    cy.get('body').find(`.role-user-table a[href*="user/unassign"][href*="id-company-user=${idCompanyUser}&"]`);
  getUserAssignButton = (idCompanyUser: number): Cypress.Chainable =>
    cy.get('body').find(`.role-user-table a[href*="user/assign"][href*="id-company-user=${idCompanyUser}&"]`);
}
