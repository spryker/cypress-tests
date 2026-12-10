<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Agents\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\Agents\AgentsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the agent quote-request resource.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Agents
 * @group StorefrontApi
 * @group Integration
 * @group AgentQuoteRequestsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class AgentQuoteRequestsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const string ATTRIBUTE_COMPANY_USER_UUID = 'companyUserUuid';

    protected const string BLANK_VALUE = '';

    protected const string URI_AGENT_QUOTE_REQUESTS = '/agent-quote-requests';

    protected const string ATTRIBUTE_VALID_UNTIL = 'validUntil';

    protected const string ATTRIBUTE_UNIT_PRICE_MAP = 'unitPriceMap';

    protected const string MALFORMED_VALID_UNTIL = 'not-a-date-time';

    protected const string ISO_VALID_UNTIL_WITH_MILLISECONDS_AND_ZULU = '2099-12-31T23:59:59.000Z';

    protected const string MESSAGE_INVALID_DATE_TIME = 'This value is not a valid datetime.';

    protected const string MESSAGE_NOT_NUMERIC = 'This value should be of type numeric.';

    protected const string MESSAGE_NEGATIVE = 'This value should be either positive or zero.';

    protected const string UNIT_PRICE_MAP_GROUP_KEY = 'any-group-key';

    protected const string NON_NUMERIC_UNIT_PRICE = 'not-a-price';

    protected const int NEGATIVE_UNIT_PRICE = -1;

    protected AgentsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('agent-quote-requests', 'companyUserUuid', 'NotBlank')]
    public function testGivenABlankCompanyUserUuidWhenPostQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([static::ATTRIBUTE_COMPANY_USER_UUID => static::BLANK_VALUE]),
        );

        // Assert
        $this->assertValidationFailedForAttribute($response, static::ATTRIBUTE_COMPANY_USER_UUID);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('agent-quote-requests', 'validUntil', 'AtLeastOneOf')]
    public function testGivenAMalformedValidUntilWhenPostQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([
                static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuidOrFail(),
                static::ATTRIBUTE_VALID_UNTIL => static::MALFORMED_VALID_UNTIL,
            ]),
        );

        // Assert
        $this->assertViolation($response, static::ATTRIBUTE_VALID_UNTIL, static::MESSAGE_INVALID_DATE_TIME);
    }

    #[CoversApiOperation('POST', '/agent-quote-requests')]
    public function testGivenAnIsoValidUntilWithMillisecondsAndZuluWhenPostQuoteRequestThenItIsAccepted(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedAgent();
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            static::URI_AGENT_QUOTE_REQUESTS,
            $this->tester->encodeAgentQuoteRequestBody([
                static::ATTRIBUTE_COMPANY_USER_UUID => $companyUserTransfer->getUuidOrFail(),
                static::ATTRIBUTE_VALID_UNTIL => static::ISO_VALID_UNTIL_WITH_MILLISECONDS_AND_ZULU,
            ]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('agent-quote-requests', 'validUntil', 'AtLeastOneOf')]
    public function testGivenAMalformedValidUntilWhenPatchQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestReference = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer)->getQuoteRequestReferenceOrFail();

        // Act
        $response = $this->patchQuoteRequest($quoteRequestReference, [static::ATTRIBUTE_VALID_UNTIL => static::MALFORMED_VALID_UNTIL]);

        // Assert
        $this->assertViolation($response, static::ATTRIBUTE_VALID_UNTIL, static::MESSAGE_INVALID_DATE_TIME);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('agent-quote-requests', 'unitPriceMap', 'Type')]
    public function testGivenANonNumericUnitPriceWhenPatchQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestReference = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer)->getQuoteRequestReferenceOrFail();

        // Act
        $response = $this->patchQuoteRequest(
            $quoteRequestReference,
            [static::ATTRIBUTE_UNIT_PRICE_MAP => [static::UNIT_PRICE_MAP_GROUP_KEY => static::NON_NUMERIC_UNIT_PRICE]],
        );

        // Assert
        $this->assertUnitPriceViolation($response, static::MESSAGE_NOT_NUMERIC);
    }

    #[CoversApiOperation('PATCH', '/agent-quote-requests/{quoteRequestReference}', status: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[CoversApiValidation('agent-quote-requests', 'unitPriceMap', 'PositiveOrZero')]
    public function testGivenANegativeUnitPriceWhenPatchQuoteRequestThenItRespondsUnprocessableEntity(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUserForNewCustomer();
        $this->tester->arrangeAuthenticatedAgent();
        $quoteRequestReference = $this->tester->arrangeInProgressQuoteRequest($companyUserTransfer)->getQuoteRequestReferenceOrFail();

        // Act
        $response = $this->patchQuoteRequest(
            $quoteRequestReference,
            [static::ATTRIBUTE_UNIT_PRICE_MAP => [static::UNIT_PRICE_MAP_GROUP_KEY => static::NEGATIVE_UNIT_PRICE]],
        );

        // Assert
        $this->assertUnitPriceViolation($response, static::MESSAGE_NEGATIVE);
    }

    /**
     * A map entry is reported under its key in brackets, not in the dotted form of a nested object.
     * Since symfony/validator 7.4.26 a non-numeric price also fails PositiveOrZero, and the violations of one path share a detail, one per line.
     */
    protected function assertUnitPriceViolation(Response $response, string $message): void
    {
        $violations = [];
        foreach ($this->violationDetails($response) as $detail) {
            $violations = array_merge($violations, explode("\n", $detail));
        }

        $this->assertContains(
            sprintf('%s[%s]: %s', static::ATTRIBUTE_UNIT_PRICE_MAP, static::UNIT_PRICE_MAP_GROUP_KEY, $message),
            $violations,
            (string)$response->getContent(),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function patchQuoteRequest(string $quoteRequestReference, array $attributes): Response
    {
        return $this->tester->handleApiRequest(
            'PATCH',
            static::URI_AGENT_QUOTE_REQUESTS . '/' . $quoteRequestReference,
            $this->tester->encodeAgentQuoteRequestBody($attributes, $quoteRequestReference),
        );
    }
}
