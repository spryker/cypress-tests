<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Auth;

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
 * @SuppressWarnings(\SprykerApiTest\Glue\Auth\PHPMD)
 */
class AuthRestApiTester extends ApiEndToEndTester
{
    use _generated\AuthRestApiTesterActions;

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

    public function seeIdCompanyUserEquals(string $expectedIdCompanyUser): void
    {
        $idCompanyUser = $this->grabIdCompanyUser();
        $this->assertNotNull($idCompanyUser);
        $this->assertEquals($idCompanyUser, $expectedIdCompanyUser);
    }

    public function seeIdCompanyUserIsNull(): void
    {
        $this->assertNull($this->grabIdCompanyUser());
    }

    private function grabIdCompanyUser(): ?string
    {
        return $this->getDataFromResponseByJsonPath('$.data.attributes.idCompanyUser');
    }
}
