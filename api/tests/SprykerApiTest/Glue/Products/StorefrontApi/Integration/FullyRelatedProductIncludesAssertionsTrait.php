<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Products\StorefrontApi\Integration;

use Symfony\Component\HttpFoundation\Response;

/**
 * Eight operations answer the abstract or the concrete product shape, and each of them owes every
 * include the shape declares. They all request the includes of the product
 * {@see \SprykerApiTest\Glue\Products\Helper\FullyRelatedProductDataHelper::arrangeFullyRelatedProduct()}
 * seeded, and assert each one against the ids the fixture expects.
 */
trait FullyRelatedProductIncludesAssertionsTrait
{
    /**
     * @param array<string, array<string>> $includedIdsByRelationshipName
     */
    protected function buildEveryIncludeQuery(array $includedIdsByRelationshipName): string
    {
        return 'include=' . implode(',', array_keys($includedIdsByRelationshipName));
    }

    /**
     * @param array<string, array<string>> $includedIdsByRelationshipName
     */
    protected function assertEveryRelationshipIsIncluded(Response $response, array $includedIdsByRelationshipName): void
    {
        foreach ($includedIdsByRelationshipName as $relationshipName => $includedIds) {
            $this->assertIncludedRelationship($response, $relationshipName, $includedIds);
        }
    }
}
