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
 * Full-layer integration for the multi-factor-auth-type-activate resource.
 *
 * Enrolment is gated on the registered factor plugin chain, and an empty chain rejects every
 * factor name alike with the same 400/5906 an unknown name gets. A suite that only asserted the
 * rejection would therefore pass against a chain that registers nothing, so the enrolment case
 * here asserts the positive outcome: `email` is accepted, the factor moves to pending, and the
 * factor itself mails a code.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group MultiFactorAuthTypeActivateStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthTypeActivateStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Customer\Helper\CustomerFixtureHelper::FACTOR_EMAIL
     */
    protected const string FACTOR_EMAIL = 'email';

    /**
     * Nothing else is registered on this project, so a factor name outside the stack is a name the
     * plugin chain must reject.
     */
    protected const string FACTOR_NOT_REGISTERED = 'authenticator-app';

    protected const string STATUS_LABEL_PENDING = 'activation is pending';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate')]
    #[CoversApiRequestAttributes]
    public function testGivenTheEmailFactorIsRegisteredWhenItIsActivatedThenItTurnsPendingAndMailsACode(): void
    {
        // Arrange
        $customerTransfer = $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame(static::STATUS_LABEL_PENDING, $this->tester->readEmailFactorStatus());

        $mailTransfer = $this->tester->latestFactorMail();
        $this->assertNotNull($mailTransfer, 'The email factor did not mail, so it never took part in the activation.');
        $this->assertNotSame('', $this->tester->latestIssuedCode());
        $this->assertSame(
            [$customerTransfer->getEmail()],
            array_map(
                static fn ($mailRecipientTransfer): ?string => $mailRecipientTransfer->getEmail(),
                $mailTransfer->getRecipients()->getArrayCopy(),
            ),
            'The code has to go to the account the factor belongs to.',
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyFactorNameWhenItIsActivatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postActivateFactor('');

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_MISSING,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_MISSING,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_BAD_REQUEST)]
    public function testGivenAFactorOutsideThePluginChainWhenItIsActivatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_NOT_REGISTERED);

        // Assert — paired with the enrolment case above, this pins the chain to exactly `email`.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheEmailFactorIsAlreadyEnrolledWhenItIsActivatedAgainThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_VERIFY_FAILED,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_VERIFY_FAILED,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_INTERNAL_SERVER_ERROR)]
    public function testGivenTheCodeCannotBeDeliveredWhenTheEmailFactorIsActivatedThenItRespondsInternalServerError(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeFailingCodeDelivery();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert — the delivery failure is reported as a send error, not leaked as a raw exception.
        $this->assertJsonApiError(
            $response,
            Response::HTTP_INTERNAL_SERVER_ERROR,
            MultiFactorAuthConfig::RESPONSE_SENDING_CODE_ERROR,
            MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_ERROR,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheCodeSendLimitIsReachedWhenTheEmailFactorIsActivatedThenItRespondsTooManyRequestsAndMailsNoCode(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeCodeSendLimitReached();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_TOO_MANY_REQUESTS,
            MultiFactorAuthConfig::RESPONSE_SENDING_CODE_LIMIT_REACHED,
            MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_LIMIT_REACHED,
        );
        $this->assertSame(0, $this->tester->countFactorMails());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenTheEmailFactorIsActivatedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->haveCustomer();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-activate', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenTheEmailFactorIsActivatedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postActivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
