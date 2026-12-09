<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;

class FtpConfig
{
    private const FPT_UPLOAD_CONFIG_PATH = 'factfinder/data_transfer/ff_upload_';

    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function toArray(
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): array {
        return [
            'host'                => $this->getConfig('host', $scopeType, $scopeCode),
            'user'                => $this->getConfig('user', $scopeType, $scopeCode),
            // adjustments for \Magento\Framework\Filesystem\Io\Sftp
            'username'            => $this->getConfig('user', $scopeType, $scopeCode),
            'password'            => $this->getConfig('password', $scopeType, $scopeCode),
            'ssl'                 => (bool) $this->getConfig('use_ssl', $scopeType, $scopeCode),
            'passive'             => true,
            'port'                => $this->getConfig('port', $scopeType, $scopeCode) ?: 21,
            'key_passphrase'      => $this->getConfig('key_passphrase', $scopeType, $scopeCode),
            'type'                => $this->getConfig('type', $scopeType, $scopeCode),
            'authentication_type' => $this->getConfig('authentication_type', $scopeType, $scopeCode),
        ];
    }

    private function getConfig(
        string $field,
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): string {
        return (string) $this->scopeConfig->getValue(
            self::FPT_UPLOAD_CONFIG_PATH . $field,
            $scopeType,
            $scopeCode
        );
    }

    public function getUploadDirectory(
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): string {
        return $this->getConfig('dir', $scopeType, $scopeCode);
    }

    public function getKeyFileName(
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): string {
        return 'factfinder/sftp/' . $this->getConfig('authentication_key', $scopeType, $scopeCode);
    }

    public function getUserPassword(
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): string {
        return $this->getConfig('password', $scopeType, $scopeCode);
    }

    public function getKeyPassphrase(
        string $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        int|string|null $scopeCode = null
    ): string {
        return $this->getConfig('key_passphrase', $scopeType, $scopeCode);
    }
}
