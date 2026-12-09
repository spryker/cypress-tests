import { Company, Product, User } from './shared';

export interface CustomerItemNumberManagementStaticFixtures {
  defaultPassword: string;
  itemNumberToCreate: string;
  itemNumberAfterEdit: string;
}

export interface CustomerItemNumberManagementDynamicFixtures {
  rootUser: User;
  company: Company;
  productToCreate: Product;
  productToEdit: Product;
  productToChangeStatus: Product;
  customerItemNumberToEdit: CustomerItemNumber;
}

interface CustomerItemNumber {
  id_customer_item_number: number;
  item_number: string;
}
