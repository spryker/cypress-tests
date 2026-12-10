<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Companies\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\ReplaysOpenApiExamples;
use Spryker\ApiPlatform\Contract\Coverage\ApiOperation;
use Spryker\ApiPlatform\Contract\Replay\OpenApiExampleReplayContext;
use SprykerApiTest\Glue\Companies\CompaniesApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\AbstractOpenApiExampleReplayTestCase;

/**
 * Replays the generated OpenAPI example of every servable company-scoped operation as a published
 * company user of its own company, with a business unit address and a role of that company, so an
 * example addressing an entity by uuid reaches a real one.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Companies
 * @group StorefrontApi
 * @group Integration
 * @group CompaniesOpenApiExampleReplayStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
#[ReplaysOpenApiExamples('companies', 'company-business-unit-addresses', 'company-business-units', 'company-roles', 'company-users')]
class CompaniesOpenApiExampleReplayStorefrontApiIntegrationTest extends AbstractOpenApiExampleReplayTestCase
{
    protected const string URI_VARIABLE_UUID = 'uuid';

    protected const string URI_PREFIX_COMPANIES = '/companies/';

    protected const string URI_PREFIX_COMPANY_BUSINESS_UNIT_ADDRESSES = '/company-business-unit-addresses/';

    protected const string URI_PREFIX_COMPANY_BUSINESS_UNITS = '/company-business-units/';

    protected const string URI_PREFIX_COMPANY_ROLES = '/company-roles/';

    protected const string URI_PREFIX_COMPANY_USERS = '/company-users/';

    /**
     * @var array<string>
     */
    protected const array NOT_IMPLEMENTED_URI_TEMPLATES = [
        '/companies',
        '/company-business-unit-addresses',
        '/company-business-units',
        '/company-roles',
    ];

    protected const string SKIP_REASON_NOT_IMPLEMENTED = 'The operation only keeps the legacy 501 Not Implemented answer, which its schema declares; it has no success path to replay.';

    protected CompaniesApiIntegrationTester $tester;

    protected function createReplayContext(ApiOperation $operation): OpenApiExampleReplayContext
    {
        if (in_array($operation->uriTemplate, static::NOT_IMPLEMENTED_URI_TEMPLATES, true)) {
            return OpenApiExampleReplayContext::skip(static::SKIP_REASON_NOT_IMPLEMENTED);
        }

        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $this->tester->grantSeeCompanyUsersPermission();

        $uuidByUriPrefix = [
            static::URI_PREFIX_COMPANIES => $companyUserTransfer->getCompanyOrFail()->getUuidOrFail(),
            static::URI_PREFIX_COMPANY_BUSINESS_UNIT_ADDRESSES => $this->tester->arrangeCompanyBusinessUnitAddress($companyUserTransfer)->getUuidOrFail(),
            static::URI_PREFIX_COMPANY_BUSINESS_UNITS => $companyUserTransfer->getCompanyBusinessUnitOrFail()->getUuidOrFail(),
            static::URI_PREFIX_COMPANY_ROLES => $this->tester->arrangeCompanyRole($companyUserTransfer)->getUuidOrFail(),
            static::URI_PREFIX_COMPANY_USERS => $companyUserTransfer->getUuidOrFail(),
        ];

        foreach ($uuidByUriPrefix as $uriPrefix => $uuid) {
            if (str_starts_with($operation->uriTemplate, $uriPrefix)) {
                return new OpenApiExampleReplayContext([static::URI_VARIABLE_UUID => $uuid]);
            }
        }

        return new OpenApiExampleReplayContext();
    }
}
