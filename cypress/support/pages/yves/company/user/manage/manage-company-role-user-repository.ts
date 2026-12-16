export interface ManageCompanyRoleUserRepository {
  /**
   * The company user id is matched with the separator that follows it, because `id-company-user=1`
   * is also a substring of the link of company user 10.
   */
  getUserUnassignButton(idCompanyUser: number): Cypress.Chainable;
  getUserAssignButton(idCompanyUser: number): Cypress.Chainable;
}
