<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\HealthCheck\StorefrontApi\Integration;

use Generated\Shared\Transfer\HealthCheckResponseTransfer;
use Generated\Shared\Transfer\HealthCheckServiceResponseTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\HealthCheck\Api\Storefront\Reader\HealthCheckReaderInterface;
use SprykerApiTest\Glue\HealthCheck\HealthCheckApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the health-check resource: the real firewall lets the anonymous
 * request through and the real HealthCheck provider answers from the registered plugins.
 *
 * The host lane leaves health checks disabled, which the resource reports as HTTP 403 with the
 * explanation mirrored into the body — the same envelope every other case uses. The healthy,
 * unknown-service and unhealthy cases are unreachable with the lane's real plugins, so they are
 * driven through a stubbed reader; the status still travels the whole response pipeline, including
 * the subscriber that maps the transfer's status code onto the HTTP response.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group HealthCheck
 * @group StorefrontApi
 * @group Integration
 * @group HealthCheckStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class HealthCheckStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string ATTRIBUTE_STATUS = 'status';

    protected const string ATTRIBUTE_STATUS_CODE = 'statusCode';

    protected const string ATTRIBUTE_MESSAGE = 'message';

    protected const string MESSAGE_DISABLED = 'HealthCheck endpoints are disabled for all applications.';

    protected const string MESSAGE_SERVICES_NOT_FOUND = 'Requested services not found.';

    protected const string STATUS_HEALTHY = 'healthy';

    protected const string STATUS_UNHEALTHY = 'unhealthy';

    protected const string SERVICE_NAME = 'storage';

    protected const string UNKNOWN_SERVICE_QUERY = '/health-check?services=not-a-service';

    protected HealthCheckApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/health-check', Response::HTTP_FORBIDDEN)]
    public function testGivenHealthChecksAreDisabledWhenTheReportIsRequestedThenTheDisabledStateIsMirroredIntoTheBody(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', '/health-check');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_FORBIDDEN);

        $attributes = $this->getFirstResourceAttributes($response);

        $this->assertSame(Response::HTTP_FORBIDDEN, $attributes[static::ATTRIBUTE_STATUS_CODE]);
        $this->assertSame(static::MESSAGE_DISABLED, $attributes[static::ATTRIBUTE_MESSAGE]);
        $this->assertNull($attributes[static::ATTRIBUTE_STATUS]);
    }

    #[CoversApiOperation('GET', '/health-check')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenEveryServiceIsHealthyWhenTheReportIsRequestedThenOkIsReturned(): void
    {
        // Arrange
        $this->stubHealthCheckReader(
            (new HealthCheckResponseTransfer())
                ->setStatus(static::STATUS_HEALTHY)
                ->setStatusCode(Response::HTTP_OK)
                ->addHealthCheckServiceResponse(
                    (new HealthCheckServiceResponseTransfer())
                        ->setName(static::SERVICE_NAME)
                        ->setStatus(true),
                ),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', '/health-check');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->getFirstResourceAttributes($response);

        $this->assertSame(static::STATUS_HEALTHY, $attributes[static::ATTRIBUTE_STATUS]);
        $this->assertSame(Response::HTTP_OK, $attributes[static::ATTRIBUTE_STATUS_CODE]);
        $this->assertResponseAttributes($response, [
            'status' => static::STATUS_HEALTHY,
            'statusCode' => Response::HTTP_OK,
            'healthCheckServiceResponses' => [['name' => static::SERVICE_NAME, 'status' => true, 'message' => null]],
        ]);
    }

    #[CoversApiOperation('GET', '/health-check', Response::HTTP_BAD_REQUEST)]
    public function testGivenAnUnknownServiceIsRequestedWhenTheReportIsRequestedThenBadRequestIsReturned(): void
    {
        // Arrange
        $this->stubHealthCheckReader(
            (new HealthCheckResponseTransfer())
                ->setStatusCode(Response::HTTP_BAD_REQUEST)
                ->setMessage(static::MESSAGE_SERVICES_NOT_FOUND),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', static::UNKNOWN_SERVICE_QUERY);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_BAD_REQUEST);

        $attributes = $this->getFirstResourceAttributes($response);

        $this->assertSame(Response::HTTP_BAD_REQUEST, $attributes[static::ATTRIBUTE_STATUS_CODE]);
        $this->assertSame(static::MESSAGE_SERVICES_NOT_FOUND, $attributes[static::ATTRIBUTE_MESSAGE]);
    }

    #[CoversApiOperation('GET', '/health-check', Response::HTTP_SERVICE_UNAVAILABLE)]
    public function testGivenAServiceIsUnhealthyWhenTheReportIsRequestedThenServiceUnavailableIsReturned(): void
    {
        // Arrange
        $this->stubHealthCheckReader(
            (new HealthCheckResponseTransfer())
                ->setStatus(static::STATUS_UNHEALTHY)
                ->setStatusCode(Response::HTTP_SERVICE_UNAVAILABLE)
                ->addHealthCheckServiceResponse(
                    (new HealthCheckServiceResponseTransfer())
                        ->setName(static::SERVICE_NAME)
                        ->setStatus(false),
                ),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', '/health-check');

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_SERVICE_UNAVAILABLE);

        $attributes = $this->getFirstResourceAttributes($response);

        $this->assertSame(static::STATUS_UNHEALTHY, $attributes[static::ATTRIBUTE_STATUS]);
        $this->assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $attributes[static::ATTRIBUTE_STATUS_CODE]);
    }

    protected function stubHealthCheckReader(HealthCheckResponseTransfer $healthCheckResponseTransfer): void
    {
        $reader = $this->createMock(HealthCheckReaderInterface::class);
        $reader->method('processHealthCheck')->willReturn($healthCheckResponseTransfer);

        $this->setService(HealthCheckReaderInterface::class, $reader);
    }
}
