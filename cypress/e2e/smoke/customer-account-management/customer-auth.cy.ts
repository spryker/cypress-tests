import { container } from '@utils';
import { LoginPage, CustomerOverviewPage } from '@pages/yves';
import { CustomerAuthStaticFixtures } from '@interfaces/smoke';
import {
  acceptCookieConsent,
  assertCookieConsentBannerIsNotShown,
  assertCookieConsentBannerIsShown,
  hideCookieConsentBanners,
  isCookieConsentExpected,
} from '../support/cookie-consent';

hideCookieConsentBanners();

/**
 * Reminder: Use only static fixtures for smoke tests, don't use dynamic fixtures, cli commands.
 */
describe(
  'customer auth',
  { tags: ['@smoke', '@customer-account-management', 'customer-account-management', 'spryker-core'] },
  (): void => {
    const loginPage = container.get(LoginPage);
    const customerOverviewPage = container.get(CustomerOverviewPage);

    let staticFixtures: CustomerAuthStaticFixtures;

    before((): void => {
      staticFixtures = Cypress.env('staticFixtures');
    });

    it('customer should be able to login into storefront application', (): void => {
      loginPage.visit();
      loginPage.login({ email: staticFixtures.customer.email, password: staticFixtures.defaultPassword });

      customerOverviewPage.assertPageLocation();
    });

    // The cookie consent banner is enabled only on some environments, see COOKIE_CONSENT_ENABLED_HOSTS.
    (isCookieConsentExpected() ? it : it.skip)(
      'guest should see the cookie consent banner and not see it again after accepting cookies (public b2b-mp only)',
      (): void => {
        cy.clearCookies();
        loginPage.visit();

        assertCookieConsentBannerIsShown();
        acceptCookieConsent();

        cy.reload();
        assertCookieConsentBannerIsNotShown();
      }
    );
  }
);
