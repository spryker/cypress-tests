/**
 * Cookie consent handling for smoke tests.
 *
 * Smoke tests run against real environments where a cookie consent banner may or may not be
 * enabled (and we don't always know which). The banner is an overlay that can cover the elements
 * the tests interact with, which makes `cy.click()` fail.
 *
 * Instead of conditionally waiting for the banner and clicking it away (slow and flaky, because it is
 * rendered asynchronously by a third-party script), we inject a stylesheet into every page the
 * application under test loads that hides the HubSpot cookie consent banner. This is:
 *  - a no-op on environments where no banner is enabled (the CSS rules just match nothing);
 *  - independent of when the banner appears, as CSS applies to elements added later as well;
 *  - not tied to any page object.
 *
 * Note: tests clear cookies between runs, so persisting a "consent given" cookie would not help.
 */

const STYLE_ELEMENT_ID = 'cypress-smoke-hide-cookie-consent';

/**
 * Root elements of the HubSpot cookie consent banner.
 */
const COOKIE_CONSENT_SELECTORS = [
  '#hs-eu-cookie-confirmation',
  '#hs-eu-cookie-confirmation-inner',
  '#hs-banner-parent',
];

const injectHidingStyles = (doc: Document): void => {
  if (doc.getElementById(STYLE_ELEMENT_ID)) {
    return;
  }

  const container = doc.head ?? doc.documentElement;
  if (!container) {
    return;
  }

  const style = doc.createElement('style');
  style.id = STYLE_ELEMENT_ID;
  style.textContent = `${COOKIE_CONSENT_SELECTORS.join(',\n')} {
  display: none !important;
  visibility: hidden !important;
  pointer-events: none !important;
}`;
  container.appendChild(style);
};

/**
 * Hides the HubSpot cookie consent banner on every page loaded during the current spec.
 * Call it once at the top level of a smoke spec file.
 */
export const hideCookieConsentBanners = (): void => {
  Cypress.on('window:before:load', (win: Cypress.AUTWindow): void => {
    win.addEventListener('DOMContentLoaded', () => injectHidingStyles(win.document));
  });

  // Fallback in case DOMContentLoaded was missed (e.g. the document was already parsed).
  Cypress.on('window:load', (win: Cypress.AUTWindow): void => {
    injectHidingStyles(win.document);
  });
};

/**
 * Hosts of the environments where the HubSpot cookie consent banner is known to be enabled.
 */
const COOKIE_CONSENT_ENABLED_HOSTS = ['www.b2b-marketplace-eu.demo-spryker.com'];

export const isCookieConsentExpected = (): boolean =>
  COOKIE_CONSENT_ENABLED_HOSTS.includes(new URL(Cypress.config('baseUrl') ?? '').hostname);

/**
 * Asserts that the HubSpot cookie consent banner is actually shown on the current page. Our hiding stylesheet is
 * removed first, so the banner is checked as a real visitor would see it.
 */
export const assertCookieConsentBannerIsShown = (): void => {
  cy.document().then((doc: Document): void => doc.getElementById(STYLE_ELEMENT_ID)?.remove());

  // The banner is rendered asynchronously by the HubSpot script, so give it some time to appear.
  cy.get('#hs-eu-cookie-confirmation', { timeout: 20000 }).should('be.visible');
  cy.get('#hs-eu-confirmation-button').should('be.visible');
};

/**
 * Accepts all cookies in the HubSpot cookie consent banner and checks that the choice is remembered in a cookie.
 */
export const acceptCookieConsent = (): void => {
  cy.get('#hs-eu-confirmation-button').click();

  cy.get('#hs-eu-cookie-confirmation').should('not.be.visible');
  cy.getCookie('__hs_cookie_cat_pref').should('exist');
};

/**
 * Asserts that the HubSpot cookie consent banner is not shown on the current page because consent was already given.
 * HubSpot reports the stored consent through its privacy consent listener once it has initialised, which tells us
 * the banner would already have been rendered if it was going to be.
 */
export const assertCookieConsentBannerIsNotShown = (): void => {
  cy.window()
    .then(
      { timeout: 20000 },
      (win: Cypress.AUTWindow & { _hsp?: unknown[] }) =>
        new Cypress.Promise<{ allowed: boolean }>((resolve) => {
          win._hsp = win._hsp ?? [];
          win._hsp.push(['addPrivacyConsentListener', resolve]);
        })
    )
    .its('allowed')
    .should('eq', true);

  cy.document().then((doc: Document): void => doc.getElementById(STYLE_ELEMENT_ID)?.remove());
  cy.get('#hs-eu-cookie-confirmation').should('not.exist');
};
