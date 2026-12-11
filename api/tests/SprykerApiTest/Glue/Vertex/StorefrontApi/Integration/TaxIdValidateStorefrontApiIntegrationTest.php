<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Vertex\StorefrontApi\Integration;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use SprykerApiTest\Glue\Vertex\VertexApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the tax-id-validate resource. Only the Guzzle client the Vertex module
 * builds inline is swapped, so the request the stack sends to the external tax service, the mapping
 * of its answer and the resulting JSON:API envelope are all the production ones.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Vertex
 * @group StorefrontApi
 * @group Integration
 * @group TaxIdValidateStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class TaxIdValidateStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TAX_ID_VALIDATE = 'tax-id-validate';

    protected const string URI_TAX_ID_VALIDATE = '/tax-id-validate';

    protected const string TAX_ID = 'DE123456789';

    protected const string COUNTRY_CODE = 'DE';

    protected const string ATTRIBUTE_TAX_ID = 'taxId';

    protected const string ATTRIBUTE_COUNTRY_CODE = 'countryCode';

    /**
     * The header the Taxamo API client authenticates with.
     */
    protected const string HEADER_SELLER_TOKEN = 'x-marketplace-seller-token';

    protected const string DETAIL_TAX_SERVICE_DISABLED = 'Tax service is disabled.';

    protected const string DETAIL_INVALID_REQUEST_DATA = 'Invalid request data.';

    protected const string DETAIL_TAX_NUMBER_MISMATCHED = 'Tax number mismatched or non-existent.';

    protected const string DETAIL_REQUEST_FAILED = 'Request to Vertex API failed.';

    protected VertexApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/tax-id-validate')]
    #[CoversApiRequestAttributes]
    public function testGivenAValidTaxIdWhenItIsValidatedThenItRespondsOkAndCallsTheTaxService(): void
    {
        // Arrange
        $this->arrangeAuthenticatedCustomerWithActiveTaxService();
        $this->tester->stubTaxServiceResponse([
            'buyer_tax_number_format_valid' => true,
            'buyer_tax_number_valid' => true,
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $taxServiceRequest = $this->tester->getLastTaxServiceRequest();

        $this->assertNotNull($taxServiceRequest, 'Expected the stack to call the tax service.');
        $this->assertSame(
            sprintf(
                '%s/tax_numbers/%s/validate?country_code=%s',
                rtrim($this->tester->getTaxamoApiUrl(), '/'),
                static::TAX_ID,
                static::COUNTRY_CODE,
            ),
            (string)$taxServiceRequest->getUri(),
        );
        $this->assertSame(
            $this->tester->getTaxamoToken(),
            $taxServiceRequest->getHeaderLine(static::HEADER_SELLER_TOKEN),
        );
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheTaxServiceRejectsTheTaxIdWhenItIsValidatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->arrangeAuthenticatedCustomerWithActiveTaxService();
        $this->tester->stubTaxServiceResponse([
            'buyer_tax_number_format_valid' => true,
            'buyer_tax_number_valid' => false,
        ]);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertTaxIdValidateError($response, Response::HTTP_BAD_REQUEST, static::DETAIL_TAX_NUMBER_MISMATCHED);
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheTaxServiceIsUnreachableWhenATaxIdIsValidatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->arrangeAuthenticatedCustomerWithActiveTaxService();
        $this->tester->stubTaxServiceTransportFailure(
            new ConnectException(
                'Connection refused',
                new GuzzleRequest('GET', $this->tester->getTaxamoApiUrl()),
            ),
        );

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertTaxIdValidateError($response, Response::HTTP_BAD_REQUEST, static::DETAIL_REQUEST_FAILED);
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheTaxServiceIsDisabledWhenATaxIdIsValidatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->actingAsCustomer($this->tester->haveCustomer());

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertTaxIdValidateError($response, Response::HTTP_BAD_REQUEST, static::DETAIL_TAX_SERVICE_DISABLED);
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_UNPROCESSABLE_ENTITY)]
    public function testGivenAMissingTaxIdWhenItIsValidatedThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->arrangeAuthenticatedCustomerWithActiveTaxService();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(null, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertTaxIdValidateError($response, Response::HTTP_UNPROCESSABLE_ENTITY, static::DETAIL_INVALID_REQUEST_DATA);
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenATaxIdIsValidatedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }

    #[CoversApiOperation('POST', '/tax-id-validate', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenATaxIdIsValidatedThenItRespondsForbidden(): void
    {
        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_TAX_ID_VALIDATE,
            $this->encodeTaxIdValidateBody(static::TAX_ID, static::COUNTRY_CODE),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    /**
     * The Vertex exception factory emits no JSON:API `code`, so status and detail carry the whole
     * contract.
     */
    protected function assertTaxIdValidateError(Response $response, int $expectedStatus, string $expectedDetail): void
    {
        $this->assertSame($expectedStatus, $response->getStatusCode(), (string)$response->getContent());
        $this->assertSame($expectedDetail, $this->decodeJsonApi($response)['errors'][0]['detail'] ?? null, (string)$response->getContent());
    }

    protected function arrangeAuthenticatedCustomerWithActiveTaxService(): void
    {
        $this->tester->haveVertexSelectedAsTaxProvider();
        $this->tester->haveVertexActivatedForTheStorefront();
        $this->tester->actingAsCustomer($this->tester->haveCustomer());
    }

    protected function encodeTaxIdValidateBody(?string $taxId, ?string $countryCode): string
    {
        return $this->tester->encodeJsonApiBody(static::RESOURCE_TAX_ID_VALIDATE, [
            static::ATTRIBUTE_TAX_ID => $taxId,
            static::ATTRIBUTE_COUNTRY_CODE => $countryCode,
        ]);
    }
}
