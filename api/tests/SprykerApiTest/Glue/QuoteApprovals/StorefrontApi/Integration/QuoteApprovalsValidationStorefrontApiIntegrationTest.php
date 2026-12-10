<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteApprovals\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use SprykerApiTest\Glue\QuoteApprovals\QuoteApprovalsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\NestedValidationAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteApprovals
 * @group StorefrontApi
 * @group Integration
 * @group QuoteApprovalsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteApprovalsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;
    use NestedValidationAssertionsTrait;

    protected const int APPROVER_LIMIT_AMOUNT = 500000;

    protected const string URI_TEMPLATE = '/carts/%s/quote-approvals';

    protected const string RESOURCE_TYPE = 'quote-approvals';

    protected const string ATTRIBUTE_APPROVER_COMPANY_USER_UUID = 'approverCompanyUserUuid';

    protected const string ATTRIBUTE_BILLING_ADDRESS = 'billingAddress';

    protected const string ATTRIBUTE_SHIPPING_ADDRESS = 'shippingAddress';

    protected const string ATTRIBUTE_PAYMENTS = 'payments';

    protected const string ATTRIBUTE_SHIPMENT = 'shipment';

    protected const string SHIPMENT_KEY_ID_SHIPMENT_METHOD = 'idShipmentMethod';

    protected const string BLANK = '';

    protected const string MALFORMED_UUID = 'not-a-uuid';

    protected const string NON_NUMERIC_SHIPMENT_METHOD = 'abc';

    protected const string MESSAGE_NOT_BLANK = 'This value should not be blank.';

    protected const string MESSAGE_NOT_A_UUID = 'This is not a valid UUID.';

    protected const string MESSAGE_FIELD_MISSING = 'This field is missing.';

    protected const string MESSAGE_NOT_NUMERIC = 'This value should be of type numeric.';

    protected QuoteApprovalsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '901')]
    #[CoversApiValidation('quote-approvals', 'approverCompanyUserUuid', 'NotBlank')]
    public function testGivenABlankApproverWhenRequestingApprovalThenTheApproverIsRejectedAndTheCartIsNotLocked(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());

        // Act
        $response = $this->postQuoteApproval(
            $quoteTransfer->getUuidOrFail(),
            [static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID => static::BLANK] + $this->tester->arrangeCheckoutDataAttributes(),
        );

        // Assert
        $this->assertViolation($response, static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID, static::MESSAGE_NOT_BLANK);
        $this->assertFalse((bool)$this->tester->reloadQuote($quoteTransfer)->getIsLocked());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '901')]
    #[CoversApiValidation('quote-approvals', 'approverCompanyUserUuid', 'Uuid')]
    public function testGivenAMalformedApproverUuidWhenRequestingApprovalThenTheApproverIsRejected(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());

        // Act
        $response = $this->postQuoteApproval(
            $quoteTransfer->getUuidOrFail(),
            [static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID => static::MALFORMED_UUID] + $this->tester->arrangeCheckoutDataAttributes(),
        );

        // Assert
        $this->assertViolation($response, static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID, static::MESSAGE_NOT_A_UUID);
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '901')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.city', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'billingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.salutation', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.firstName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.lastName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.address1', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.address2', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.zipCode', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.city', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shippingAddress.iso2Code', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'payments.paymentMethodName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'payments.paymentProviderName', 'NotBlank')]
    #[CoversApiValidation('quote-approvals', 'shipment.idShipmentMethod', 'NotNull')]
    public function testGivenBlankCheckoutDataWhenRequestingApprovalThenEachLeafIsRejected(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());
        $blankAddress = $this->buildBlankAddress();

        // Act
        $response = $this->postQuoteApproval($quoteTransfer->getUuidOrFail(), [
            static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID => $participants->getApprover()->getUuidOrFail(),
            static::ATTRIBUTE_BILLING_ADDRESS => $blankAddress,
            static::ATTRIBUTE_SHIPPING_ADDRESS => $blankAddress,
            static::ATTRIBUTE_PAYMENTS => [['paymentMethodName' => static::BLANK, 'paymentProviderName' => static::BLANK]],
            static::ATTRIBUTE_SHIPMENT => [],
        ]);

        // Assert
        $expectedAddressViolations = array_fill_keys(array_keys($blankAddress), static::MESSAGE_NOT_BLANK);
        $this->assertNestedViolations($response, static::ATTRIBUTE_BILLING_ADDRESS, $expectedAddressViolations);
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPPING_ADDRESS, $expectedAddressViolations);
        $this->assertNestedViolations($response, static::ATTRIBUTE_PAYMENTS, [
            '0.paymentMethodName' => static::MESSAGE_NOT_BLANK,
            '0.paymentProviderName' => static::MESSAGE_NOT_BLANK,
        ]);
        $this->assertNestedViolations($response, static::ATTRIBUTE_SHIPMENT, [
            static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::MESSAGE_FIELD_MISSING,
        ]);
        $this->assertFalse((bool)$this->tester->reloadQuote($quoteTransfer)->getIsLocked());
    }

    #[CoversApiOperation('POST', '/carts/{cartUuid}/quote-approvals', Response::HTTP_UNPROCESSABLE_ENTITY, '901')]
    #[CoversApiValidation('quote-approvals', 'shipment.idShipmentMethod', 'Type')]
    public function testGivenANonNumericShipmentMethodWhenRequestingApprovalThenTheShipmentMethodIsRejected(): void
    {
        // Arrange
        $participants = $this->tester->arrangeBuyerAndApprover(approverLimit: static::APPROVER_LIMIT_AMOUNT);
        $quoteTransfer = $this->tester->arrangePersistedCart($participants->getBuyer()->getCustomerOrFail());

        // Act
        $response = $this->postQuoteApproval($quoteTransfer->getUuidOrFail(), [
            static::ATTRIBUTE_APPROVER_COMPANY_USER_UUID => $participants->getApprover()->getUuidOrFail(),
            static::ATTRIBUTE_SHIPMENT => [static::SHIPMENT_KEY_ID_SHIPMENT_METHOD => static::NON_NUMERIC_SHIPMENT_METHOD],
        ]);

        // Assert
        $this->assertUnprefixedNestedViolation($response, static::SHIPMENT_KEY_ID_SHIPMENT_METHOD, static::MESSAGE_NOT_NUMERIC);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postQuoteApproval(string $cartUuid, array $attributes): Response
    {
        return $this->tester->handleApiRequest(
            'POST',
            sprintf(static::URI_TEMPLATE, $cartUuid),
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, $attributes),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function buildBlankAddress(): array
    {
        return array_fill_keys(
            ['salutation', 'firstName', 'lastName', 'address1', 'address2', 'zipCode', 'city', 'iso2Code'],
            static::BLANK,
        );
    }
}
