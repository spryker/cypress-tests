<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Vertex\Helper;

use Codeception\Module;
use Codeception\TestInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Psr\Http\Message\RequestInterface;
use SprykerEco\Client\Vertex\VertexClient;
use SprykerEco\Zed\Vertex\Business\VertexBusinessFactory;
use SprykerEco\Zed\Vertex\VertexDependencyProvider;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Lets a test decide what the external Vertex tax service answers, so resources backed by it can be
 * exercised on the docker-free host lane.
 *
 * The seam is the Guzzle client alone. The Vertex client, the Taxamo API client that builds the
 * request URI and headers, the response mapping, the error-code mapping, the Zed tax ID validator
 * with its configuration resolution and history persistence, the Client to Zed request and the
 * JSON:API envelope all still run for real — only the bytes on the wire are canned.
 *
 * The stub is registered for the Zed business factory only: the Glue leg has to keep the real
 * client so the Client to Zed request is dispatched rather than short-circuited.
 *
 * An unqueued response is an error rather than a default, so a test that reaches the tax service
 * without meaning to fails instead of passing on a fabricated answer.
 *
 * Enable it alongside {@see \SprykerTest\Shared\Testify\Helper\DependencyHelper}, which carries the
 * binding.
 */
class VertexTransportStubHelper extends Module
{
    use DependencyHelperTrait;

    protected MockHandler $transportHandler;

    public function _before(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->transportHandler = new MockHandler();

        $stubTransportVertexFactory = new StubTransportVertexFactory();
        $stubTransportVertexFactory->setHttpClient(
            new Client(['handler' => HandlerStack::create($this->transportHandler)]),
        );

        $vertexClient = new VertexClient();
        $vertexClient->setFactory($stubTransportVertexFactory);

        $this->getDependencyHelper()->setDependency(
            VertexDependencyProvider::CLIENT_VERTEX,
            $vertexClient,
            VertexBusinessFactory::class,
        );
    }

    /**
     * @param array<string, mixed> $body The decoded body the tax service would answer with.
     */
    public function stubTaxServiceResponse(array $body, int $statusCode = Response::HTTP_OK): void
    {
        $this->transportHandler->append(
            new GuzzleResponse($statusCode, [], (string)json_encode($body)),
        );
    }

    public function stubTaxServiceTransportFailure(Throwable $reason): void
    {
        $this->transportHandler->append($reason);
    }

    public function getLastTaxServiceRequest(): ?RequestInterface
    {
        return $this->transportHandler->getLastRequest();
    }
}
