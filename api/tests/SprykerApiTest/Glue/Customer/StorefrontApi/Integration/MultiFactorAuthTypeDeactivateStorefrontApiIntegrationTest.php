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
 * Full-layer integration for the multi-factor-auth-type-deactivate resource.
 *
 * Unenrolling an active factor needs a code the factor has just issued, which only a real trigger
 * produces, so the success case drives the whole enrol-verify-trigger chain first and then checks
 * the factor is reported inactive again afterwards.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group MultiFactorAuthTypeDeactivateStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthTypeDeactivateStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Customer\Helper\CustomerFixtureHelper::FACTOR_EMAIL
     */
    protected const string FACTOR_EMAIL = 'email';

    /**
     * Never issued: the generator only ever produces codes above the zero-padded minimum.
     */
    protected const string CODE_NEVER_ISSUED = '000000';

    protected const string STATUS_LABEL_INACTIVE = 'deactivated';

    protected const string STATUS_LABEL_ACTIVE = 'activated';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate')]
    #[CoversApiRequestAttributes]
    public function testGivenAFreshlyTriggeredCodeWhenTheActiveEmailFactorIsDeactivatedThenItBecomesInactive(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $triggeredCode = $this->tester->arrangeTriggeredCodeForActiveEmailFactor();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL, $triggeredCode);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_NO_CONTENT);
        $this->assertSame(static::STATUS_LABEL_INACTIVE, $this->tester->readEmailFactorStatus());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_FORBIDDEN)]
    public function testGivenACodeTheEmailFactorNeverIssuedWhenTheActiveFactorIsDeactivatedThenItStaysActive(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL, static::CODE_NEVER_ISSUED);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_CODE_INVALID,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_CODE_INVALID,
        );
        $this->assertSame(static::STATUS_LABEL_ACTIVE, $this->tester->readEmailFactorStatus());
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_FORBIDDEN)]
    public function testGivenNoCodeHeaderWhenTheActiveEmailFactorIsDeactivatedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_FORBIDDEN,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_CODE_MISSING,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_CODE_MISSING,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnEmptyFactorNameWhenItIsDeactivatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act — the factor name is resolved before the code header, so no header is needed here.
        $response = $this->tester->postDeactivateFactor('');

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_MISSING,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_MISSING,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_BAD_REQUEST)]
    public function testGivenTheEmailFactorIsNotEnrolledWhenItIsDeactivatedThenItRespondsBadRequest(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL, static::CODE_NEVER_ISSUED);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
            MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND,
        );
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenTheEmailFactorIsDeactivatedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->haveCustomer();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('POST', '/multi-factor-auth-type-deactivate', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenTheEmailFactorIsDeactivatedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->postDeactivateFactor(static::FACTOR_EMAIL);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
