import { autoWired } from '@utils';
import { inject, injectable } from 'inversify';
import { BackofficePage } from '../../backoffice-page';
import { CreateJobRepository } from './create-job-repository';

@injectable()
@autoWired
export class CreateJobPage extends BackofficePage {
  @inject(CreateJobRepository) private repository: CreateJobRepository;

  protected PAGE_URL = '/data-exchange/job/create';

  createJob = (params: { name: string; description?: string }): void => {
    this.visit();

    this.repository.getNameFieldSelector().clear().type(params.name);

    if (params.description) {
      this.repository.getDescriptionFieldSelector().clear().type(params.description);
    }

    this.repository.getSaveButton().click();
    cy.location('pathname').should('not.include', '/job/create');
  };
}
