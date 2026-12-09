<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Checkout\StorefrontApi\Integration;

use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use Generated\Api\Storefront\CheckoutDataStorefrontResource;
use Generated\Api\Storefront\CheckoutStorefrontResource;
use SprykerApiPlatformTest\Glue\Checkout\CheckoutApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Checkout
 * @group StorefrontApi
 * @group Integration
 * @group CheckoutRequestItemsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CheckoutRequestItemsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    protected const string PROPERTY_ITEMS = 'items';

    protected CheckoutApiIntegrationTester $tester;

    public function testGivenTheCheckoutResourceWhenItsItemsPropertyIsDescribedThenItIsNotWritable(): void
    {
        // Arrange
        $propertyMetadataFactory = $this->getPropertyMetadataFactory();

        // Act
        $apiProperty = $propertyMetadataFactory->create(CheckoutStorefrontResource::class, static::PROPERTY_ITEMS);

        // Assert
        $this->assertFalse($apiProperty->isWritable());
    }

    public function testGivenTheCheckoutDataResourceWhenItsItemsPropertyIsDescribedThenItIsNotWritable(): void
    {
        // Arrange
        $propertyMetadataFactory = $this->getPropertyMetadataFactory();

        // Act
        $apiProperty = $propertyMetadataFactory->create(CheckoutDataStorefrontResource::class, static::PROPERTY_ITEMS);

        // Assert
        $this->assertFalse($apiProperty->isWritable());
    }

    protected function getPropertyMetadataFactory(): PropertyMetadataFactoryInterface
    {
        /** @var \ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface $propertyMetadataFactory */
        $propertyMetadataFactory = $this->getService('api_platform.metadata.property.metadata_factory');

        return $propertyMetadataFactory;
    }
}
