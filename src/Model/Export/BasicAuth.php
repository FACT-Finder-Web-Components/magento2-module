<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Model\Export;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class BasicAuth
{
    private const CONFIG_PATH_USERNAME = 'factfinder/basic_auth_data_transfer/ff_upload_url_user';
    private const CONFIG_PATH_PASSWORD = 'factfinder/basic_auth_data_transfer/ff_upload_url_password';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isConfigured(?int $storeId = null): bool
    {
        return trim($this->getUsername($storeId)) !== '' && trim($this->getPassword($storeId)) !== '';
    }

    public function authenticate(string $username, string $password, ?int $storeId = null): bool
    {
        if (trim($username) === '' || trim($password) === '') {
            return false;
        }

        $configuredUsername = $this->getUsername($storeId);
        $configuredPassword = $this->getPassword($storeId);

        if (trim($configuredUsername) === '' || trim($configuredPassword) === '') {
            return false;
        }

        return hash_equals($configuredUsername, $username)
            && hash_equals($configuredPassword, $password);
    }

    private function getUsername(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::CONFIG_PATH_USERNAME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    private function getPassword(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::CONFIG_PATH_PASSWORD,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
