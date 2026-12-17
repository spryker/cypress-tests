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
