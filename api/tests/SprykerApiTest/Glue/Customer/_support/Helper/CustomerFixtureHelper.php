<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\Helper;

use Codeception\Module;
use Codeception\Stub;
use Codeception\TestInterface;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MailTransfer;
use Generated\Shared\Transfer\SecurityCheckAttemptContextTransfer;
use Generated\Shared\Transfer\SecurityCheckAttemptResponseTransfer;
use RuntimeException;
use Spryker\Client\SecurityBlocker\SecurityBlockerClientInterface;
use Spryker\Shared\MultiFactorAuthExtension\Dependency\Plugin\SendStrategyPluginInterface;
use Spryker\Zed\Customer\Business\CustomerBusinessFactory;
use Spryker\Zed\Customer\CustomerDependencyProvider;
use Spryker\Zed\CustomerDataChangeRequest\Business\CustomerDataChangeRequestBusinessFactory;
use Spryker\Zed\CustomerDataChangeRequest\CustomerDataChangeRequestDependencyProvider;
use Spryker\Zed\MultiFactorAuth\Business\MultiFactorAuthBusinessFactory;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthConfig;
use Spryker\Zed\MultiFactorAuth\MultiFactorAuthDependencyProvider;
use SprykerTest\ApiPlatform\Helper\ApiLoginHelper;
use SprykerTest\ApiPlatform\Helper\ApiRequestHelperTrait;
use SprykerTest\Shared\Customer\Helper\CustomerDataHelper;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use SprykerTest\Zed\Mail\Helper\MailCaptureHelper;
use Symfony\Component\HttpFoundation\Response;

/**
 * The customer-side data and mail seams the customer suites arrange, and the requests they send
 * against the customer resources.
 */
class CustomerFixtureHelper extends Module
{
    use ApiRequestHelperTrait;
    use DependencyHelperTrait;

    /**
     * @uses \Spryker\Shared\CustomerMultiFactorAuth\CustomerMultiFactorAuthConfig::CUSTOMER_EMAIL_MULTI_FACTOR_AUTH_MAIL
     */
    public const string MAIL_TYPE_CUSTOMER_EMAIL_FACTOR = 'CUSTOMER_EMAIL_MULTI_FACTOR_AUTH_MAIL';

    /**
     * @uses \Spryker\Zed\CustomerDataChangeRequest\Communication\Plugin\Mail\CustomerEmailChangeVerificationMailTypePlugin::MAIL_TYPE
     */
    protected const string MAIL_TYPE_EMAIL_CHANGE_VERIFICATION = 'CUSTOMER_EMAIL_CHANGE_VERIFICATION_MAIL';

    protected const string RESOURCE_ADDRESSES = 'addresses';

    protected const string RESOURCE_CUSTOMERS = 'customers';

    protected const string URI_FACTOR_TYPES = '/multi-factor-auth-types';

    protected const string URI_FACTOR_TRIGGER = '/multi-factor-auth-trigger';

    protected const string URI_FACTOR_ACTIVATE = '/multi-factor-auth-type-activate';

    protected const string URI_FACTOR_DEACTIVATE = '/multi-factor-auth-type-deactivate';

    protected const string URI_FACTOR_VERIFY = '/multi-factor-auth-type-verify';

    protected const string RESOURCE_FACTOR_TRIGGER = 'multi-factor-auth-trigger';

    protected const string RESOURCE_FACTOR_ACTIVATE = 'multi-factor-auth-type-activate';

    protected const string RESOURCE_FACTOR_DEACTIVATE = 'multi-factor-auth-type-deactivate';

    protected const string RESOURCE_FACTOR_VERIFY = 'multi-factor-auth-type-verify';

    /**
     * The factor `Pyz\Glue\MultiFactorAuth\MultiFactorAuthDependencyProvider` registers via
     * `CustomerEmailMultiFactorAuthPlugin`.
     */
    protected const string FACTOR_EMAIL = 'email';

    protected const string HEADER_CODE = 'X-MFA-Code';

    protected const string ATTRIBUTE_FACTOR_TYPE = 'type';

    protected const string URI_CUSTOMER_COLLECTION = '/customers';

    protected const string VALID_PASSWORD = '$SecureP@ssw0rd123#';

    protected const string VALID_GENDER = 'Male';

    protected const string VALID_FIRST_NAME = 'Thomas';

    protected const string VALID_LAST_NAME = 'Bell';

