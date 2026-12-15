import { REPOSITORIES, autoWired } from '@utils';
import { Interception } from 'cypress/types/net-stubbing';
import { inject, injectable } from 'inversify';
import { YvesPage } from '@pages/yves';
import { CheckoutAddressRepository } from './checkout-address-repository';

// Publish and synchronize is asynchronous; every attempt drains the queue again before the finder is
// searched once more.
const SERVICE_POINT_SEARCH_ATTEMPTS = 10;
const SERVICE_POINT_SEARCH_URL_PATTERN = '**/service-point-widget/search**';

@injectable()
@autoWired
export class CheckoutAddressPage extends YvesPage {
  @inject(REPOSITORIES.CheckoutAddressRepository) private repository: CheckoutAddressRepository;

  protected PAGE_URL = '/checkout/address';

  fillShippingAddress = (params?: FillShippingAddressParams): void => {
    if (params?.idCustomerAddress) {
      this.repository.getSelectShippingAddressField().select(params.idCustomerAddress.toString(), { force: true });
      this.repository.getShippingAddressBillingSameAsShippingCheckbox().check({ force: true });

      this.repository.getNextButton().click();

      return;
    }

    const checkoutAddress = this.createDummyCheckoutAddress();
    this.repository.getSelectShippingAddressField().select('0', { force: true });

    // Setting mandatory fields
    this.repository.getShippingAddressFirstNameField().clear().type(checkoutAddress.firstName, { delay: 0 });
    this.repository.getShippingAddressLastNameField().clear().type(checkoutAddress.lastName, { delay: 0 });
    this.repository.getShippingAddressAddress1Field().clear().type(checkoutAddress.address1, { delay: 0 });
    this.repository.getShippingAddressAddress2Field().clear().type(checkoutAddress.address2, { delay: 0 });
    this.repository.getShippingAddressZipCodeField().clear().type(checkoutAddress.zipCode, { delay: 0 });
    this.repository.getShippingAddressCityField().clear().type(checkoutAddress.city, { delay: 0 });
    this.repository.getShippingAddressBillingSameAsShippingCheckbox().check({ force: true });

    this.repository.getShippingAddressCompanyField().clear().type(checkoutAddress.company, { delay: 0 });
    this.repository.getShippingAddressPhoneField().clear().type(checkoutAddress.phone, { delay: 0 });

    this.repository.getNextButton().click();
  };

