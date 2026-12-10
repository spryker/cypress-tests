<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\QuoteRequests\StorefrontApi\Integration;

use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequestAttributes;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use Spryker\Shared\QuoteRequest\QuoteRequestConfig;
use SprykerApiTest\Glue\QuoteRequests\QuoteRequestsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-layer integration for the quote-requests write surface: a persisted cart is turned into a
 * quote request and updated again, through the real Zed writer over the in-process RPC.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group QuoteRequests
 * @group StorefrontApi
 * @group Integration
 * @group QuoteRequestsStorefrontApiWriteIntegrationTest
 * Add your own group annotations below this line
 */
class QuoteRequestsStorefrontApiWriteIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string RESOURCE_TYPE = 'quote-requests';

    protected const string ATTRIBUTE_CART_UUID = 'cartUuid';

    protected const string ATTRIBUTE_METADATA = 'metadata';

    protected const string ATTRIBUTE_STATUS = 'status';

    protected const string ATTRIBUTE_SHOWN_VERSION = 'shownVersion';

    protected const string METADATA_KEY_NOTE = 'note';

    protected const string METADATA_NOTE = 'Please deliver before noon';

    protected const string METADATA_KEY_DELIVERY_DATE = 'delivery_date';

    protected const string METADATA_DELIVERY_DATE = '2099-03-01';

    protected QuoteRequestsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/quote-requests')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenAPersistedCartWhenPostQuoteRequestThenItIsCreatedInDraftStatus(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $quoteTransfer = $this->tester->arrangePersistedCart($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'POST',
            '/quote-requests',
            $this->tester->encodeJsonApiBody(static::RESOURCE_TYPE, [
                static::ATTRIBUTE_CART_UUID => $quoteTransfer->getUuid(),
                static::ATTRIBUTE_METADATA => [
                    static::METADATA_KEY_NOTE => static::METADATA_NOTE,
                    static::METADATA_KEY_DELIVERY_DATE => static::METADATA_DELIVERY_DATE,
                ],
            ]),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_CREATED);

        $attributes = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA][static::JSON_API_KEY_ATTRIBUTES];
        $this->assertSame(QuoteRequestConfig::STATUS_DRAFT, $attributes[static::ATTRIBUTE_STATUS]);
        $this->assertArrayHasKey(static::ATTRIBUTE_SHOWN_VERSION, $attributes);
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_DRAFT,
            'shownVersion.metadata' => [
                static::METADATA_KEY_DELIVERY_DATE => static::METADATA_DELIVERY_DATE,
                static::METADATA_KEY_NOTE => static::METADATA_NOTE,
            ],
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
            'customer.customerReference' => $customerTransfer->getCustomerReference(),
            'customer.idCompanyUser' => $companyUserTransfer->getIdCompanyUser(),
            'customer.idCompany' => $companyUserTransfer->getFkCompany(),
            'customer.idCompanyBusinessUnit' => $companyUserTransfer->getFkCompanyBusinessUnit(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'isLatestVersionVisible',
            'shownVersion.cart',
            'shownVersion.createdAt',
            'shownVersion.version',
            'shownVersion.versionReference',
        ]);
    }

    #[CoversApiOperation('PATCH', '/quote-requests/{quoteRequestReference}')]
    #[CoversApiRequiredResponseAttributes]
    #[CoversApiRequestAttributes]
    public function testGivenADraftQuoteRequestWhenPatchItWithAnotherCartThenTheNewMetadataIsReturned(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->arrangeAuthenticatedCompanyUser();
        $customerTransfer = $companyUserTransfer->getCustomerOrFail();
        $quoteRequestTransfer = $this->tester->arrangeDraftQuoteRequest($companyUserTransfer);
        $quoteTransfer = $this->tester->arrangePersistedCart($companyUserTransfer);

        // Act
        $response = $this->tester->handleApiRequest(
            'PATCH',
            '/quote-requests/' . $quoteRequestTransfer->getQuoteRequestReference(),
            $this->tester->encodeJsonApiBody(
                static::RESOURCE_TYPE,
                [
                    static::ATTRIBUTE_CART_UUID => $quoteTransfer->getUuid(),
                    static::ATTRIBUTE_METADATA => [
                        static::METADATA_KEY_NOTE => static::METADATA_NOTE,
                        static::METADATA_KEY_DELIVERY_DATE => static::METADATA_DELIVERY_DATE,
                    ],
                ],
                $quoteRequestTransfer->getQuoteRequestReference(),
            ),
        );

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];
        $this->assertSame($quoteRequestTransfer->getQuoteRequestReference(), $data[static::JSON_API_KEY_ID]);
        $this->assertSame(
            static::METADATA_NOTE,
            $data[static::JSON_API_KEY_ATTRIBUTES][static::ATTRIBUTE_SHOWN_VERSION][static::ATTRIBUTE_METADATA][static::METADATA_KEY_NOTE],
        );
        $this->assertResponseAttributes($response, [
            static::ATTRIBUTE_STATUS => QuoteRequestConfig::STATUS_DRAFT,
            'shownVersion.metadata' => [
                static::METADATA_KEY_DELIVERY_DATE => static::METADATA_DELIVERY_DATE,
                static::METADATA_KEY_NOTE => static::METADATA_NOTE,
            ],
            'customer.firstName' => $customerTransfer->getFirstName(),
            'customer.lastName' => $customerTransfer->getLastName(),
            'customer.email' => $customerTransfer->getEmail(),
            'customer.customerReference' => $customerTransfer->getCustomerReference(),
            'customer.idCompanyUser' => $companyUserTransfer->getIdCompanyUser(),
            'customer.idCompany' => $companyUserTransfer->getFkCompany(),
            'customer.idCompanyBusinessUnit' => $companyUserTransfer->getFkCompanyBusinessUnit(),
        ]);
        $this->assertResponseAttributesPresent($response, [
            'createdAt',
            'versions',
            'isLatestVersionVisible',
            'shownVersion.cart',
            'shownVersion.createdAt',
            'shownVersion.version',
            'shownVersion.versionReference',
        ]);
    }
}
