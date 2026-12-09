<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Model\Export;

use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\Authentication;
use Omikron\Factfinder\Model\Config\CommunicationConfig;

class ExportRequestGuard
{
    private const AUTH_REALM = 'FACT-Finder';

    public function __construct(
        private readonly CommunicationConfig $communicationConfig,
        private readonly BasicAuth           $basicAuth,
        private readonly Authentication      $httpAuthentication,
        private readonly ResultFactory       $resultFactory,
    ) {
    }

    public function authorize(int $storeId): ?ResultInterface
    {
        try {
            if (!$this->communicationConfig->isChannelEnabled($storeId)) {
                return $this->createForbiddenResult();
            }

            if (!$this->basicAuth->isConfigured($storeId)) {
                return $this->createForbiddenResult();
            }

            $credentials = $this->httpAuthentication->getCredentials();
            $username    = (string) ($credentials[0] ?? '');
            $password    = (string) ($credentials[1] ?? '');

            if (!$this->basicAuth->authenticate($username, $password, $storeId)) {
                return $this->createUnauthorizedResult();
            }
        } catch (NoSuchEntityException) {
            return $this->createForbiddenResult();
        }

        return null;
    }

    private function createForbiddenResult(): Raw
    {
        /** @var Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHttpResponseCode(403);
        $result->setContents('<h1>403 Forbidden</h1>');

        return $result;
    }

    private function createUnauthorizedResult(): Raw
    {
        /** @var Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHttpResponseCode(401);
        $result->setHeader('WWW-Authenticate', sprintf('Basic realm="%s"', self::AUTH_REALM), true);
        $result->setContents('<h1>401 Unauthorized</h1>');

        return $result;
    }
}
