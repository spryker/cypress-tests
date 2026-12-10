<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\GlueStorefrontApiApplication\StorefrontApi\Integration;

use Spryker\Glue\GlueStorefrontApiApplication\Api\Storefront\Provider\ApiCatalogStorefrontProvider;
use Spryker\Glue\GlueStorefrontApiApplication\Api\Storefront\Provider\McpServerCardStorefrontProvider;
use Spryker\Glue\GlueStorefrontApiApplication\Api\Storefront\Response\DiscoveryDocumentResponseBuilder;
use SprykerApiTest\Glue\GlueStorefrontApiApplication\GlueStorefrontApiApplicationApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the MCP discovery documents. They answer plain JSON, not JSON:API, so
 * they are excluded from the contract coverage and declare no covered operation. The not-found cases
 * replace the provider with the instance the container builds when no MCP server is configured.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group GlueStorefrontApiApplication
 * @group StorefrontApi
 * @group Integration
 * @group McpDiscoveryStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class McpDiscoveryStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    protected const string URI_SERVER_CARD = '/.well-known/mcp/server-card.json';

    protected const string URI_SERVER_CARD_OF_SERVER = '/.well-known/mcp/storefront/server-card.json';

    protected const string URI_SERVER_CARD_OF_UNKNOWN_SERVER = '/.well-known/mcp/unknown/server-card.json';

    protected const string URI_API_CATALOG = '/.well-known/api-catalog';

    protected const string SERVER_NAME = 'com.spryker/storefront';

    protected const string MEDIA_TYPE_SERVER_CARD = 'application/mcp-server-card+json';

    protected const string MEDIA_TYPE_LINKSET = 'application/linkset+json';

    protected GlueStorefrontApiApplicationApiIntegrationTester $tester;

    public function testGivenAConfiguredMcpServerWhenTheServerCardIsRequestedThenTheCardOfTheFirstServerIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SERVER_CARD);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringStartsWith(static::MEDIA_TYPE_SERVER_CARD, (string)$response->headers->get('Content-Type'));
        $this->assertSame(static::SERVER_NAME, $this->decodeDocument($response)['name']);
    }

    public function testGivenNoConfiguredMcpServerWhenTheServerCardIsRequestedThenNotFoundIsReturned(): void
    {
        // Arrange
        $this->setService(
            McpServerCardStorefrontProvider::class,
            new McpServerCardStorefrontProvider(new DiscoveryDocumentResponseBuilder()),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SERVER_CARD);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testGivenTheKeyOfAConfiguredMcpServerWhenItsServerCardIsRequestedThenItsCardIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SERVER_CARD_OF_SERVER);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(static::SERVER_NAME, $this->decodeDocument($response)['name']);
    }

    public function testGivenAnUnknownServerKeyWhenItsServerCardIsRequestedThenNotFoundIsReturned(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_SERVER_CARD_OF_UNKNOWN_SERVER);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testGivenAConfiguredMcpServerWhenTheApiCatalogIsRequestedThenTheLinksetListsTheServerCard(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_API_CATALOG);

        // Assert
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertStringStartsWith(static::MEDIA_TYPE_LINKSET, (string)$response->headers->get('Content-Type'));
        $this->assertStringContainsString(static::URI_SERVER_CARD, (string)json_encode($this->decodeDocument($response)['linkset'], JSON_UNESCAPED_SLASHES));
    }

    public function testGivenNoConfiguredMcpServerWhenTheApiCatalogIsRequestedThenNotFoundIsReturned(): void
    {
        // Arrange
        $this->setService(
            ApiCatalogStorefrontProvider::class,
            new ApiCatalogStorefrontProvider(new DiscoveryDocumentResponseBuilder()),
        );

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_API_CATALOG);

        // Assert
        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeDocument(Response $response): array
    {
        return json_decode((string)$response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
