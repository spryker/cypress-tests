import { REPOSITORIES, autoWired } from '@utils';
import { inject, injectable } from 'inversify';

import { BackofficePage } from '@pages/backoffice';
import { CustomerItemNumberFormRepository } from './customer-item-number-form-repository';

@injectable()
@autoWired
export class CustomerItemNumberFormPage extends BackofficePage {
  @inject(REPOSITORIES.CustomerItemNumberFormRepository) private repository: CustomerItemNumberFormRepository;

  protected PAGE_URL = '/product-experience-management/customer-item-number/create';

  getCreatePageUrl = (): string => this.PAGE_URL;

  getReadOnlyRows = (): Cypress.Chainable => this.repository.getReadOnlyRows();

  getSuccessMessage = (): Cypress.Chainable => this.repository.getSuccessMessage();

  getItemNumberInput = (): Cypress.Chainable => this.repository.getItemNumberInput();

  selectCompany = (companyName: string): void => {
    this.selectFromAutocomplete({
      getSelect: this.repository.getCompanySelect,
      suggestUrl: this.repository.getCompanySuggestUrl(),
      searchTerm: companyName,
      optionText: companyName,
    });
  };

  selectBusinessUnit = (businessUnitName: string): void => {
    this.selectFromAutocomplete({
      getSelect: this.repository.getBusinessUnitSelect,
      suggestUrl: this.repository.getBusinessUnitSuggestUrl(),
      searchTerm: businessUnitName,
      optionText: businessUnitName,
    });
  };

  /**
   * The product is searched by sku, while the option the autocomplete offers is labelled with the product
   * name, so the two are given separately.
   */
  selectProduct = (params: { sku: string; name: string }): void => {
    this.selectFromAutocomplete({
      getSelect: this.repository.getProductSelect,
      suggestUrl: this.repository.getProductSuggestUrl(),
      searchTerm: params.sku,
      optionText: params.name,
    });
  };

  fillItemNumber = (itemNumber: string): void => {
    this.repository.getItemNumberInput().clear().type(itemNumber);
  };

  selectStatus = (statusLabel: string): void => {
    this.repository.getStatusSelect().select(statusLabel, { force: true });
  };

  save = (): void => {
    this.repository.getSaveButton().click();
  };

  saveAndAddAnother = (): void => {
    this.repository.getSaveAndAddAnotherButton().click();
  };

  /**
   * The owner and the product fields are select2 autocompletes: the native select is covered by the widget,
   * and the options only exist once the suggest call behind the typed term has answered.
   */
  private selectFromAutocomplete = (params: SelectFromAutocompleteParams): void => {
    const suggestAlias = this.faker.string.uuid();

    cy.intercept('GET', params.suggestUrl).as(suggestAlias);
    params.getSelect().siblings('.select2-container').find('.select2-selection').click();
    cy.get('.select2-search__field:visible').type(params.searchTerm);
    cy.wait(`@${suggestAlias}`);
    cy.contains('.select2-results__option', params.optionText).click();
  };
}

interface SelectFromAutocompleteParams {
  getSelect: () => Cypress.Chainable;
  suggestUrl: string;
  searchTerm: string;
  optionText: string;
}
