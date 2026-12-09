<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Model\Export;

use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\Authentication;
use Omikron\Factfinder\Model\Config\CommunicationConfig;
use Omikron\Factfinder\Model\Export\BasicAuth;
use Omikron\Factfinder\Model\Export\ExportRequestGuard;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Model\Export\ExportRequestGuard
 */
class ExportRequestGuardTest extends TestCase
{
    /** @var MockObject|CommunicationConfig */
    private MockObject $communicationConfigMock;

    /** @var MockObject|BasicAuth */
    private MockObject $basicAuthMock;

    /** @var MockObject|Authentication */
    private MockObject $httpAuthMock;

    /** @var MockObject|ResultFactory */
    private MockObject $resultFactoryMock;

    /** @var MockObject|Raw */
    private MockObject $rawResultMock;

    private ExportRequestGuard $guard;

    public function test_it_returns_403_when_module_is_disabled_for_store(): void
    {
        $this->communicationConfigMock->expects($this->once())
            ->method('isChannelEnabled')
            ->with(2)
            ->willReturn(false);

        $this->basicAuthMock->expects($this->never())->method('isConfigured');
        $this->basicAuthMock->expects($this->never())->method('authenticate');

        $this->rawResultMock->expects($this->once())->method('setHttpResponseCode')->with(403);
        $this->rawResultMock->expects($this->once())->method('setContents')->with('<h1>403 Forbidden</h1>');

        $this->assertSame($this->rawResultMock, $this->guard->authorize(2));
    }

    public function test_it_returns_403_when_basic_auth_credentials_are_not_configured(): void
    {
        $this->communicationConfigMock->method('isChannelEnabled')->with(1)->willReturn(true);
        $this->basicAuthMock->expects($this->once())->method('isConfigured')->with(1)->willReturn(false);
        $this->basicAuthMock->expects($this->never())->method('authenticate');

        $this->rawResultMock->expects($this->once())->method('setHttpResponseCode')->with(403);
        $this->rawResultMock->expects($this->once())->method('setContents')->with('<h1>403 Forbidden</h1>');

        $this->assertSame($this->rawResultMock, $this->guard->authorize(1));
    }

    public function test_it_returns_401_with_www_authenticate_header_when_credentials_are_invalid(): void
    {
        $this->communicationConfigMock->method('isChannelEnabled')->with(1)->willReturn(true);
        $this->basicAuthMock->method('isConfigured')->with(1)->willReturn(true);
        $this->httpAuthMock->method('getCredentials')->willReturn(['wrong', 'creds']);
        $this->basicAuthMock->expects($this->once())
            ->method('authenticate')
            ->with('wrong', 'creds', 1)
            ->willReturn(false);

        $this->rawResultMock->expects($this->once())->method('setHttpResponseCode')->with(401);
        $this->rawResultMock->expects($this->once())
            ->method('setHeader')
            ->with('WWW-Authenticate', 'Basic realm="FACT-Finder"', true);
        $this->rawResultMock->expects($this->once())->method('setContents')->with('<h1>401 Unauthorized</h1>');

        $this->assertSame($this->rawResultMock, $this->guard->authorize(1));
    }

    public function test_it_returns_403_when_store_does_not_exist(): void
    {
        $this->communicationConfigMock->method('isChannelEnabled')
            ->with(999)
            ->willThrowException(new NoSuchEntityException());

        $this->rawResultMock->expects($this->once())->method('setHttpResponseCode')->with(403);

        $this->assertSame($this->rawResultMock, $this->guard->authorize(999));
    }

    public function test_it_returns_null_when_enabled_configured_and_authenticated(): void
    {
        $this->communicationConfigMock->method('isChannelEnabled')->with(1)->willReturn(true);
        $this->basicAuthMock->method('isConfigured')->with(1)->willReturn(true);
        $this->httpAuthMock->method('getCredentials')->willReturn(['Aladdin', 'OpenSesame']);
        $this->basicAuthMock->expects($this->once())
            ->method('authenticate')
            ->with('Aladdin', 'OpenSesame', 1)
            ->willReturn(true);

        $this->resultFactoryMock->expects($this->never())->method('create');

        $this->assertNull($this->guard->authorize(1));
    }

    protected function setUp(): void
    {
        $this->communicationConfigMock = $this->createMock(CommunicationConfig::class);
        $this->basicAuthMock           = $this->createMock(BasicAuth::class);
        $this->httpAuthMock            = $this->createMock(Authentication::class);
        $this->rawResultMock           = $this->createMock(Raw::class);
        $this->resultFactoryMock       = $this->createMock(ResultFactory::class);
        $this->resultFactoryMock->method('create')
            ->with(ResultFactory::TYPE_RAW)
            ->willReturn($this->rawResultMock);

        $this->guard = new ExportRequestGuard(
            $this->communicationConfigMock,
            $this->basicAuthMock,
            $this->httpAuthMock,
            $this->resultFactoryMock
        );
    }
}
