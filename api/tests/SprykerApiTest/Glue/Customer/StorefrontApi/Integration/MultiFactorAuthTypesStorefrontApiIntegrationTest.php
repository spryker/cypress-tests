<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Customer\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\Customer\CustomerApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the multi-factor-auth-types resource.
 *
 * The collection is assembled from the registered factor plugin chain, so an empty chain answers
 * 200 with an empty collection — a shape that looks healthy and would let a test pass while
 * documenting that no factor exists. Every case here therefore names the `email` factor the
 * project registers and asserts it is present, so the suite fails rather than passes if the chain
 * ever resolves empty again.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Customer
 * @group StorefrontApi
 * @group Integration
 * @group MultiFactorAuthTypesStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthTypesStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerApiTest\Glue\Customer\Helper\CustomerFixtureHelper::FACTOR_EMAIL
     */
    protected const string FACTOR_EMAIL = 'email';

    protected const string STATUS_LABEL_INACTIVE = 'deactivated';

    protected const string STATUS_LABEL_PENDING = 'activation is pending';

    protected const string STATUS_LABEL_ACTIVE = 'activated';

    protected CustomerApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/multi-factor-auth-types')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAuthenticatedCustomerWhenTheFactorsAreListedThenTheRegisteredEmailFactorIsReturnedAsInactive(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->getFactorTypes();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $document = $this->decodeJsonApi($response);
        $this->assertNotSame([], $document['data'], 'The factor plugin chain resolved empty, so no factor can ever be activated.');
        $this->assertSame(
            [static::FACTOR_EMAIL => static::STATUS_LABEL_INACTIVE],
            $this->tester->readFactorStatuses(),
            'The listed factors must be exactly the ones the project registers.',
        );
        $this->assertResponseAttributes($response, ['status' => static::STATUS_LABEL_INACTIVE]);
    }

    #[CoversApiOperation('GET', '/multi-factor-auth-types')]
    public function testGivenTheEmailFactorAwaitsVerificationWhenTheFactorsAreListedThenItIsReportedAsPending(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangePendingEmailFactor();

        // Act
        $statuses = $this->tester->readFactorStatuses();

        // Assert
        $this->assertSame(static::STATUS_LABEL_PENDING, $statuses[static::FACTOR_EMAIL] ?? null);
    }

    #[CoversApiOperation('GET', '/multi-factor-auth-types')]
    public function testGivenTheEmailFactorIsEnrolledWhenTheFactorsAreListedThenItIsReportedAsActive(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();
        $this->tester->arrangeActiveEmailFactor();

        // Act
        $statuses = $this->tester->readFactorStatuses();

        // Assert
        $this->assertSame(static::STATUS_LABEL_ACTIVE, $statuses[static::FACTOR_EMAIL] ?? null);
    }

    #[CoversApiOperation('GET', '/multi-factor-auth-types', Response::HTTP_FORBIDDEN)]
    public function testGivenNoAccessTokenWhenTheFactorsAreListedThenItRespondsForbidden(): void
    {
        // Arrange
        $this->tester->haveCustomer();

        // Act
        $response = $this->tester->getFactorTypes();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);
    }

    #[CoversApiOperation('GET', '/multi-factor-auth-types', Response::HTTP_UNAUTHORIZED)]
    public function testGivenAnInvalidAccessTokenWhenTheFactorsAreListedThenItRespondsUnauthorized(): void
    {
        // Arrange
        $this->tester->haveCustomer();
        $this->tester->actingWithInvalidToken();

        // Act
        $response = $this->tester->getFactorTypes();

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_UNAUTHORIZED);
    }
}
