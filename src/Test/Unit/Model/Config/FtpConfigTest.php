<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Omikron\Factfinder\Model\Config\FtpConfig;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Model\Config\FtpConfig
 */
class FtpConfigTest extends TestCase
{
    public function test_it_resolves_ftp_config_for_explicit_scope(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            ['factfinder/data_transfer/ff_upload_host', ScopeInterface::SCOPE_WEBSITES, 2, 'sftp.example.com'],
            ['factfinder/data_transfer/ff_upload_user', ScopeInterface::SCOPE_WEBSITES, 2, 'export_user'],
            ['factfinder/data_transfer/ff_upload_password', ScopeInterface::SCOPE_WEBSITES, 2, 'secret_pass'],
            ['factfinder/data_transfer/ff_upload_use_ssl', ScopeInterface::SCOPE_WEBSITES, 2, '1'],
            ['factfinder/data_transfer/ff_upload_port', ScopeInterface::SCOPE_WEBSITES, 2, '22'],
            ['factfinder/data_transfer/ff_upload_key_passphrase', ScopeInterface::SCOPE_WEBSITES, 2, 'key_secret'],
            ['factfinder/data_transfer/ff_upload_type', ScopeInterface::SCOPE_WEBSITES, 2, 'sftp'],
            ['factfinder/data_transfer/ff_upload_authentication_type', ScopeInterface::SCOPE_WEBSITES, 2, 'password'],
            ['factfinder/data_transfer/ff_upload_dir', ScopeInterface::SCOPE_WEBSITES, 2, '/feeds'],
            ['factfinder/data_transfer/ff_upload_authentication_key', ScopeInterface::SCOPE_WEBSITES, 2, 'id_rsa.pem'],
        ]);

        $ftpConfig = new FtpConfig($scopeConfig);
        $data      = $ftpConfig->toArray(ScopeInterface::SCOPE_WEBSITES, 2);

        $this->assertSame('sftp.example.com', $data['host']);
        $this->assertSame('export_user', $data['user']);
        $this->assertSame('export_user', $data['username']);
        $this->assertSame('secret_pass', $data['password']);
        $this->assertTrue($data['ssl']);
        $this->assertSame('22', $data['port']);
        $this->assertSame('key_secret', $data['key_passphrase']);
        $this->assertSame('sftp', $data['type']);
        $this->assertSame('password', $data['authentication_type']);
        $this->assertSame('/feeds', $ftpConfig->getUploadDirectory(ScopeInterface::SCOPE_WEBSITES, 2));
        $this->assertSame('factfinder/sftp/id_rsa.pem', $ftpConfig->getKeyFileName(ScopeInterface::SCOPE_WEBSITES, 2));
        $this->assertSame('secret_pass', $ftpConfig->getUserPassword(ScopeInterface::SCOPE_WEBSITES, 2));
        $this->assertSame('key_secret', $ftpConfig->getKeyPassphrase(ScopeInterface::SCOPE_WEBSITES, 2));
    }
}
