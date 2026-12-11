<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use ArrayObject;
use Generated\Shared\Transfer\ProductLabelLocalizedAttributesTransfer;
use Generated\Shared\Transfer\ProductLabelTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Glue\ProductLabelsRestApi\ProductLabelsRestApiConfig;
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
 * @group ProductLabelsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ProductLabelsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string URI_PRODUCT_LABELS = '/product-labels';

    protected const string URI_PRODUCT_LABEL = '/product-labels/%s';

    protected const string UNKNOWN_PRODUCT_LABEL_ID = '999999';

    protected const string PRODUCT_LABEL_NAME = 'Storefront API label';

    protected const int PRODUCT_LABEL_POSITION = 3;

    protected const string PRODUCT_LABEL_FRONT_END_REFERENCE = 'storefront-api-label';

    protected const string ATTRIBUTE_ID_PRODUCT_LABEL = 'idProductLabel';

    protected const string ATTRIBUTE_NAME = 'name';

    protected const string ATTRIBUTE_IS_EXCLUSIVE = 'isExclusive';

    protected const string ATTRIBUTE_POSITION = 'position';

    protected const string ATTRIBUTE_FRONT_END_REFERENCE = 'frontEndReference';

    protected ProductsApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/product-labels/{idProductLabel}')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAPublishedProductLabelWhenGetProductLabelThenItRespondsWithItsAttributes(): void
    {
        // Arrange
        $this->tester->registerStorageEventSubscribers();

        $productLabelTransfer = $this->tester->haveProductLabel(
            [
                ProductLabelTransfer::IS_ACTIVE => true,
                ProductLabelTransfer::IS_EXCLUSIVE => false,
                ProductLabelTransfer::POSITION => static::PRODUCT_LABEL_POSITION,
                ProductLabelTransfer::FRONT_END_REFERENCE => static::PRODUCT_LABEL_FRONT_END_REFERENCE,
                // The dictionary publisher skips a label that is not assigned to the requesting store.
                ProductLabelTransfer::STORE_RELATION => $this->buildAllStoresRelation()->toArray(),
            ],
            // The `name` the resource answers is the label's localized attribute name, not the
            // label's own name, so it has to be seeded on the localized attributes.
            [ProductLabelLocalizedAttributesTransfer::NAME => static::PRODUCT_LABEL_NAME],
        );

        $this->tester->publishProductStorage();

        // Act
        $response = $this->tester->handleApiRequest(
            'GET',
            sprintf(static::URI_PRODUCT_LABEL, $productLabelTransfer->getIdProductLabelOrFail()),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];

        $this->assertSame(
            (string)$productLabelTransfer->getIdProductLabelOrFail(),
            $attributes[static::ATTRIBUTE_ID_PRODUCT_LABEL],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_NAME => static::PRODUCT_LABEL_NAME,
            static::ATTRIBUTE_IS_EXCLUSIVE => false,
            static::ATTRIBUTE_POSITION => static::PRODUCT_LABEL_POSITION,
            static::ATTRIBUTE_FRONT_END_REFERENCE => static::PRODUCT_LABEL_FRONT_END_REFERENCE,
        ]);
    }

    #[CoversApiOperation('GET', '/product-labels/{idProductLabel}', status: Response::HTTP_NOT_FOUND)]
    public function testGivenAnUnknownLabelIdWhenGetProductLabelThenItRespondsNotFound(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', sprintf(static::URI_PRODUCT_LABEL, static::UNKNOWN_PRODUCT_LABEL_ID));

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_NOT_FOUND,
            ProductLabelsRestApiConfig::RESPONSE_CODE_CANT_FIND_PRODUCT_LABEL,
            ProductLabelsRestApiConfig::RESPONSE_DETAIL_CANT_FIND_PRODUCT_LABEL,
        );
    }

    /**
     * The collection endpoint has no success response at all — it exists only to keep answering the
     * legacy 400 — so the one request proves both the operation and its declared status.
     */
    #[CoversApiOperation('GET', '/product-labels')]
    #[CoversApiOperation('GET', '/product-labels', status: Response::HTTP_BAD_REQUEST)]
    public function testGivenNoLabelIdWhenGetProductLabelCollectionThenItRespondsBadRequest(): void
    {
        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_PRODUCT_LABELS);

        // Assert
        $this->assertJsonApiError(
            $response,
            Response::HTTP_BAD_REQUEST,
            ProductLabelsRestApiConfig::RESPONSE_CODE_PRODUCT_LABEL_ID_IS_MISSING,
            ProductLabelsRestApiConfig::RESPONSE_DETAIL_PRODUCT_LABEL_ID_IS_MISSING,
        );
    }

    protected function buildAllStoresRelation(): StoreRelationTransfer
    {
        $storeTransfers = $this->tester->getLocator()->store()->facade()->getAllStores();

        return (new StoreRelationTransfer())
            ->setIdStores(array_map(
                static fn (StoreTransfer $storeTransfer): int => $storeTransfer->getIdStoreOrFail(),
                $storeTransfers,
            ))
            ->setStores(new ArrayObject($storeTransfers));
    }
}
