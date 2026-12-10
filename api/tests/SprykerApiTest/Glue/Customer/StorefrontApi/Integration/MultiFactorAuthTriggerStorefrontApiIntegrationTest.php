<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\Glue\MultiFactorAuth\MultiFactorAuthConfig;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the multi-factor-auth-trigger resource.
 *
 * Re-sending is only meaningful if a new code actually reaches the account, so the success case
 * asserts a second factor mail arrives, addressed to the customer, carrying a code that differs
 * from the enrolment one — not merely that the request was accepted.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group MultiFactorAuthTriggerStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthTriggerStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Customer\Helper\CustomerFixtureHelper::FACTOR_EMAIL
     */
    protected const string FACTOR_EMAIL = 'email';

    protected const string STATUS_LABEL_ACTIVE = 'activated';

    protected const int MAIL_COUNT_AFTER_ENROLMENT = 1;

    protected const int MAIL_COUNT_AFTER_TRIGGER = 2;

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger')]
    #[CoversApiRequestAttributes]
    public function testGivenTheEmailFactorIsEnrolledWhenACodeIsTriggeredThenAFreshCodeIsMailedToTheCustomer(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();
        $enrolmentCode = $this->tester->latestIssuedCode();
        $this->assertSame(static::MAIL_COUNT_AFTER_ENROLMENT, $this->tester->countFactorMails());

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame(static::MAIL_COUNT_AFTER_TRIGGER, $this->tester->countFactorMails(), 'The factor sent no second mail, so no code was re-issued.');
        $this->assertNotSame($enrolmentCode, $this->tester->latestIssuedCode(), 'A re-send has to issue a new code, not repeat the enrolment one.');

        $mailTransfer = $this->tester->latestFactorMail();
        $this->assertSame(
            [$customerTransfer->getEmail()],
            array_map(
                static fn ($mailRecipientTransfer): ?string => $mailRecipientTransfer->getEmail(),
                $mailTransfer->getRecipients()->getArrayCopy(),
            ),
        );

        // The factor stays enrolled — a re-send is not an enrolment change.
        $this->assertSame(static::STATUS_LABEL_ACTIVE, $this->tester->readEmailFactorStatus());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyFactorNameWhenACodeIsTriggeredThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postTriggerFactor('');

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_MISSING,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_MISSING,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheEmailFactorIsNotEnrolledWhenACodeIsTriggeredThenNothingIsMailed(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert — a factor that is merely registered, not enrolled, must not be able to mail.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
        );
        $this->assertSame(0, $this->tester->countFactorMails());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheEmailFactorOnlyAwaitsVerificationWhenACodeIsTriggeredThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangePendingEmailFactor();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_INTERNAL_SERVER_ERROR)]
    public function testGivenTheCodeCannotBeDeliveredWhenACodeIsTriggeredThenItRespondsInternalServerError(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();
        $this->tester->arrangeFailingCodeDelivery();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert — the delivery failure is reported as a send error, not leaked as a raw exception.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_INTERNAL_SERVER_ERROR,
            MultiFactorAuthConfig::RESPONSE_SENDING_CODE_ERROR,
            MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_ERROR,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheCodeSendLimitIsReachedWhenACodeIsTriggeredThenItRespondsTooManyRequestsAndMailsNoCode(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();
        $this->tester->arrangeCodeSendLimitReached();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_TOO_MANY_REQUESTS,
            MultiFactorAuthConfig::RESPONSE_SENDING_CODE_LIMIT_REACHED,
            MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_LIMIT_REACHED,
        );
        $this->assertSame(static::MAIL_COUNT_AFTER_ENROLMENT, $this->tester->countFactorMails());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenACodeIsTriggeredThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->haveCustomer();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-trigger', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenACodeIsTriggeredThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postTriggerFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
