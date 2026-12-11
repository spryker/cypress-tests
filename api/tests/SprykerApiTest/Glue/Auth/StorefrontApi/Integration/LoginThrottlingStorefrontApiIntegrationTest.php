<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\Client\SecurityBlockerStorefrontCustomer\SecurityBlockerStorefrontCustomerConfig;
use SprykerApiTest\Glue\Auth\AuthApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proves the login throttling through the real storefront kernel: the request validator and after-action plugins
 * replayed by the API Platform bridge on `POST /access-tokens`, and the auto-registered subscriber on `POST /token`.
 * Unit tests construct these pieces directly and cannot show that they are wired.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Auth
 * @group StorefrontApi
 * @group Integration
 * @group LoginThrottlingStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class LoginThrottlingStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \SprykerTest\Glue\AuthRestApi\Helper\TokenDataHelper::CUSTOMER_PASSWORD
     */
    protected const string CUSTOMER_PASSWORD = '$SecureP@ssw0rd123#';

    protected const string WRONG_PASSWORD = 'wrong-password';

    /**
     * @uses \Spryker\Glue\SecurityBlockerRestApi\SecurityBlockerRestApiConfig::ERROR_RESPONSE_CODE_ACCOUNT_BLOCKED
     */
    protected const string ERROR_CODE_ACCOUNT_BLOCKED = '4401';

    protected AuthApiIntegrationTester $tester;

    /**
     * The pentest scenario: the limit is used up, then the correct password arrives from another source IP.
     */
    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenTheAccountLimitIsReachedWhenTheCorrectPasswordArrivesFromAnotherIpThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $email = (string)$this->tester->arrangeConfirmedCustomer()->getEmail();
        $accountNumberOfAttempts = $this->getAccountNumberOfAttempts();

        for ($i = 0; $i < $accountNumberOfAttempts; $i++) {
            $this->assertRespondsWithStatus(
                $this->postAccessTokenFromIp(sprintf('203.0.113.%d', $i), $email, static::WRONG_PASSWORD),
                Response::HTTP_UNAUTHORIZED,
            );
        }

        // Act
        $response = $this->postAccessTokenFromIp('198.51.100.7', $email, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_TOO_MANY_REQUESTS);
        $this->assertSame(static::ERROR_CODE_ACCOUNT_BLOCKED, json_decode((string)$response->getContent(), true)['errors'][0]['code'] ?? null);
    }

    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenALockedAccountWhenACaseVariantOfTheEmailIsPostedThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $email = (string)$this->tester->arrangeConfirmedCustomer()->getEmail();
        $accountNumberOfAttempts = $this->getAccountNumberOfAttempts();

        for ($i = 0; $i < $accountNumberOfAttempts; $i++) {
            $this->tester->postAccessToken($email, static::WRONG_PASSWORD);
        }

        // Act
        $response = $this->tester->postAccessToken(sprintf(' %s ', mb_strtoupper($email)), static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_TOO_MANY_REQUESTS);
    }

    /**
     * API Platform authenticates the exact `username` attribute, while the attributes transfer the security blocker
     * reads also maps `Username` and keeps the last key. A decoy in the alias key must not move the attempt to another
     * account.
     */
    #[CoversApiOperation('POST', '/access-tokens', Response::HTTP_TOO_MANY_REQUESTS)]
    public function testGivenADecoyInTheAliasKeyOfEveryAttemptWhenTheAccountLimitIsReachedThenTheCorrectPasswordIsRejected(): void
    {
        // Arrange
        $email = (string)$this->tester->arrangeConfirmedCustomer()->getEmail();
        $accountNumberOfAttempts = $this->getAccountNumberOfAttempts();

        for ($i = 0; $i < $accountNumberOfAttempts; $i++) {
            $this->assertRespondsWithStatus(
                $this->postAccessTokenAttributesFromIp(sprintf('203.0.113.%d', $i), [
                    'username' => $email,
                    'Username' => sprintf('decoy-%d@example.com', $i),
                    'password' => static::WRONG_PASSWORD,
                ]),
                Response::HTTP_UNAUTHORIZED,
            );
        }

        // Act
        $response = $this->postAccessTokenFromIp('198.51.100.7', $email, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_TOO_MANY_REQUESTS);
    }

    #[CoversApiOperation('POST', '/access-tokens')]
    public function testGivenASuccessfulLoginWhenFailuresContinueThenTheAccountCounterStartedOver(): void
    {
        // Arrange
        $email = (string)$this->tester->arrangeConfirmedCustomer()->getEmail();
        $accountNumberOfAttempts = $this->getAccountNumberOfAttempts();

        for ($i = 0; $i < $accountNumberOfAttempts - 1; $i++) {
            $this->postAccessTokenFromIp(sprintf('203.0.113.%d', $i), $email, static::WRONG_PASSWORD);
        }

        $this->assertRespondsWithStatus($this->tester->postAccessToken($email, static::CUSTOMER_PASSWORD), Response::HTTP_CREATED);

        for ($i = 0; $i < $accountNumberOfAttempts - 1; $i++) {
            $this->postAccessTokenFromIp(sprintf('198.51.100.%d', $i), $email, static::WRONG_PASSWORD);
        }

        // Act
        $response = $this->postAccessTokenFromIp('192.0.2.200', $email, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);
    }

    /**
     * The OAuth password grant bypasses the Glue request validator plugins; it was not throttled before.
     */
    public function testGivenTheAccountLimitIsReachedWhenTheTokenEndpointIsCalledThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $email = (string)$this->tester->arrangeConfirmedCustomer()->getEmail();
        $accountNumberOfAttempts = $this->getAccountNumberOfAttempts();

        for ($i = 0; $i < $accountNumberOfAttempts; $i++) {
            $this->assertSame(Response::HTTP_BAD_REQUEST, $this->postPasswordGrant($email, static::WRONG_PASSWORD)->getStatusCode());
        }

        // Act
        $response = $this->postPasswordGrant($email, static::CUSTOMER_PASSWORD);

        // Assert
        $this->assertSame(Response::HTTP_TOO_MANY_REQUESTS, $response->getStatusCode());
        $this->assertSame('temporarily_unavailable', json_decode((string)$response->getContent(), true)['error'] ?? null);
    }

    /**
     * Read from the configuration, so the test follows whatever limit the environment sets.
     */
    protected function getAccountNumberOfAttempts(): int
    {
        return (new SecurityBlockerStorefrontCustomerConfig())
            ->getCustomerLoginRealmConfiguration()
            ->getAccountNumberOfAttemptsOrFail();
    }

    /**
     * Each attempt comes from its own client address, so the per-IP counter never reaches its limit and only the
     * account counter can block.
     */
    protected function postAccessTokenFromIp(string $ip, string $username, string $password): Response
    {
        return $this->postAccessTokenAttributesFromIp($ip, ['username' => $username, 'password' => $password]);
    }

    /**
     * @param array<string, string> $attributes
     */
    protected function postAccessTokenAttributesFromIp(string $ip, array $attributes): Response
    {
        $request = Request::create(
            rtrim(static::DEFAULT_BASE_URL, '/') . '/access-tokens',
            Request::METHOD_POST,
            [],
            [],
            [],
            ['REMOTE_ADDR' => $ip],
            $this->tester->encodeJsonApiBody('access-tokens', $attributes),
        );
        $request->headers->set('Accept', static::DEFAULT_ACCEPT_HEADER);
        $request->headers->set('Content-Type', static::DEFAULT_CONTENT_TYPE_HEADER);

        return $this->getTestKernel()->handle($request);
    }

    protected function postPasswordGrant(string $username, string $password): Response
    {
        $request = Request::create('/token', Request::METHOD_POST, [
            'grant_type' => 'password',
            'username' => $username,
            'password' => $password,
        ]);

        return $this->getTestKernel()->handle($request);
    }
}
