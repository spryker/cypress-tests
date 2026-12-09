<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\Carts\StorefrontApi\Integration;

use Generated\Shared\Transfer\RestCartsAttributesTransfer;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiOperation;
use Spryker\ApiPlatform\Contract\Attribute\CoversApiValidation;
use Spryker\ApiPlatform\Contract\Attribute\Rule;
use Spryker\Shared\Price\PriceConfig;
use SprykerApiPlatformTest\Glue\Carts\CartsApiIntegrationTester;
use SprykerTest\ApiPlatform\Test\JsonApiResponseAssertionsTrait;
use SprykerTest\ApiPlatform\Test\StorefrontApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * The validation surface of the carts resource, exercised against both operations whose validation
 * group activates the constraints. The four `NotBlank` rules the create group carries are
 * independent of one another, so a single payload with every required attribute blank proves all
 * four at once.
 *
 * Auto-generated group annotations
 *
 * @group SprykerApiPlatformTest
 * @group Glue
 * @group Carts
 * @group StorefrontApi
 * @group Integration
 * @group CartsValidationStorefrontApiIntegrationTest
 * Add your own group annotations below this line
 */
class CartsValidationStorefrontApiIntegrationTest extends StorefrontApiTestCase
{
    use JsonApiResponseAssertionsTrait;

    protected const string CART_NAME_BLANK = '';

    protected const string PRICE_MODE_BLANK = '';

    protected const string CURRENCY_BLANK = '';

    protected const string STORE_BLANK = '';

    protected CartsApiIntegrationTester $tester;

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('carts', 'priceMode', 'NotBlank')]
    #[CoversApiValidation('carts', 'currency', 'NotBlank')]
    #[CoversApiValidation('carts', 'store', 'NotBlank')]
    #[CoversApiValidation('carts', 'name', 'NotBlank')]
    public function testGivenEveryRequiredAttributeBlankWhenPostCartThenAllOfThemAreRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::PRICE_MODE => static::PRICE_MODE_BLANK, RestCartsAttributesTransfer::CURRENCY => static::CURRENCY_BLANK, RestCartsAttributesTransfer::STORE => static::STORE_BLANK, RestCartsAttributesTransfer::NAME => static::CART_NAME_BLANK]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::PRICE_MODE);
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::CURRENCY);
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::STORE);
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::NAME);
    }

    #[CoversApiOperation('POST', '/carts', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('carts', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameOverItsMaximumWhenPostCartThenItIsRejected(): void
    {
        // Arrange
        $this->tester->arrangeAuthenticatedCustomer();

        // Act
        $response = $this->tester->postCart([RestCartsAttributesTransfer::PRICE_MODE => PriceConfig::PRICE_MODE_GROSS, RestCartsAttributesTransfer::CURRENCY => $this->tester->getCurrentCurrencyCode(), RestCartsAttributesTransfer::STORE => $this->tester->getCurrentStoreName(), RestCartsAttributesTransfer::NAME => $this->tester->buildOverlongCartName()]);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('carts', 'name', 'NotBlank')]
    public function testGivenABlankNameWhenPatchCartThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartName(static::CART_NAME_BLANK);

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::NAME);
    }

    #[CoversApiOperation('PATCH', '/carts/{uuid}', Response::HTTP_UNPROCESSABLE_ENTITY, code: self::RESPONSE_CODE_VALIDATION)]
    #[CoversApiValidation('carts', 'name', Rule::LENGTH_MAX)]
    public function testGivenANameOverItsMaximumWhenPatchCartThenItIsRejected(): void
    {
        // Act
        $response = $this->patchCartName($this->tester->buildOverlongCartName());

        // Assert
        $this->assertValidationFailedForAttribute($response, RestCartsAttributesTransfer::NAME);
    }

    protected function patchCartName(string $name): Response
    {
        $this->tester->arrangeAuthenticatedCustomer();
        $cartUuid = $this->tester->arrangeCart();

        return $this->tester->patchCart($cartUuid, [RestCartsAttributesTransfer::NAME => $name]);
    }
}
