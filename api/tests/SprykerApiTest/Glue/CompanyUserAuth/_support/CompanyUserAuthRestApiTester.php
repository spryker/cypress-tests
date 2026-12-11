<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\CompanyUserAuth;

use SprykerTest\Glue\Testify\Tester\ApiEndToEndTester;

/**
 * Inherited Methods
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause()
 *
 * @SuppressWarnings(\SprykerApiTest\Glue\CompanyUserAuth\PHPMD)
 */
class CompanyUserAuthRestApiTester extends ApiEndToEndTester
{
    use _generated\CompanyUserAuthRestApiTesterActions;

    /**
     * @var string
     */
    private const ACCESS_TOKEN_JSON_PATH = '$.data.attributes.accessToken';

    /**
     * @var string
     */
    private const REFRESH_TOKEN_JSON_PATH = '$.data.attributes.refreshToken';

    public function seeResponseHasAccessToken(): void
    {
        $this->assertNotEmpty($this->getDataFromResponseByJsonPath(static::ACCESS_TOKEN_JSON_PATH));
    }

    public function seeResponseHasRefreshToken(): void
    {
        $this->assertNotEmpty($this->getDataFromResponseByJsonPath(static::REFRESH_TOKEN_JSON_PATH));
    }

    public function dontSeeResponseHasAccessToken(): void
    {
        $this->assertFalse($this->getDataFromResponseByJsonPath(static::ACCESS_TOKEN_JSON_PATH));
    }

    public function dontSeeResponseHasRefreshToken(): void
    {
        $this->assertFalse($this->getDataFromResponseByJsonPath(static::REFRESH_TOKEN_JSON_PATH));
    }

    public function grabAccessTokenFromResponse(): ?string
    {
        return $this->getDataFromResponseByJsonPath(static::ACCESS_TOKEN_JSON_PATH);
    }
}
