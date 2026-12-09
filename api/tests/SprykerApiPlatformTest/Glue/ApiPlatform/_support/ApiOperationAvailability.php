<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform;

use LogicException;
use ReflectionMethod;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Coverage\UriTemplateNormalizer;
use Symfony\Component\Routing\RouterInterface;

/**
 * Tells which of the operations a test declares the application does not serve. Both sides go
 * through the coverage gate's normalizer, because the attribute spells the format suffix
 * `{._format}` and the generated route spells it `.{_format}`.
 */
class ApiOperationAvailability
{
    protected const string OPERATION_KEY_PATTERN = '%s %s';

    protected const string DEFAULT_ROUTE_VERB = 'GET';

    /**
     * @return array<\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation>
     */
    public function getDeclaredOperations(object $testCase, string $methodName): array
    {
        $declaredOperations = [];

        foreach ((new ReflectionMethod($testCase, $methodName))->getAttributes(CoversApiOperation::class) as $attribute) {
            $declaredOperations[] = $attribute->newInstance();
        }

        return $declaredOperations;
    }

    /**
     * @throws \LogicException
     *
     * @return array<array{0: string, 1: string}> Verb and path of every route; a route without methods serves GET.
     */
    public function collectServedOperations(RouterInterface $router): array
    {
        $servedOperations = [];

        foreach ($router->getRouteCollection() as $route) {
            foreach ($route->getMethods() ?: [static::DEFAULT_ROUTE_VERB] as $verb) {
                $servedOperations[] = [$verb, $route->getPath()];
            }
        }

        // An application without routes is broken, not one without these resources: skipping
        // every test would turn that into a green run.
        if ($servedOperations === []) {
            throw new LogicException('The booted application has no routes, so no test can tell which operations it serves.');
        }

        return $servedOperations;
    }

    /**
     * @param array<\Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation> $declaredOperations
     * @param array<array{0: string, 1: string}> $servedOperations Verb and path of every route the application serves.
     *
     * @return array<string> `<VERB> <uriTemplate>` of every declared operation that is not served.
     */
    public function findUnservedOperations(array $declaredOperations, array $servedOperations): array
    {
        $servedOperationKeys = [];

        foreach ($servedOperations as [$verb, $path]) {
            $servedOperationKeys[$this->buildOperationKey($verb, $path)] = true;
        }

        $unservedOperations = [];

        foreach ($declaredOperations as $declaredOperation) {
            if (isset($servedOperationKeys[$this->buildOperationKey($declaredOperation->verb, $declaredOperation->uriTemplate)])) {
                continue;
            }

            $unservedOperations[] = sprintf(static::OPERATION_KEY_PATTERN, strtoupper($declaredOperation->verb), $declaredOperation->uriTemplate);
        }

        return array_values(array_unique($unservedOperations));
    }

    protected function buildOperationKey(string $verb, string $uriTemplate): string
    {
        return sprintf(static::OPERATION_KEY_PATTERN, strtoupper($verb), UriTemplateNormalizer::normalize($uriTemplate));
    }
}
