<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Orders\StorefrontApi\Integration;

use Generated\Shared\Transfer\ReturnReasonSearchCollectionTransfer;
use Generated\Shared\Transfer\ReturnReasonSearchTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiRequiredResponseAttributes;
use SprykerApiTest\Glue\Orders\OrdersApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drives the return-reasons resource end to end over the docker-free host lane. The search backend
 * is the one collaborator with no host-lane equivalent, so the adapter answers with a canned
 * formatted result; the query plugin, the expanders, the SalesReturnSearch client, the provider and
 * the serializer all run for real.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiTest
 * @group Glue
 * @group Orders
 * @group StorefrontApi
 * @group Integration
 * @group ReturnReasonsStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class ReturnReasonsStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    /**
     * @uses \Spryker\Client\SalesReturnSearch\Plugin\Elasticsearch\ResultFormatter\ReturnReasonSearchResultFormatterPlugin::NAME
     */
    protected const string SEARCH_RESULT_RETURN_REASON_COLLECTION = 'ReturnReasonCollection';

    protected const string URI_RETURN_REASONS = '/return-reasons';

    protected const string RETURN_REASON_NAME = 'Damaged on arrival';

    protected const int RETURN_REASON_COUNT = 1;

    protected OrdersApiIntegrationTester $tester;

    #[CoversApiOperation('GET', '/return-reasons')]
    #[CoversApiRequiredResponseAttributes]
    public function testGivenAnIndexedReturnReasonWhenTheReturnReasonCollectionIsRequestedThenItIsReturned(): void
    {
        // Arrange
        $this->tester->stubSearchResult([
            static::SEARCH_RESULT_RETURN_REASON_COLLECTION => (new ReturnReasonSearchCollectionTransfer())
                ->addReturnReason(
                    (new ReturnReasonSearchTransfer())->setName(static::RETURN_REASON_NAME),
                )
                ->setNbResults(static::RETURN_REASON_COUNT),
        ]);

        // Act
        $response = $this->tester->handleApiRequest('GET', static::URI_RETURN_REASONS);

        // Assert
        $this->assertRespondsWithStatus($response, Response::HTTP_OK);

        $data = $this->decodeJsonApi($response)[static::JSON_API_KEY_DATA];

        $this->assertCount(static::RETURN_REASON_COUNT, $data);
        $this->assertSame(static::RETURN_REASON_NAME, $data[0][static::JSON_API_KEY_ATTRIBUTES]['reason']);
        $this->assertResponseAttributes($response, ['reason' => static::RETURN_REASON_NAME]);
    }
}
