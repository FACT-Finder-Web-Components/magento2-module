<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Controller\Adminhtml\TestConnection;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\Json as JsonResult;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\ScopeInterface;
use Omikron\Factfinder\Logger\FactFinderLogger;
use Omikron\Factfinder\Model\Config\FtpConfig;
use Omikron\Factfinder\Model\FtpUploader;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestFtpConnection
 */
class TestFtpConnectionTest extends TestCase
{
    private TestFtpConnection $controller;

    /** @var MockObject|RequestInterface */
    private MockObject $request;

    /** @var MockObject|RedirectInterface */
    private MockObject $redirect;

    /** @var MockObject|FtpUploader */
    private MockObject $ftpUploader;

    /** @var MockObject|FtpConfig */
    private MockObject $ftpConfig;

    /** @var MockObject|JsonResult */
    private MockObject $jsonResult;

    public function test_prevent_errors_without_post_data(): void
    {
        $this->request->method('getParam')->willReturn('foobar');
        $this->request->method('getParams')->willReturn([]);
        $this->ftpConfig->method('toArray')->willReturn([]);
        $this->controller->execute();
        $this->assertNull($this->getExpectedException());
    }

    public function test_execute_should_return_json_response_with_exception_message_if_thrown_in_ftp_client(): void
    {
        $expectedMessage = 'The username or password is invalid. Verify both and try again.';
        $this->request->method('getParams')->willReturn([]);
        $this->ftpConfig->method('toArray')->willReturn([]);

        $this->ftpUploader
            ->expects($this->once())
            ->method('testConnection')
            ->with($this->anything())
            ->willThrowException(new \Exception($expectedMessage));

        $this->jsonResult->expects($this->once())
            ->method('setData')
            ->with(['message' => $expectedMessage]);

        $this->controller->execute();
    }

    public function test_execute_should_return_success_message_if_no_exception_thrown_in_ftp_client(): void
    {
        $expected = 'Connection successfully established.';
        $this->request->method('getParams')->willReturn([]);
        $this->ftpConfig->method('toArray')->willReturn([]);

        $this->ftpUploader
            ->expects($this->once())
            ->method('testConnection')
            ->with($this->anything());

        $this->jsonResult->expects($this->once())
            ->method('setData')
            ->with(['message' => $expected]);

        $this->controller->execute();
    }

    public function test_it_reuses_stored_password_when_target_settings_match_saved_config(): void
    {
        $storedConfig = $this->createStoredConfig();
        $this->ftpConfig->expects($this->once())
            ->method('toArray')
            ->with(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null)
            ->willReturn($storedConfig);
        $this->ftpConfig->expects($this->once())
            ->method('getUserPassword')
            ->with(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null)
            ->willReturn('StoredSecret123');
        $this->ftpConfig->method('getKeyPassphrase')->willReturn('');

        $this->request->method('getParams')->willReturn([
            'ff_upload_host'                => 'sftp.fact-finder.de',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'ff_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'password',
            'ff_upload_password'            => '******',
            'ff_upload_dir'                 => '/export',
        ]);

        $this->ftpUploader->expects($this->once())
            ->method('testConnection')
            ->with($this->callback(static function (array $params): bool {
                return $params['host'] === 'sftp.fact-finder.de'
                    && $params['password'] === 'StoredSecret123';
            }));

        $this->controller->execute();
    }

    public function test_it_reuses_stored_key_passphrase_for_store_scope_when_target_settings_match(): void
    {
        $storedConfig = $this->createStoredConfig([
            'authentication_type' => 'key',
            'password'            => '',
            'key_passphrase'      => 'StoredPassphrase',
        ]);

        $this->request->method('getParam')->willReturnMap([
            ['store', null, '4'],
            ['website', null, null],
        ]);
        $this->ftpConfig->expects($this->once())
            ->method('toArray')
            ->with(ScopeInterface::SCOPE_STORES, 4)
            ->willReturn($storedConfig);
        $this->ftpConfig->expects($this->once())
            ->method('getKeyPassphrase')
            ->with(ScopeInterface::SCOPE_STORES, 4)
            ->willReturn('StoredPassphrase');
        $this->ftpConfig->method('getUserPassword')->willReturn('');

        $this->request->method('getParams')->willReturn([
            'ff_upload_host'                => 'sftp.fact-finder.de',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'ff_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'key',
            'ff_upload_key_passphrase'      => '******',
        ]);

        $this->ftpUploader->expects($this->once())
            ->method('testConnection')
            ->with($this->callback(static function (array $params): bool {
                return $params['key_passphrase'] === 'StoredPassphrase';
            }));

        $this->controller->execute();
    }

    public function test_it_resolves_website_scope_from_referer_url(): void
    {
        $storedConfig = $this->createStoredConfig();
        $this->redirect->method('getRefererUrl')
            ->willReturn('https://shop.test/admin/system_config/edit/section/factfinder/website/3/');

        $this->ftpConfig->expects($this->once())
            ->method('toArray')
            ->with(ScopeInterface::SCOPE_WEBSITES, 3)
            ->willReturn($storedConfig);
        $this->ftpConfig->expects($this->once())
            ->method('getUserPassword')
            ->with(ScopeInterface::SCOPE_WEBSITES, 3)
            ->willReturn('WebsiteSecret');

        $this->request->method('getParams')->willReturn([
            'ff_upload_host'                => 'sftp.fact-finder.de',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'ff_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'password',
            'ff_upload_password'            => '******',
        ]);

        $this->ftpUploader->expects($this->once())
            ->method('testConnection')
            ->with($this->callback(static fn (array $params): bool => $params['password'] === 'WebsiteSecret'));

        $this->controller->execute();
    }

