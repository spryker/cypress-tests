<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\ApiPlatform\BackendApi\Integration;

use SprykerApiTest\Glue\ApiPlatform\ApiPlatformBackendApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\BackendApiTestCase;
use SprykerTest\ApiPlatform\Test\OpenApiDocumentAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Yaml\Yaml;

/**
 * The OpenAPI document of the real `GLUE_BACKEND` application, produced by the complete factory chain the
 * bundle's compiler passes wire, over every generated Backend resource. Isolated unit tests cannot see a
 * dangling `$ref`, a decorator order that misbehaves on one resource, or an operation the chain fails to join to
 * its metadata; a structurally consistent document over the real resource set can.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group ApiPlatform
 * @group BackendApi
 * @group Integration
 * @group OpenApiDocumentBackendApiTest
 * Add your own group annotations below this line
 */
class OpenApiDocumentBackendApiTest extends BackendApiTestCase
{
    use OpenApiDocumentAssertionsTrait;

    protected const string URL_DOCUMENTATION = '/docs';

    protected const string URL_DOCUMENTATION_OPENAPI_30 = '/docs?spec_version=3.0.0';

    protected const string HEADER_ACCEPT = 'Accept';

    protected const string MEDIA_TYPE_OPENAPI_JSON = 'application/vnd.openapi+json';

    protected const string PARAMETER_ERROR_FORMATS = 'api_platform.error_formats';

    protected const string COMMAND_OPENAPI_EXPORT = 'api:openapi:export';

    protected const string INPUT_COMMAND = 'command';

    protected const string OPTION_YAML = '--yaml';

    protected const string OPTION_SPEC_VERSION = '--spec-version';

    protected const string SPEC_VERSION_OPENAPI_30 = '3.0.0';

    protected const string OPENAPI_VERSION_30_PREFIX = '3.0.';

    protected const string OPENAPI_VERSION_31_PREFIX = '3.';

    protected const string KEY_OPENAPI = 'openapi';

    protected ApiPlatformBackendApiIntegrationTester $tester;

    public function testGivenTheBackendApplicationWhenRequestingTheDocumentThenEveryReferenceResolvesAndEveryOperationIsCovered(): void
    {
        // Act
        $document = $this->requestDocument(static::URL_DOCUMENTATION);

        // Assert
        $this->assertStringStartsWith(static::OPENAPI_VERSION_31_PREFIX, $document[static::KEY_OPENAPI] ?? '');
        $this->assertOpenApiDocumentReferencesResolve($document);
        $this->assertOpenApiDocumentCoversEveryOperation($document);
        $this->assertOpenApiDocumentErrorResponsesCarryTheGlueApiError($document, $this->getErrorMediaTypes());
        $this->assertOpenApiDocumentRendersNullableCode($document, false);
    }

    public function testGivenOpenApi30WhenRequestingTheDocumentThenItStaysConsistentInTheDraft4WireFormat(): void
    {
        // Act
        $document = $this->requestDocument(static::URL_DOCUMENTATION_OPENAPI_30);

        // Assert
        $this->assertStringStartsWith(static::OPENAPI_VERSION_30_PREFIX, $document[static::KEY_OPENAPI] ?? '');
        $this->assertOpenApiDocumentReferencesResolve($document);
        $this->assertOpenApiDocumentCoversEveryOperation($document);
        $this->assertOpenApiDocumentErrorResponsesCarryTheGlueApiError($document, $this->getErrorMediaTypes());
        $this->assertOpenApiDocumentRendersNullableCode($document, true);
    }

    public function testGivenTheExportCommandWhenDumpingOpenApi30AsYamlThenTheDocumentIsConsistent(): void
    {
        // Arrange
        $application = new Application($this->getTestKernel());
        $application->setAutoExit(false);
        $applicationTester = new ApplicationTester($application);

        // Act
        $exitCode = $applicationTester->run([
            static::INPUT_COMMAND => static::COMMAND_OPENAPI_EXPORT,
            static::OPTION_YAML => true,
            static::OPTION_SPEC_VERSION => static::SPEC_VERSION_OPENAPI_30,
        ]);

        // Assert
        $this->assertSame(Command::SUCCESS, $exitCode, $applicationTester->getDisplay());
        $document = Yaml::parse($applicationTester->getDisplay());
        $this->assertIsArray($document);
        $this->assertStringStartsWith(static::OPENAPI_VERSION_30_PREFIX, $document[static::KEY_OPENAPI] ?? '');
        $this->assertOpenApiDocumentReferencesResolve($document);
        $this->assertOpenApiDocumentCoversEveryOperation($document);
        $this->assertOpenApiDocumentErrorResponsesCarryTheGlueApiError($document, $this->getErrorMediaTypes());
        $this->assertOpenApiDocumentRendersNullableCode($document, true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function requestDocument(string $uri): array
    {
        $response = $this->handleApiRequest('GET', $uri, null, [static::HEADER_ACCEPT => static::MEDIA_TYPE_OPENAPI_JSON]);
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string)$response->getContent());

        $document = json_decode((string)$response->getContent(), true);
        $this->assertIsArray($document);

        return $document;
    }

    /**
     * @return array<string>
     */
    protected function getErrorMediaTypes(): array
    {
        /** @var array<string, array<string>> $errorFormats */
        $errorFormats = $this->getContainer()->getParameter(static::PARAMETER_ERROR_FORMATS);

        return array_values(array_unique(array_merge(...array_values($errorFormats))));
    }
}
