<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Unit;

use Codeception\Test\Unit;
use LogicException;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use SprykerApiPlatformTest\Glue\ApiPlatform\ApiOperationAvailability;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group ApiPlatform
 * @group Unit
 * @group ApiOperationAvailabilityTest
 * Add your own group annotations below this line
 */
class ApiOperationAvailabilityTest extends Unit
{
    protected const string VERB_GET = 'GET';

    protected const string VERB_POST = 'POST';

    protected const string URI_TEMPLATE_SHOPPING_LISTS = '/shopping-lists';

    protected const string URI_TEMPLATE_GIFT_CARDS = '/gift-cards';

    protected const string FORMAT_SUFFIX_METADATA = '{._format}';

    protected const string FORMAT_SUFFIX_ROUTE = '.{_format}';

    protected const string VERB_HEAD = 'HEAD';

    protected const string TEST_METHOD_WITH_OPERATIONS = 'testWithOperations';

    protected const string TEST_METHOD_WITHOUT_OPERATIONS = 'testWithoutOperations';

    public function testGivenEveryDeclaredOperationIsServedWhenFindingUnservedOperationsThenNoneIsReturned(): void
    {
        // Arrange
        $declaredOperations = [new CoversApiOperation(static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS)];
        $servedOperations = [[static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS], [static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS]];

        // Act
        $unservedOperations = (new ApiOperationAvailability())->findUnservedOperations($declaredOperations, $servedOperations);

        // Assert
        $this->assertSame([], $unservedOperations);
    }

    public function testGivenAnOperationOfAResourceTheApplicationDoesNotServeWhenFindingUnservedOperationsThenItIsReturned(): void
    {
        // Arrange
        $declaredOperations = [new CoversApiOperation(static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS), new CoversApiOperation(static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS)];
        $servedOperations = [[static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS]];

        // Act
        $unservedOperations = (new ApiOperationAvailability())->findUnservedOperations($declaredOperations, $servedOperations);

        // Assert
        $this->assertSame([sprintf('%s %s', static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS)], $unservedOperations);
    }

    public function testGivenThePathIsServedOnlyForAnotherVerbWhenFindingUnservedOperationsThenTheDeclaredOperationIsReturned(): void
    {
        // Arrange
        $declaredOperations = [new CoversApiOperation(static::VERB_POST, static::URI_TEMPLATE_SHOPPING_LISTS)];
        $servedOperations = [[static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS]];

        // Act
        $unservedOperations = (new ApiOperationAvailability())->findUnservedOperations($declaredOperations, $servedOperations);

        // Assert
        $this->assertSame([sprintf('%s %s', static::VERB_POST, static::URI_TEMPLATE_SHOPPING_LISTS)], $unservedOperations);
    }

    public function testGivenTheDeclarationAndTheRouteSpellTheFormatSuffixDifferentlyWhenFindingUnservedOperationsThenTheOperationIsServed(): void
    {
        // Arrange
        $declaredOperations = [new CoversApiOperation(static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS . static::FORMAT_SUFFIX_METADATA)];
        $servedOperations = [[static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS . static::FORMAT_SUFFIX_ROUTE]];

        // Act
        $unservedOperations = (new ApiOperationAvailability())->findUnservedOperations($declaredOperations, $servedOperations);

        // Assert
        $this->assertSame([], $unservedOperations);
    }

    public function testGivenARepeatedAttributeWhenReadingDeclaredOperationsThenEveryDeclarationIsReturned(): void
    {
        // Arrange
        $testCase = new class {
            #[CoversApiOperation('GET', '/shopping-lists')]
            #[CoversApiOperation('POST', '/shopping-lists')]
            public function testWithOperations(): void
            {
            }
        };

        // Act
        $declaredOperations = (new ApiOperationAvailability())->getDeclaredOperations($testCase, static::TEST_METHOD_WITH_OPERATIONS);

        // Assert
        $this->assertSame(
            [[static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS], [static::VERB_POST, static::URI_TEMPLATE_SHOPPING_LISTS]],
            array_map(fn (CoversApiOperation $operation): array => [$operation->verb, $operation->uriTemplate], $declaredOperations),
        );
    }

    public function testGivenAMethodWithoutTheAttributeWhenReadingDeclaredOperationsThenNoneIsReturned(): void
    {
        // Arrange
        $testCase = new class {
            public function testWithoutOperations(): void
            {
            }
        };

        // Act
        $declaredOperations = (new ApiOperationAvailability())->getDeclaredOperations($testCase, static::TEST_METHOD_WITHOUT_OPERATIONS);

        // Assert
        $this->assertSame([], $declaredOperations);
    }

    public function testGivenRoutesWithAndWithoutMethodsWhenCollectingServedOperationsThenEachMethodIsServedAndNoneMeansGet(): void
    {
        // Arrange
        $routeCollection = new RouteCollection();
        $routeCollection->add('any_verb', new Route(static::URI_TEMPLATE_GIFT_CARDS));
        $routeCollection->add('two_verbs', new Route(static::URI_TEMPLATE_SHOPPING_LISTS, methods: [static::VERB_GET, static::VERB_HEAD]));

        // Act
        $servedOperations = (new ApiOperationAvailability())->collectServedOperations($this->createRouter($routeCollection));

        // Assert
        $this->assertSame(
            [[static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS], [static::VERB_GET, static::URI_TEMPLATE_SHOPPING_LISTS], [static::VERB_HEAD, static::URI_TEMPLATE_SHOPPING_LISTS]],
            $servedOperations,
        );
    }

    public function testGivenARouterWithoutRoutesWhenCollectingServedOperationsThenItFailsInsteadOfSkippingEveryTest(): void
    {
        // Arrange
        $router = $this->createRouter(new RouteCollection());

        // Assert
        $this->expectException(LogicException::class);

        // Act
        (new ApiOperationAvailability())->collectServedOperations($router);
    }

    public function testGivenTheSameUnservedOperationDeclaredInAnotherCaseWhenFindingUnservedOperationsThenItIsReturnedOnceInUpperCase(): void
    {
        // Arrange
        $declaredOperations = [new CoversApiOperation(strtolower(static::VERB_GET), static::URI_TEMPLATE_GIFT_CARDS), new CoversApiOperation(static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS)];

        // Act
        $unservedOperations = (new ApiOperationAvailability())->findUnservedOperations($declaredOperations, []);

        // Assert
        $this->assertSame([sprintf('%s %s', static::VERB_GET, static::URI_TEMPLATE_GIFT_CARDS)], $unservedOperations);
    }

    protected function createRouter(RouteCollection $routeCollection): RouterInterface
    {
        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routeCollection);

        return $router;
    }
}
