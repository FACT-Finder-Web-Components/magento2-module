<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Controller\Adminhtml\TestConnection;

use Magento\Backend\App\Action;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Store\Model\ScopeInterface;
use Omikron\Factfinder\Logger\FactFinderLogger;
use Omikron\Factfinder\Model\Config\FtpConfig;
use Omikron\Factfinder\Model\FtpUploader;

class TestFtpConnection extends Action
{
    public const ADMIN_RESOURCE = 'Omikron_Factfinder::config';

    private const OBSCURED_VALUE = '******';
    private const TARGET_KEYS    = ['host', 'user', 'type', 'authentication_type'];

    private JsonFactory $jsonResultFactory;
    private FtpUploader $ftpUploader;
    private FtpConfig $ftpConfig;
    private FactFinderLogger $logger;

    public function __construct(
        Action\Context $context,
        JsonFactory $jsonResultFactory,
        FtpUploader $ftpUploader,
        FtpConfig $ftpConfig,
        FactFinderLogger $logger
    ) {
        parent::__construct($context);
        $this->jsonResultFactory = $jsonResultFactory;
        $this->ftpUploader       = $ftpUploader;
        $this->ftpConfig         = $ftpConfig;
        $this->logger            = $logger;
    }

    public function execute()
    {
        $message = new Phrase('Connection successfully established.');

        try {
            $params = $this->resolveConnectionParams($this->getRequest()->getParams());
            $this->ftpUploader->testConnection($params);
        } catch (LocalizedException $e) {
            $message = $e->getMessage();
        } catch (\Exception $e) {
            $this->logger->error(new Phrase(
                'FACT-Finder FTP exception: %1, thrown at %2',
                [$e->getMessage(), $e->getTraceAsString()]
            ));
            $message = $e->getMessage();
        }

        return $this->jsonResultFactory->create()->setData(['message' => $message]);
    }

    /**
     * @throws LocalizedException
     */
    private function resolveConnectionParams(array $requestParams): array
    {
        [$scopeType, $scopeCode] = $this->resolveScope();
        $storedConfig            = $this->ftpConfig->toArray($scopeType, $scopeCode);
        $submitted               = $this->getConfig($requestParams);

        if ($this->matchesStoredTarget($submitted, $storedConfig)) {
            $resolved = $this->applyStoredSecrets($submitted, $scopeType, $scopeCode);
            return $resolved + $storedConfig;
        }

        $sanitized              = $this->resolveModifiedSecrets($submitted, $storedConfig);
        $base                   = $storedConfig;
        $base['password']       = '';
        $base['key_passphrase'] = '';

        $merged = $sanitized + $base;
        if (isset($sanitized['user'])) {
            $merged['username'] = $sanitized['user'];
        }

        return $merged;
    }

    private function resolveScope(): array
    {
        $storeParam = $this->getRequest()->getParam('store');
        if ($this->isPositiveInt($storeParam)) {
            return [ScopeInterface::SCOPE_STORES, (int) $storeParam];
        }

        $websiteParam = $this->getRequest()->getParam('website');
        if ($this->isPositiveInt($websiteParam)) {
            return [ScopeInterface::SCOPE_WEBSITES, (int) $websiteParam];
        }

        //@phpcs:ignore Magento2.Legacy.ObsoleteResponse.RedirectResponseMethodFound
        $referer = (string) $this->_redirect?->getRefererUrl();
        if (preg_match('@/store/([0-9]+)/@', $referer, $match)) {
            return [ScopeInterface::SCOPE_STORES, (int) $match[1]];
        }
        if (preg_match('@/website/([0-9]+)/@', $referer, $match)) {
            return [ScopeInterface::SCOPE_WEBSITES, (int) $match[1]];
        }

        return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
    }

    private function isPositiveInt(mixed $value): bool
    {
        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0;
    }

    private function matchesStoredTarget(array $submitted, array $storedConfig): bool
    {
        foreach (self::TARGET_KEYS as $key) {
            if (array_key_exists($key, $submitted)
                && (string) $submitted[$key] !== (string) ($storedConfig[$key] ?? '')
            ) {
                return false;
            }
        }

        if (array_key_exists('port', $submitted)
            && $this->normalizePort($submitted['port']) !== $this->normalizePort($storedConfig['port'] ?? '')
        ) {
            return false;
        }

        return true;
    }

    private function applyStoredSecrets(
        array $submitted,
        string $scopeType,
        int|string|null $scopeCode
    ): array {
        if ($this->isEmptyOrObscured($submitted['password'] ?? null)) {
            $submitted['password'] = $this->ftpConfig->getUserPassword($scopeType, $scopeCode);
        }
        if ($this->isEmptyOrObscured($submitted['key_passphrase'] ?? null)) {
            $submitted['key_passphrase'] = $this->ftpConfig->getKeyPassphrase($scopeType, $scopeCode);
        }

        return $submitted;
    }

    /**
     * @throws LocalizedException
     */
    private function resolveModifiedSecrets(array $submitted, array $storedConfig): array
    {
        $authType = (string) ($submitted['authentication_type'] ?? ($storedConfig['authentication_type'] ?? ''));

        if ($authType === 'key') {
            if ($this->isEmptyOrObscured($submitted['key_passphrase'] ?? null)) {
                throw new LocalizedException(
                    __('Please re-enter the key passphrase when testing modified connection settings.')
                );
            }
            $submitted['password'] = '';
            return $submitted;
        }

        if ($this->isEmptyOrObscured($submitted['password'] ?? null)) {
            throw new LocalizedException(
                __('Please re-enter the upload password when testing modified connection settings.')
            );
        }

        if ($authType === '' && ($submitted['key_passphrase'] ?? null) === self::OBSCURED_VALUE) {
            throw new LocalizedException(
                __('Please re-enter the key passphrase when testing modified connection settings.')
            );
        }

        $submitted['key_passphrase'] = '';
        return $submitted;
    }

    private function isEmptyOrObscured(mixed $value): bool
    {
        return $value === null || (string) $value === '' || (string) $value === self::OBSCURED_VALUE;
    }

    private function normalizePort(mixed $port): string
    {
        $value = (string) ($port ?? '');
        return $value === '' ? '21' : $value;
    }

    private function getConfig(array $params): array
    {
        $prefix   = 'ff_upload_';
        $filtered = array_filter($params, fn (string $key) => (bool) preg_match("#^{$prefix}#", $key), ARRAY_FILTER_USE_KEY);

        return array_combine(
            array_map(fn (string $key) => (string) str_replace($prefix, '', $key), array_keys($filtered)),
            array_values($filtered)
        );
    }
}
