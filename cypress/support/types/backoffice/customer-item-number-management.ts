import { Company, Product, User } from './shared';

export interface CustomerItemNumberManagementStaticFixtures {
  defaultPassword: string;
  itemNumberToCreate: string;
  itemNumberToCreateNext: string;
  itemNumberAfterEdit: string;
  activeStatusLabel: string;
  inactiveStatusLabel: string;
}

export interface CustomerItemNumberManagementDynamicFixtures {
  rootUser: User;
  company: Company;
  productToCreate: Product;
  productToCreateNext: Product;
  productToEdit: Product;
  productToDeactivate: Product;
  productToActivate: Product;
  customerItemNumberToEdit: CustomerItemNumber;
  customerItemNumberToDeactivate: CustomerItemNumber;
  customerItemNumberToActivate: CustomerItemNumber;
}

interface CustomerItemNumber {
  id_customer_item_number: number;
  item_number: string;
}
