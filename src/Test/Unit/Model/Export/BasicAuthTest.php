<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Model\Export;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Model\Export\BasicAuth
 */
class BasicAuthTest extends TestCase
{
    private BasicAuth $basicAuth;

    public function test_it_authenticates_the_user_with_valid_credentials(): void
    {
        $this->assertFalse(
            $this->basicAuth->authenticate('UnknownUser', 'OpenSesame'),
            'User should not be authenticated with a wrong username.'
        );

        $this->assertFalse(
            $this->basicAuth->authenticate('Aladdin', 'WrongPassword'),
            'User should not be authenticated with a wrong password.'
        );

        $this->assertFalse(
            $this->basicAuth->authenticate('UnknownUser', 'WrongPassword'),
            'User should not be authenticated with wrong credentials.'
        );

        $this->assertTrue(
            $this->basicAuth->authenticate('Aladdin', 'OpenSesame'),
            'User should be authenticated with correct credentials.'
        );
    }

    public function test_it_rejects_empty_incoming_credentials_when_configured(): void
    {
        $this->assertTrue($this->basicAuth->isConfigured());
        $this->assertFalse($this->basicAuth->authenticate('', ''));
        $this->assertFalse($this->basicAuth->authenticate('   ', '   '));
        $this->assertFalse($this->basicAuth->authenticate('', 'OpenSesame'));
        $this->assertFalse($this->basicAuth->authenticate('Aladdin', ''));
    }

    /**
     * @dataProvider unsetConfigProvider
     */
    public function test_it_fails_closed_when_configured_credentials_are_empty_or_unset(
        ?string $configuredUser,
        ?string $configuredPass,
        string $incomingUser,
        string $incomingPass
    ): void {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['factfinder/basic_auth_data_transfer/ff_upload_url_user', 'store', null, $configuredUser],
            ['factfinder/basic_auth_data_transfer/ff_upload_url_password', 'store', null, $configuredPass],
        ]);
        $basicAuth = new BasicAuth($scopeConfig);

        $this->assertFalse($basicAuth->isConfigured());
        $this->assertFalse($basicAuth->authenticate($incomingUser, $incomingPass));
    }

    public function unsetConfigProvider(): array
    {
        return [
            'null user and null password with empty input' => [null, null, '', ''],
            'empty user and empty password with empty input' => ['', '', '', ''],
            'whitespace user and password with whitespace input' => ['   ', '   ', '   ', '   '],
            'set user and null password' => ['Aladdin', null, 'Aladdin', ''],
            'null user and set password' => [null, 'OpenSesame', '', 'OpenSesame'],
            'set user and empty password' => ['Aladdin', '', 'Aladdin', ''],
            'empty user and set password' => ['', 'OpenSesame', '', 'OpenSesame'],
        ];
    }

    public function test_it_resolves_credentials_for_specific_store_id(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['factfinder/basic_auth_data_transfer/ff_upload_url_user', 'store', 2, 'StoreTwoUser'],
            ['factfinder/basic_auth_data_transfer/ff_upload_url_password', 'store', 2, 'StoreTwoPass'],
        ]);
        $basicAuth = new BasicAuth($scopeConfig);

        $this->assertTrue($basicAuth->isConfigured(2));
        $this->assertTrue($basicAuth->authenticate('StoreTwoUser', 'StoreTwoPass', 2));
        $this->assertFalse($basicAuth->authenticate('Aladdin', 'OpenSesame', 2));
    }

    protected function setUp(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['factfinder/basic_auth_data_transfer/ff_upload_url_user', 'store', null, 'Aladdin'],
            ['factfinder/basic_auth_data_transfer/ff_upload_url_password', 'store', null, 'OpenSesame'],
        ]);
        $this->basicAuth = new BasicAuth($scopeConfig);
    }
}