    /**
     * @dataProvider alteredTargetWithObscuredOrEmptyPasswordProvider
     */
    public function test_it_rejects_request_without_reusing_stored_password_when_target_is_modified(
        array $overrideParams
    ): void {
        $this->ftpConfig->method('toArray')->willReturn($this->createStoredConfig());
        $this->ftpConfig->expects($this->never())->method('getUserPassword');
        $this->ftpConfig->expects($this->never())->method('getKeyPassphrase');

        $params = array_merge([
            'ff_upload_host'                => 'sftp.fact-finder.de',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'ff_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'password',
            'ff_upload_password'            => '******',
        ], $overrideParams);

        $this->request->method('getParams')->willReturn($params);

        $this->ftpUploader->expects($this->never())->method('testConnection');
        $this->jsonResult->expects($this->once())
            ->method('setData')
            ->with($this->callback(static function (array $data): bool {
                return isset($data['message'])
                    && str_contains((string) $data['message'], 'Please re-enter');
            }));

        $this->controller->execute();
    }

    public function alteredTargetWithObscuredOrEmptyPasswordProvider(): array
    {
        return [
            'modified host with obscured password'         => [['ff_upload_host' => 'attacker.example']],
            'modified host with empty password'            => [['ff_upload_host' => 'attacker.example', 'ff_upload_password' => '']],
            'modified port with obscured password'         => [['ff_upload_port' => '2121']],
            'modified user with obscured password'         => [['ff_upload_user' => 'other_user']],
            'downgraded protocol with obscured password'   => [['ff_upload_type' => 'ftp']],
            'changed auth type with empty key passphrase'  => [[
                'ff_upload_authentication_type' => 'key',
                'ff_upload_key_passphrase'      => '',
            ]],
            'changed auth type with obscured passphrase'   => [[
                'ff_upload_authentication_type' => 'key',
                'ff_upload_key_passphrase'      => '******',
            ]],
        ];
    }

    public function test_it_rejects_modified_host_with_key_auth_and_obscured_passphrase(): void
    {
        $this->ftpConfig->method('toArray')->willReturn($this->createStoredConfig([
            'authentication_type' => 'key',
            'password'            => '',
            'key_passphrase'      => 'StoredKeyPassphrase',
        ]));
        $this->ftpConfig->expects($this->never())->method('getKeyPassphrase');

        $this->request->method('getParams')->willReturn([
            'ff_upload_host'                => 'attacker.example',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'ff_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'key',
            'ff_upload_key_passphrase'      => '******',
        ]);

        $this->ftpUploader->expects($this->never())->method('testConnection');
        $this->jsonResult->expects($this->once())
            ->method('setData')
            ->with($this->callback(static fn (array $data): bool => str_contains((string) $data['message'], 'Please re-enter')));

        $this->controller->execute();
    }

    public function test_it_allows_modified_host_when_explicit_new_password_is_provided_without_leaking_stored_secrets(): void
    {
        $this->ftpConfig->method('toArray')->willReturn($this->createStoredConfig([
            'password'       => 'OldStoredPassword',
            'key_passphrase' => 'OldStoredPassphrase',
        ]));
        $this->ftpConfig->expects($this->never())->method('getUserPassword');
        $this->ftpConfig->expects($this->never())->method('getKeyPassphrase');

        $this->request->method('getParams')->willReturn([
            'ff_upload_host'                => 'new-host.example',
            'ff_upload_port'                => '22',
            'ff_upload_user'                => 'new_user',
            'ff_upload_type'                => 'sftp',
            'ff_upload_authentication_type' => 'password',
            'ff_upload_password'            => 'BrandNewPassword',
            'ff_upload_key_passphrase'      => '',
        ]);

        $this->ftpUploader->expects($this->once())
            ->method('testConnection')
            ->with($this->callback(static function (array $params): bool {
                return $params['host'] === 'new-host.example'
                    && $params['user'] === 'new_user'
                    && $params['username'] === 'new_user'
                    && $params['password'] === 'BrandNewPassword'
                    && $params['key_passphrase'] === '';
            }));

        $this->controller->execute();
    }

    private function createStoredConfig(array $overrides = []): array
    {
        return array_merge([
            'host'                => 'sftp.fact-finder.de',
            'user'                => 'ff_user',
            'username'            => 'ff_user',
            'password'            => 'StoredSecret123',
            'ssl'                 => false,
            'passive'             => true,
            'port'                => '22',
            'key_passphrase'      => '',
            'type'                => 'sftp',
            'authentication_type' => 'password',
        ], $overrides);
    }

    protected function setUp(): void
    {
        $this->request     = $this->createMock(RequestInterface::class);
        $this->redirect    = $this->createMock(RedirectInterface::class);
        $this->ftpUploader = $this->createMock(FtpUploader::class);
        $this->ftpConfig   = $this->createMock(FtpConfig::class);
        $this->jsonResult  = $this->createConfiguredMock(JsonResult::class, ['setData' => $this]);
        $this->controller  = new TestFtpConnection(
            $this->createConfiguredMock(Context::class, [
                'getRequest'  => $this->request,
                'getRedirect' => $this->redirect,
            ]),
            $this->createConfiguredMock(JsonFactory::class, ['create' => $this->jsonResult]),
            $this->ftpUploader,
            $this->ftpConfig,
            $this->createMock(FactFinderLogger::class)
        );
    }
}