  fillMultiShippingAddress = (params?: FillShippingAddressParams): void => {
    if (this.isRepository('b2c', 'b2b', 'b2b-mp')) {
      this.repository.getSelectShippingAddressField().select('-1', { force: true });
    } else {
      this.repository.getMultiShipmentTriggerButton().click();
    }

    if (params?.hasOwnAddressPerItem) {
      this.uncheckSameAddressForAllItems();
    }

    const addressItems =
      params?.hasOwnAddressPerItem && this.repository.getMultiShipmentAddressItemsWithOwnAddress
        ? this.repository.getMultiShipmentAddressItemsWithOwnAddress()
        : this.repository.getMultiShipmentAddressItemElement().children();

    addressItems.each(($addressItem, index) => {
      const hasServicePointUuid = Boolean(
        this.repository.getMultiShipmentAddressItemServicePointUuidValue?.($addressItem, index)
      );

      if (
        params?.servicePointSelection &&
        (hasServicePointUuid || $addressItem.text().includes(params.servicePointSelection.productName))
      ) {
        this.selectServicePointForAddressItem($addressItem, index, params.servicePointSelection);

        return;
      }

      if (params?.skipServicePointAddressOverride && hasServicePointUuid) {
        // Pre-checked from the quote — assert instead of re-checking, so a hidden radio cannot mask it
        if (params.shipmentType) {
          this.repository
            .getMultiShipmentAddressItemShipmentTypeRadio?.(index, params.shipmentType)
            .should('be.checked');
        }

        return;
      }

      const checkoutAddress = this.createDummyCheckoutAddress();

      if (!this.isRepository('b2c', 'b2b', 'b2b-mp')) {
        this.repository.getMultiShipmentAddressItemDeliveryRadio($addressItem, index).click({ force: true });
      }

      if (params?.idCustomerAddress) {
        this.repository
          .getMultiShipmentAddressItemAddressField($addressItem, index)
          .select(params.idCustomerAddress.toString(), { force: true });

        return;
      }

      this.repository.getMultiShipmentAddressItemAddressField($addressItem, index).select('0', { force: true });

      // Setting mandatory fields
      this.repository
        .getMultiShipmentAddressItemAddressFirstNameField($addressItem, index)
        .clear()
        .type(checkoutAddress.firstName, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressLastNameField($addressItem, index)
        .clear()
        .type(checkoutAddress.lastName, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressAddress1Field($addressItem, index)
        .clear()
        .type(checkoutAddress.address1, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressAddress2Field($addressItem, index)
        .clear()
        .type(checkoutAddress.address2, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressZipCodeField($addressItem, index)
        .clear()
        .type(checkoutAddress.zipCode, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressCityField($addressItem, index)
        .clear()
        .type(checkoutAddress.city, { delay: 0 });

      this.repository
        .getMultiShipmentAddressItemAddressCompanyField($addressItem, index)
        .clear()
        .type(checkoutAddress.company, { delay: 0 });
      this.repository
        .getMultiShipmentAddressItemAddressPhoneField($addressItem, index)
        .clear()
        .type(checkoutAddress.phone, { delay: 0 });
    });

    this.fillBillingAddress();
  };

  // The self-service portal checks "same address for all items" per shipment type group by default and hides
  // every other item's address form behind it; a shop without the portal has no such checkbox.
  uncheckSameAddressForAllItems = (): void => {
    const checkboxSelector = this.repository.getSameAddressForAllItemsCheckboxSelector?.();

    if (!checkboxSelector) {
      return;
    }

    cy.get('body').then(($body) => {
      if ($body.find(`${checkboxSelector}:checked`).length) {
        cy.get(`${checkboxSelector}:checked`).uncheck({ force: true });
      }
    });
  };

  fillSingleCheckoutAddress = (params?: FillShippingAddressParams): void => {
    const checkoutAddress = this.createDummyCheckoutAddress();

    this.repository.getMultiShipmentAddressItemElement().then(($element: JQuery<HTMLElement>) => {
      if (!$element) {
        return;
      }

      cy.wrap($element)
        .children()
        .first()
        .then(($addressItem: JQuery<HTMLElement>) => {
          if (params?.idCustomerAddress !== undefined) {
            this.repository
              .getMultiShipmentAddressItemAddressField($addressItem, 0)
              .select(params.idCustomerAddress.toString(), { force: true });
          }

          if (params?.idCustomerAddress !== 0) {
            return;
          }

          this.repository
            .getMultiShipmentAddressItemAddressFirstNameField($addressItem, 0)
            .clear()
            .type(checkoutAddress.firstName, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressLastNameField($addressItem, 0)
            .clear()
            .type(checkoutAddress.lastName, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressAddress1Field($addressItem, 0)
            .clear()
            .type(checkoutAddress.address1, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressAddress2Field($addressItem, 0)
            .clear()
            .type(checkoutAddress.address2, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressZipCodeField($addressItem, 0)
            .clear()
            .type(checkoutAddress.zipCode, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressCityField($addressItem, 0)
            .clear()
            .type(checkoutAddress.city, { delay: 0 });

          this.repository
            .getMultiShipmentAddressItemAddressCompanyField($addressItem, 0)
            .clear()
            .type(checkoutAddress.company, { delay: 0 });
          this.repository
            .getMultiShipmentAddressItemAddressPhoneField($addressItem, 0)
            .clear()
            .type(checkoutAddress.phone, { delay: 0 });
        });
    });
    this.fillBillingAddress();
    this.repository.getNextButton().click();
  };

  selectServicePointForAddressItem = (
    $addressItem: JQuery<HTMLElement>,
    index: number,
    servicePointSelection: ServicePointSelection
  ): void => {
    if (this.isRepository('suite')) {
      this.repository
        .getMultiShipmentAddressItemShipmentTypeRadio?.(index, servicePointSelection.shipmentTypeKey)
        .click({ force: true });
    }

    this.repository.getMultiShipmentAddressItemSelectServicePointButton?.($addressItem).first().click({ force: true });
    this.searchAvailableServicePoint(servicePointSelection.servicePointName);
    this.repository.getServicePointFinderListItem?.(servicePointSelection.servicePointName).first().click();

    this.repository.getMultiShipmentAddressItemServicePointUuidInput?.(index).should(($input: JQuery<HTMLElement>) => {
      const hasUuid = Boolean(($input.val() as string) || '');
      const itemText = $input.closest('[data-qa="component address-item-form-field-list"] > *').text() || '';
      const showsLocation = itemText.includes(servicePointSelection.servicePointName);
      expect(hasUuid || showsLocation, 'service point selection is applied to the address item').to.be.true;
    });

    if (this.isRepository('suite')) {
      this.repository
        .getMultiShipmentAddressItemShipmentTypeRadio?.(index, servicePointSelection.shipmentTypeKey)
        .should('be.checked');
    }
  };

  // The finder reads the service point from the search index and its availability from storage, and
  // both reach the storefront through publish and sync, which can still be running when the checkout
  // starts right after the fixtures. The queue is drained and the search re-sent until the finder
  // offers the service point as available.
  private searchAvailableServicePoint = (
    servicePointName: string,
    attemptsLeft = SERVICE_POINT_SEARCH_ATTEMPTS
  ): void => {
    // The finder debounces its key-up and skips a search whose text equals the one it last sent, so a
    // retry that cleared and retyped the name in one go would send nothing. An emptied input is
    // searched on its own, and the name typed once that search went out is new to the finder again.
    // The fixture name is a random word that can be as short as the finder's `min-letters`, so the
    // name is never split into parts.
    const emptySearchAlias = `servicePointEmptySearch${attemptsLeft}`;
    const searchAlias = `servicePointSearch${attemptsLeft}`;

    cy.intercept({ url: SERVICE_POINT_SEARCH_URL_PATTERN, query: { searchString: /^$/ } }).as(emptySearchAlias);
    cy.intercept({ url: SERVICE_POINT_SEARCH_URL_PATTERN, query: { searchString: servicePointName } }).as(searchAlias);

    this.repository.getServicePointFinderInput?.().clear();
    cy.wait(`@${emptySearchAlias}`);
    this.repository.getServicePointFinderInput?.().type(servicePointName);

    cy.wait(`@${searchAlias}`).then((search: Interception) => {
      const searchStatus = search.response?.statusCode;

      this.getBody().then(($body: JQuery<HTMLElement>) => {
        const isOffered = Boolean(this.repository.getAvailableServicePointListItems?.($body, servicePointName).length);

        if (isOffered) {
          return;
        }

        if (attemptsLeft === 0) {
          throw new Error(this.describeUnofferedServicePoint(servicePointName, searchStatus));
        }

        cy.runQueueWorker();
        this.searchAvailableServicePoint(servicePointName, attemptsLeft - 1);
      });
    });
  };

  // The caller clicks the service point as soon as this returns, so an exhausted search used to
  // surface one line later as a bare "element not found" on the finder's list item, with nothing to
  // say that the search had already been sent SERVICE_POINT_SEARCH_ATTEMPTS times and the queue
  // drained as often. The status of the last search separates the two causes of the same empty list.
  private describeUnofferedServicePoint = (servicePointName: string, searchStatus?: number): string => {
    const attempts = `${SERVICE_POINT_SEARCH_ATTEMPTS} searches were sent, each after draining the publish and sync queue.`;
    const notOffered = `The service point finder never offered "${servicePointName}" as available.`;

    if (searchStatus !== 200) {
      return `${notOffered} ${attempts} The last one answered with HTTP ${searchStatus}, so the finder rendered no list at all.`;
    }

    return `${notOffered} ${attempts} The last one answered with HTTP 200, so the finder rendered a list that does not hold it.`;
  };

  fillBillingAddress = (): void => {
    const checkoutAddress = this.createDummyCheckoutAddress();
    this.repository.getSelectBillingAddressField().select('0', { force: true });

    // Setting mandatory fields
    this.repository.getBillingAddressFirstNameField().clear().type(checkoutAddress.firstName, { delay: 0 });
    this.repository.getBillingAddressLastNameField().clear().type(checkoutAddress.lastName, { delay: 0 });
    this.repository.getBillingAddressAddress1Field().clear().type(checkoutAddress.address1, { delay: 0 });
    this.repository.getBillingAddressAddress2Field().clear().type(checkoutAddress.address2, { delay: 0 });
    this.repository.getBillingAddressZipCodeField().clear().type(checkoutAddress.zipCode, { delay: 0 });
    this.repository.getBillingAddressCityField().clear().type(checkoutAddress.city, { delay: 0 });

    // Setting optional fields
    this.repository.getBillingAddressCompanyField().clear().type(checkoutAddress.company, { delay: 0 });
    this.repository.getBillingAddressPhoneField().clear().type(checkoutAddress.phone, { delay: 0 });

    this.repository.getNextButton().click();
  };

  private createDummyCheckoutAddress = (): Omit<Address, 'id_customer_address'> => {
    const prefix = '[e2e] ';

    return {
      firstName: prefix + '' + this.faker.person.firstName(),
      lastName: prefix + '' + this.faker.person.lastName(),
      address1: this.faker.location.secondaryAddress(),
      address2: this.faker.location.buildingNumber(),
      zipCode: this.faker.location.zipCode(),
      city: this.faker.location.city(),
      company: this.faker.company.name(),
      phone: this.faker.phone.number(),
    };
  };

  // Collecting at a service point on a single-shipment cart: choose the shipment type, then the
  // location. Picking a service point is what replaces the item's delivery address with the
  // store's, so no shipping address is filled here.
  selectPickupAtServicePoint = (params: SelectPickupAtServicePointParams): void => {
    this.repository.getShipmentTypeRadio(params.shipmentTypeKey).click({ force: true });
    this.repository.getSelectServicePointButton().first().click({ force: true });
    this.repository.getServicePointFinderInput?.().clear().type(params.servicePointName);
    this.repository.getServicePointFinderListItem?.(params.servicePointName).first().click();
  };

  setBillingSameAsShipping = (isSame: boolean): void => {
    const checkbox = this.repository.getShippingAddressBillingSameAsShippingCheckbox();

    if (isSame) {
      checkbox.check({ force: true });

      return;
    }

    checkbox.uncheck({ force: true });
  };

  // A business unit address is offered in the same select as the customer's own addresses, but
  // its option value is not an id_customer_address, so it is chosen by its visible label.
  selectShippingAddressByText = (addressText: string): void => {
    this.repository
      .getShippingAddressSelectElement()
      .contains('option', addressText)
      .then(($option: JQuery<HTMLElement>) => {
        this.repository.getShippingAddressSelectElement().select($option.val() as string, { force: true });
      });
  };

  typeBillingAddress = (address: CheckoutAddressInput): void => {
    this.repository.getSelectBillingAddressField().select('0', { force: true });

    this.repository.getBillingAddressFirstNameField().clear().type(address.firstName, { delay: 0 });
    this.repository.getBillingAddressLastNameField().clear().type(address.lastName, { delay: 0 });
    this.repository.getBillingAddressAddress1Field().clear().type(address.address1, { delay: 0 });
    this.repository.getBillingAddressAddress2Field().clear().type(address.address2, { delay: 0 });
    this.repository.getBillingAddressZipCodeField().clear().type(address.zipCode, { delay: 0 });
    this.repository.getBillingAddressCityField().clear().type(address.city, { delay: 0 });
    this.repository.getBillingAddressCompanyField().clear().type(address.company, { delay: 0 });
    this.repository.getBillingAddressPhoneField().clear().type(address.phone, { delay: 0 });
  };

  submitAddressStep = (): void => {
    this.repository.getNextButton().click();
  };
}

interface SelectPickupAtServicePointParams {
  shipmentTypeKey: string;
  servicePointName: string;
}

export interface CheckoutAddressInput {
  firstName: string;
  lastName: string;
  address1: string;
  address2: string;
  zipCode: string;
  city: string;
  company: string;
  phone: string;
}

interface FillShippingAddressParams {
  idCustomerAddress?: number;
  hasOwnAddressPerItem?: boolean;
  shipmentType?: string;
  skipServicePointAddressOverride?: boolean;
  servicePointSelection?: ServicePointSelection;
}

interface ServicePointSelection {
  productName: string;
  shipmentTypeKey: string;
  servicePointName: string;
}

interface Address {
  firstName: string;
  lastName: string;
  address1: string;
  address2: string;
  zipCode: string;
  city: string;
  company: string;
  phone: string;
}
