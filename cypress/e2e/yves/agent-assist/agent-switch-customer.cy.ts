import { container } from '@utils';
import { AgentSwitchCustomerDynamicFixtures, AgentSwitchCustomerStaticFixtures } from '@interfaces/yves';
import { AgentControlBarPage } from '@pages/yves';
import { ImpersonateCustomerScenario } from '@scenarios/yves';

describe(
  'agent switch customer',
  {
    tags: ['@yves', '@agent-assist', 'agent-assist', 'customer-account-management', 'spryker-core'],
  },
  (): void => {
    if (Cypress.env('repositoryId') !== 'b2b-mp') {
      it.skip('skipped because only the B2B marketplace agent control names the customers in its switch confirmation', () => {});
      return;
    }

    const agentControlBarPage = container.get(AgentControlBarPage);
    const impersonateCustomerScenario = container.get(ImpersonateCustomerScenario);

    let staticFixtures: AgentSwitchCustomerStaticFixtures;
    let dynamicFixtures: AgentSwitchCustomerDynamicFixtures;

    before((): void => {
      ({ dynamicFixtures, staticFixtures } = Cypress.env());
    });

    it('given an agent assisting a customer whose name contains markup when the agent picks another customer then the confirmation shows the name as text', (): void => {
      // Arrange
      impersonateCustomerScenario.execute({
        agentUsername: dynamicFixtures.agentUser.username,
        agentPassword: staticFixtures.defaultPassword,
        customerEmail: dynamicFixtures.markupCustomer.email,
      });

      // Act
      agentControlBarPage.pickCustomerToSwitchTo(dynamicFixtures.targetCustomer.email);

      // Assert
      agentControlBarPage
        .getSwitchCustomerMessage()
        .should(
          'contain.text',
          `${dynamicFixtures.markupCustomer.first_name} ${dynamicFixtures.markupCustomer.last_name}`
        );
    });
  }
);
