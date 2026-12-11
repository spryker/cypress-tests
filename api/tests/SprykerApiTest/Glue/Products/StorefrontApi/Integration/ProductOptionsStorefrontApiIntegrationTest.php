<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Generated\Shared\Transfer\ContentTypeAccessTransfer;
use Generated\Shared\Transfer\CustomerAccessTransfer;
use Generated\Shared\Transfer\ProductOptionGroupTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\CustomerAccess\CustomerAccessConfig;
use Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface;
use Spryker\Zed\Kernel\Locator;
use SprykerApiTest\Glue\Products\ProductsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Products
 * @group StorefrontApi
 * @group Integration
 * @group ProductOptionsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductOptionsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_ABSTRACT_PRODUCT_OPTIONS = '/abstract-products/%s/product-options';

    protected const string ATTRIBUTE_SKU = 'sku';

    protected const string ATTRIBUTE_PRICE = 'price';

    protected const string ATTRIBUTE_OPTION_GROUP_NAME = 'optionGroupName';

    protected const string ATTRIBUTE_OPTION_NAME = 'optionName';

    protected const string ATTRIBUTE_CURRENCY_ISO_CODE = 'currencyIsoCode';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/abstract-products/{abstractProductSku}/product-options')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnAbstractProductWithAProductOptionWhenGetProductOptionsThenItRespondsWithTheOptionValue(): void
    {
        // Arrange
        $this->arrangeUnrestrictedContentTypeForAnonymousCustomer(CustomerAccessConfig::CONTENT_TYPE_PRICE);

        $productConcreteTransfer = $this->tester->arrangePublishedProduct();
        $abstractProductSku = $productConcreteTransfer->getAbstractSkuOrFail();
        $storeTransfer = $this->tester->getLocator()->store()->facade()->getCurrentStore();

        $productOptionValueTransfer = $this->tester->haveProductOptionValueForAbstractProduct(
            $abstractProductSku,
            $storeTransfer,
            [ProductOptionGroupTransfer::FK_TAX_SET => $this->tester->haveTaxSet()->getIdTaxSetOrFail()],
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_ABSTRACT_PRODUCT_OPTIONS, $abstractProductSku));

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $collection = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(1, $collection);

        $attributes = $collection[0][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame($productOptionValueTransfer->getSkuOrFail(), $attributes[static::ATTRIBUTE_SKU]);
        $this->assertSame(
            $storeTransfer->getDefaultCurrencyIsoCodeOrFail(),
            $attributes[static::ATTRIBUTE_CURRENCY_ISO_CODE],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_CURRENCY_ISO_CODE => $storeTransfer->getDefaultCurrencyIsoCodeOrFail(),
        ]);
        // The price comes from the published money value, and both names from the glossary.
        $this->assertResponseAttributesPresent($response, [
            static::ATTRIBUTE_PRICE,
            static::ATTRIBUTE_OPTION_GROUP_NAME,
            static::ATTRIBUTE_OPTION_NAME,
        ]);
    }

    /**
     * The storage reader drops every option price unless the requesting customer holds
     * `SeePricePermissionPlugin`, which an anonymous customer only gets from a published
     * unauthenticated-customer-access row — and the lane's database template ships none.
     *
     * The publisher is driven through its facade rather than the publish helper: its listener is
     * registered with the Event module and refuses to run inside the transaction every test is
     * wrapped in.
     */
    protected function arrangeUnrestrictedContentTypeForAnonymousCustomer(string $contentType): void
    {
        $this->tester->haveCustomerAccess([
            CustomerAccessTransfer::CONTENT_TYPE_ACCESS => [
                [
                    ContentTypeAccessTransfer::CONTENT_TYPE => $contentType,
                    ContentTypeAccessTransfer::IS_RESTRICTED => false,
                ],
            ],
        ]);

        $this->getCustomerAccessStorageFacade()->publish();
        $this->tester->resetStorageCaches();
    }

    protected function getCustomerAccessStorageFacade(): CustomerAccessStorageFacadeInterface
    {
        /** @var \Spryker\Zed\CustomerAccessStorage\Business\CustomerAccessStorageFacadeInterface $facade */
        $facade = Locator::getInstance()->customerAccessStorage()->facade();

        return $facade;
    }
}
