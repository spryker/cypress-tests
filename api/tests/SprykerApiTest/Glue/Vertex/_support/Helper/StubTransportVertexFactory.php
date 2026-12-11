<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Vertex\Helper;

use GuzzleHttp\ClientInterface;
use Spryker\Client\Kernel\AbstractDependencyProvider;
use SprykerEco\Client\Vertex\VertexDependencyProvider;
use SprykerEco\Client\Vertex\VertexFactory;

/**
 * The real Vertex client factory with only its HTTP transport swapped. Everything the factory
 * builds above the transport — the Taxamo API client, the tax ID validator, the Zed stub — is the
 * production object.
 *
 * {@see \SprykerEco\Client\Vertex\VertexFactory::createHttpClient()} constructs its Guzzle client
 * inline, so overriding that one method is the only seam the module offers.
 */
class StubTransportVertexFactory extends VertexFactory
{
    protected ClientInterface $httpClient;

    public function setHttpClient(ClientInterface $httpClient): void
    {
        $this->httpClient = $httpClient;
    }

    public function createHttpClient(): ClientInterface
    {
        return $this->httpClient;
    }

    /**
     * The dependency-provider resolver derives the module from the factory's own class name, which
     * this test-only subclass does not match, so the real Vertex provider is named directly.
     */
    protected function resolveDependencyProvider(): AbstractDependencyProvider
    {
        return new VertexDependencyProvider();
    }
}
