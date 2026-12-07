export interface SspDashboardManagementRepository {
  getUserInfoBlock(): Cypress.Chainable;
  getUserInfoBlockWelcome(): Cypress.Chainable;
  getWelcomeBlock(): Cypress.Chainable;
  getOverviewBlock(): Cypress.Chainable;
  getOverviewTitle(): string;
  getStatsColumnBlocks(): Cypress.Chainable;
  getStatsColumnTitleName(): string;
  getStatsColumnCounterName(): string;
  getSalesRepresentativeBlocks(): Cypress.Chainable;
  getAssetsBlock(): Cypress.Chainable;
  getAssetPreviewBlock(): Cypress.Chainable;
  getExpectedStatsColumnBlocks(): string[];
  getPlaceholderImage(): string;
  getAssetPreviewNativeImageSelector(): string;
  getAssetPreviewBackgroundImageSelector(): string;
  getFilesBlock(): Cypress.Chainable;
  getFilesBlockTitle(): Cypress.Chainable;
  getNoFilesText(): string;
  getFilesHeaders(): string[];
  getInquiriesBlock(): Cypress.Chainable;
  getInquiriesBlockTitle(): Cypress.Chainable;
  getNoInquiriesText(): string;
  getInquiriesHeaders(): string[];
  getStatusLabelPath(): string;
}