    protected const string VALID_PHONE = '+49 30 1234567';

    protected const string VALID_DATE_OF_BIRTH = '1985-04-17';

    protected const string SALUTATION = 'Mr';

    protected const string ISO2_CODE = 'DE';

    protected const string ADDRESS_COMMENT = 'Leave at the front desk.';

    public function _before(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
    {
        $this->getDependencyHelper()->setDependency(
            CustomerDataChangeRequestDependencyProvider::CLIENT_SECURITY_BLOCKER,
            Stub::makeEmpty(SecurityBlockerClientInterface::class, [
                'incrementAttemptCount' => (new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts(1),
            ]),
            CustomerDataChangeRequestBusinessFactory::class,
        );

        $this->getDependencyHelper()->setDependency(
            MultiFactorAuthDependencyProvider::CLIENT_SECURITY_BLOCKER,
            Stub::makeEmpty(SecurityBlockerClientInterface::class, [
                'incrementAttemptCount' => (new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts(1),
            ]),
            MultiFactorAuthBusinessFactory::class,
        );

        $attemptCounts = [];
        $this->getDependencyHelper()->setDependency(
            CustomerDependencyProvider::CLIENT_SECURITY_BLOCKER,
            Stub::makeEmpty(SecurityBlockerClientInterface::class, [
                'incrementAttemptCount' => function (SecurityCheckAttemptContextTransfer $securityCheckAttemptContextTransfer) use (&$attemptCounts): SecurityCheckAttemptResponseTransfer {
                    $attemptKey = $securityCheckAttemptContextTransfer->getTypeOrFail() . ':' . $securityCheckAttemptContextTransfer->getIdentifierOrFail();
                    $attemptCounts[$attemptKey] = ($attemptCounts[$attemptKey] ?? 0) + 1;

                    return (new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts($attemptCounts[$attemptKey]);
                },
            ]),
            CustomerBusinessFactory::class,
        );
    }

    /**
     * @return array{\Generated\Shared\Transfer\CustomerTransfer, \Generated\Shared\Transfer\AddressTransfer}
     */
    public function arrangeCustomerWithAddress(): array
    {
        $customerTransfer = $this->getCustomerDataHelper()->haveCustomer();
        $addressTransfer = $this->getCustomerDataHelper()->haveCustomerAddress([
            AddressTransfer::FK_CUSTOMER => $customerTransfer->getIdCustomer(),
            AddressTransfer::COMMENT => static::ADDRESS_COMMENT,
        ]);

        return [$customerTransfer, $addressTransfer];
    }

    public function latestFactorMail(): ?MailTransfer
    {
        $latestMailTransfer = null;

        foreach ($this->getMailCaptureHelper()->getSentMails() as $mailTransfer) {
            if ($mailTransfer->getType() !== static::MAIL_TYPE_CUSTOMER_EMAIL_FACTOR) {
                continue;
            }

            $latestMailTransfer = $mailTransfer;
        }

        return $latestMailTransfer;
    }

    /**
     * @return array<string|null>
     */
    public function readEmailChangeVerificationRecipients(): array
    {
        $mailTransfer = $this->getMailCaptureHelper()->findSentMailByType(static::MAIL_TYPE_EMAIL_CHANGE_VERIFICATION);

        if ($mailTransfer === null) {
            return [];
        }

        $recipients = [];
        foreach ($mailTransfer->getRecipients() as $mailRecipientTransfer) {
            $recipients[] = $mailRecipientTransfer->getEmail();
        }

        return $recipients;
    }

    public function countFactorMails(): int
    {
        $count = 0;

        foreach ($this->getMailCaptureHelper()->getSentMails() as $mailTransfer) {
            if ($mailTransfer->getType() !== static::MAIL_TYPE_CUSTOMER_EMAIL_FACTOR) {
                continue;
            }

            $count++;
        }

        return $count;
    }

    /**
     * A failing mail no longer throws - the mail stack reports it on the response - so a failed code
     * delivery is arranged as a send strategy that throws, which is what the processors map to 5910.
     */
    public function arrangeFailingCodeDelivery(): void
    {
        $this->getDependencyHelper()->setDependency(
            MultiFactorAuthDependencyProvider::PLUGINS_CUSTOMER_SEND_STRATEGY,
            [
                Stub::makeEmpty(SendStrategyPluginInterface::class, [
                    'isApplicable' => true,
                    'send' => static fn (): never => throw new RuntimeException('The code could not be delivered.'),
                ]),
            ],
            MultiFactorAuthBusinessFactory::class,
        );
    }

    public function arrangeCodeSendLimitReached(): void
    {
        $this->getDependencyHelper()->setDependency(
            MultiFactorAuthDependencyProvider::CLIENT_SECURITY_BLOCKER,
            Stub::makeEmpty(SecurityBlockerClientInterface::class, [
                'incrementAttemptCount' => (new SecurityCheckAttemptResponseTransfer())->setNumberOfAttempts((new MultiFactorAuthConfig())->getCustomerCodeSendLimit() + 1),
            ]),
            MultiFactorAuthBusinessFactory::class,
        );
    }

    /**
     * The customer as the database holds it after the request under test, so a write that answers
     * with the right status but persists nothing is caught. Reads by id, the one field a write
     * cannot move - anonymization rewrites the email and every other identifying column.
     *
     * @throws \RuntimeException
     */
    public function readPersistedCustomer(CustomerTransfer $customerTransfer): CustomerTransfer
    {
        $idCustomer = $customerTransfer->getIdCustomer();
        $persistedCustomerTransfer = $this->getCustomerDataHelper()
            ->getCustomerFacade()
            ->findCustomerById((new CustomerTransfer())->setIdCustomer($idCustomer));

        if ($persistedCustomerTransfer === null) {
            throw new RuntimeException(sprintf('No customer is stored under id `%s`.', (string)$idCustomer));
        }

        return $persistedCustomerTransfer;
    }

    protected function getCustomerDataHelper(): CustomerDataHelper
    {
        /** @var \SprykerTest\Shared\Customer\Helper\CustomerDataHelper $customerDataHelper */
        $customerDataHelper = $this->getModule('\\' . CustomerDataHelper::class);

        return $customerDataHelper;
    }

    protected function getMailCaptureHelper(): MailCaptureHelper
    {
        /** @var \SprykerTest\Zed\Mail\Helper\MailCaptureHelper $mailCaptureHelper */
        $mailCaptureHelper = $this->getModule('\\' . MailCaptureHelper::class);

        return $mailCaptureHelper;
    }

    public function getCustomerAddresses(CustomerTransfer $customerTransfer): Response
    {
        return $this->handleApiRequest('GET', $this->addressCollectionUri($customerTransfer));
    }

    public function getCustomerAddress(CustomerTransfer $customerTransfer, string $addressUuid): Response
    {
        return $this->handleApiRequest('GET', $this->addressUri($customerTransfer, $addressUuid));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function postCustomerAddress(CustomerTransfer $customerTransfer, array $attributes): Response
    {
        return $this->handleApiRequest(
            'POST',
            $this->addressCollectionUri($customerTransfer),
            $this->encodeJsonApiBody(static::RESOURCE_ADDRESSES, $attributes),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchCustomerAddress(CustomerTransfer $customerTransfer, string $addressUuid, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->addressUri($customerTransfer, $addressUuid),
            $this->encodeJsonApiBody(static::RESOURCE_ADDRESSES, $attributes, $addressUuid),
        );
    }

    public function deleteCustomerAddress(CustomerTransfer $customerTransfer, string $addressUuid): Response
    {
        return $this->handleApiRequest('DELETE', $this->addressUri($customerTransfer, $addressUuid));
    }

    /**
     * A payload the schema accepts in full, so a test that wants one field rejected overrides just
     * that field and knows nothing else can be the cause.
     *
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    public function buildAddressAttributes(array $override = []): array
    {
        return $override + [
            AddressTransfer::SALUTATION => static::SALUTATION,
            AddressTransfer::FIRST_NAME => 'Thomas',
            AddressTransfer::LAST_NAME => 'Bell',
            AddressTransfer::ADDRESS1 => 'Julie-Wolfthorn-Strasse',
            AddressTransfer::ADDRESS2 => '1',
            AddressTransfer::ADDRESS3 => 'c/o Reception',
            AddressTransfer::COMPANY => 'Spryker Systems GmbH',
            AddressTransfer::PHONE => '+49 30 1234567',
            AddressTransfer::COMMENT => static::ADDRESS_COMMENT,
            AddressTransfer::CITY => 'Berlin',
            AddressTransfer::ZIP_CODE => '10115',
            AddressTransfer::ISO2_CODE => static::ISO2_CODE,
            AddressTransfer::IS_DEFAULT_SHIPPING => false,
            AddressTransfer::IS_DEFAULT_BILLING => false,
        ];
    }

    protected function addressCollectionUri(CustomerTransfer $customerTransfer): string
    {
        return sprintf('/customers/%s/addresses', $customerTransfer->getCustomerReference());
    }

    protected function addressUri(CustomerTransfer $customerTransfer, string $addressUuid): string
    {
        return sprintf('%s/%s', $this->addressCollectionUri($customerTransfer), $addressUuid);
    }

    /**
     * A customer carrying every profile field the resource answers, so a response can round-trip
     * them rather than reporting half the profile as absent. The shared
     * {@see \SprykerTest\ApiPlatform\Helper\ApiLoginHelper::arrangeAuthenticatedCustomer()} builds
     * a minimal one, and other modules depend on it staying that way.
     */
    public function arrangeAuthenticatedCustomerWithFullProfile(): CustomerTransfer
    {
        $customerTransfer = $this->getCustomerDataHelper()->haveCustomer([
            CustomerTransfer::SALUTATION => static::SALUTATION,
            CustomerTransfer::GENDER => static::VALID_GENDER,
            CustomerTransfer::PHONE => static::VALID_PHONE,
            CustomerTransfer::DATE_OF_BIRTH => static::VALID_DATE_OF_BIRTH,
        ]);

        $this->getApiLoginHelper()->actingAsCustomer($customerTransfer);

        return $customerTransfer;
    }

    public function getCustomers(): Response
    {
        return $this->handleApiRequest('GET', static::URI_CUSTOMER_COLLECTION);
    }

    public function getCustomer(CustomerTransfer $customerTransfer): Response
    {
        return $this->handleApiRequest('GET', $this->customerUri($customerTransfer));
    }

    /**
     * @param array<string> $relationshipNames
     */
    public function getCustomersIncluding(array $relationshipNames): Response
    {
        return $this->handleApiRequest('GET', $this->withInclude(static::URI_CUSTOMER_COLLECTION, $relationshipNames));
    }

    /**
     * @param array<string> $relationshipNames
     */
    public function getCustomerIncluding(CustomerTransfer $customerTransfer, array $relationshipNames): Response
    {
        return $this->handleApiRequest('GET', $this->withInclude($this->customerUri($customerTransfer), $relationshipNames));
    }

    /**
     * @param array<string> $relationshipNames
     */
    protected function withInclude(string $uri, array $relationshipNames): string
    {
        return sprintf('%s?include=%s', $uri, implode(',', $relationshipNames));
    }

    /**
     * @param array<string, mixed> $override
     */
    public function postCustomerRegistration(array $override = []): Response
    {
        return $this->handleApiRequest(
            'POST',
            static::URI_CUSTOMER_COLLECTION,
            $this->encodeJsonApiBody(static::RESOURCE_CUSTOMERS, $this->buildRegistrationAttributes($override)),
        );
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function patchCustomer(CustomerTransfer $customerTransfer, array $attributes): Response
    {
        return $this->handleApiRequest(
            'PATCH',
            $this->customerUri($customerTransfer),
            $this->encodeJsonApiBody(
                static::RESOURCE_CUSTOMERS,
                $attributes,
                $customerTransfer->getCustomerReference(),
            ),
        );
    }

    public function deleteCustomer(CustomerTransfer $customerTransfer): Response
    {
        return $this->handleApiRequest('DELETE', $this->customerUri($customerTransfer));
    }

    /**
     * A registration payload the schema accepts in full, so a test that wants one field rejected
     * overrides just that field and knows nothing else can be the cause.
     *
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    public function buildRegistrationAttributes(array $override = []): array
    {
        return $override + [
            CustomerTransfer::EMAIL => uniqid('customer', true) . '@spryker.local',
            CustomerTransfer::GENDER => static::VALID_GENDER,
            CustomerTransfer::SALUTATION => static::SALUTATION,
            CustomerTransfer::FIRST_NAME => static::VALID_FIRST_NAME,
            CustomerTransfer::LAST_NAME => static::VALID_LAST_NAME,
            CustomerTransfer::PHONE => static::VALID_PHONE,
            CustomerTransfer::DATE_OF_BIRTH => static::VALID_DATE_OF_BIRTH,
            CustomerTransfer::PASSWORD => static::VALID_PASSWORD,
            'confirmPassword' => static::VALID_PASSWORD,
            'acceptedTerms' => true,
        ];
    }

    protected function customerUri(CustomerTransfer $customerTransfer): string
    {
        return static::URI_CUSTOMER_COLLECTION . '/' . $customerTransfer->getCustomerReference();
    }

    protected function getApiLoginHelper(): ApiLoginHelper
    {
        /** @var \SprykerTest\ApiPlatform\Helper\ApiLoginHelper $apiLoginHelper */
        $apiLoginHelper = $this->getModule('\\' . ApiLoginHelper::class);

        return $apiLoginHelper;
    }

    /**
     * Drives the real activation leg, so what follows runs against a factor the stack enrolled and
     * a code the stack issued.
     *
     * @return string The code the enrolment issued.
     */
    public function arrangePendingEmailFactor(): string
    {
        $this->postActivateFactor(static::FACTOR_EMAIL);

        return $this->latestIssuedCode();
    }

    public function arrangeActiveEmailFactor(): void
    {
        $this->postVerifyFactor(static::FACTOR_EMAIL, $this->arrangePendingEmailFactor());
    }

    /**
     * Unenrolling needs a code the factor issued while it was already active, which only the
     * trigger leg produces.
     */
    public function arrangeTriggeredCodeForActiveEmailFactor(): string
    {
        $this->arrangeActiveEmailFactor();
        $this->postTriggerFactor(static::FACTOR_EMAIL);

        return $this->latestIssuedCode();
    }

    public function postTriggerFactor(string $factor): Response
    {
        return $this->postFactorRequest(static::URI_FACTOR_TRIGGER, static::RESOURCE_FACTOR_TRIGGER, $factor);
    }

    public function postActivateFactor(string $factor): Response
    {
        return $this->postFactorRequest(static::URI_FACTOR_ACTIVATE, static::RESOURCE_FACTOR_ACTIVATE, $factor);
    }

    public function postDeactivateFactor(string $factor, ?string $code = null): Response
    {
        return $this->postFactorRequest(static::URI_FACTOR_DEACTIVATE, static::RESOURCE_FACTOR_DEACTIVATE, $factor, $code);
    }

    public function postVerifyFactor(string $factor, ?string $code = null): Response
    {
        return $this->postFactorRequest(static::URI_FACTOR_VERIFY, static::RESOURCE_FACTOR_VERIFY, $factor, $code);
    }

    /**
     * The code the stack put in the most recent factor mail. Reading it back out of the captured
     * `MailTransfer` is the only way a test learns a code, so a test that verifies with it is
     * proving the factor issued that exact code.
     *
     * @throws \RuntimeException
     */
    public function latestIssuedCode(): string
    {
        $mailTransfer = $this->latestFactorMail();

        if ($mailTransfer === null) {
            throw new RuntimeException('The multi-factor authentication factor sent no mail, so no code was issued.');
        }

        $code = $mailTransfer->getMultiFactorAuth()?->getMultiFactorAuthCode()?->getCode();

        if ($code === null || $code === '') {
            throw new RuntimeException('The captured factor mail carries no code.');
        }

        return $code;
    }

    /**
     * The status the types resource reports for the email factor, which is how a test sees that an
     * activation, verification or deactivation took effect.
     */
    public function readEmailFactorStatus(): ?string
    {
        return $this->readFactorStatuses()[static::FACTOR_EMAIL] ?? null;
    }

    public function getFactorTypes(): Response
    {
        return $this->handleApiRequest('GET', static::URI_FACTOR_TYPES);
    }

    /**
     * Every factor the types resource reports, keyed by factor name.
     *
     * @return array<string, string>
     */
    public function readFactorStatuses(): array
    {
        $response = $this->handleApiRequest('GET', static::URI_FACTOR_TYPES);

        /** @var array{data?: array<array{attributes: array{type: string, status: string}}>} $document */
        $document = json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $statuses = [];
        foreach ($document['data'] ?? [] as $resource) {
            $statuses[$resource['attributes']['type']] = $resource['attributes']['status'];
        }

        return $statuses;
    }

    protected function postFactorRequest(string $uri, string $resource, string $factor, ?string $code = null): Response
    {
        return $this->handleApiRequest(
            'POST',
            $uri,
            $this->encodeJsonApiBody($resource, [static::ATTRIBUTE_FACTOR_TYPE => $factor]),
            $code === null ? [] : [static::HEADER_CODE => $code],
        );
    }
}
