<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiPlatformTest\Glue\ApiPlatform\Helper;

use Codeception\Module;
use Generated\Shared\DataBuilder\GiftCardBuilder;
use Generated\Shared\Transfer\GiftCardTransfer;
use PHPUnit\Framework\Assert;
use Spryker\Zed\GiftCard\Business\GiftCardFacade;
use SprykerTest\Shared\Testify\Helper\LocatorHelperTrait;

/**
 * Persists a gift card, as `\SprykerTest\Zed\GiftCard\Helper\GiftCardHelper` does, in an application
 * that may not install spryker/gift-card: gift cards ship with the B2C shops only. That helper cannot
 * be enabled there, because Codeception refuses to start a suite whose module class is missing.
 *
 * Without the module the calling test is skipped. The application that serves everything (suite) sets
 * `API_PLATFORM_TESTS_REQUIRE_SERVED_OPERATIONS=1`, and there the test fails instead.
 */
class GiftCardDataHelper extends Module
{
    use LocatorHelperTrait;

    protected const string SKIP_MESSAGE = 'The application does not install spryker/gift-card, so this test does not apply to it.';

    protected const string REQUIRED_MESSAGE_PATTERN = '%s=1: the application must install spryker/gift-card.';

    /**
     * @param array<string, mixed> $seedData
     */
    public function haveGiftCard(array $seedData = []): GiftCardTransfer
    {
        $this->skipWithoutGiftCard();

        $giftCardTransfer = (new GiftCardBuilder($seedData))->build();
        $giftCardTransfer->setIdGiftCard(null);

        $this->getLocator()->giftCard()->facade()->create($giftCardTransfer);

        return $giftCardTransfer;
    }

    /**
     * Builds the seed after the skip: an application without spryker/gift-card can still generate a
     * `GiftCardTransfer` from another module's declaration, and that one has no `name` property.
     */
    public function haveActiveGiftCard(string $name, int $value, string $currencyIsoCode): GiftCardTransfer
    {
        $this->skipWithoutGiftCard();

        return $this->haveGiftCard([
            GiftCardTransfer::NAME => $name,
            GiftCardTransfer::VALUE => $value,
            GiftCardTransfer::CURRENCY_ISO_CODE => $currencyIsoCode,
            GiftCardTransfer::IS_ACTIVE => true,
        ]);
    }

    protected function skipWithoutGiftCard(): void
    {
        if ($this->isGiftCardInstalled()) {
            return;
        }

        if (getenv(ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS) === '1') {
            Assert::fail(sprintf(static::REQUIRED_MESSAGE_PATTERN, ApiOperationAvailabilityHelper::ENV_REQUIRE_SERVED_OPERATIONS));
        }

        Assert::markTestSkipped(static::SKIP_MESSAGE);
    }

    protected function isGiftCardInstalled(): bool
    {
        return class_exists(GiftCardFacade::class);
    }
}
