<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Controller\Export;

use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Controller\Result\Raw;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Omikron\Factfinder\Api\StreamInterface;
use Omikron\Factfinder\Api\StreamInterfaceFactory;
use Omikron\Factfinder\Controller\Export\Category;
use Omikron\Factfinder\Controller\Export\Cms;
use Omikron\Factfinder\Controller\Export\Product;
use Omikron\Factfinder\Model\Config\CommunicationConfig;
use Omikron\Factfinder\Model\Export\ExportRequestGuard;
use Omikron\Factfinder\Model\Export\Feed;
use Omikron\Factfinder\Model\Export\FeedFactory as FeedGeneratorFactory;
use Omikron\Factfinder\Model\StoreEmulation;
use Omikron\Factfinder\Service\FeedFileService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Controller\Export\Product
 * @covers \Omikron\Factfinder\Controller\Export\Category
 * @covers \Omikron\Factfinder\Controller\Export\Cms
 */
class ProductTest extends TestCase
{
    /** @var MockObject|RequestInterface */
    private MockObject $requestMock;

    /** @var MockObject|CommunicationConfig */
    private MockObject $communicationConfigMock;

    /** @var MockObject|StoreEmulation */
    private MockObject $storeEmulationMock;

    /** @var MockObject|FeedGeneratorFactory */
    private MockObject $feedGeneratorFactoryMock;

    /** @var MockObject|FileFactory */
    private MockObject $fileFactoryMock;

    /** @var MockObject|StreamInterfaceFactory */
    private MockObject $streamFactoryMock;

    /** @var MockObject|StoreManagerInterface */
    private MockObject $storeManagerMock;

    /** @var MockObject|FeedFileService */
    private MockObject $feedFileServiceMock;

    /** @var MockObject|ExportRequestGuard */
    private MockObject $exportRequestGuardMock;

    /**
     * @dataProvider exportControllerProvider
     */
    public function test_it_rejects_unauthorized_or_disabled_request_without_generating_feed(
        string $controllerClass
    ): void {
        $this->requestMock->method('getParam')->with('store', 1)->willReturn('2');
        $deniedResult = $this->createMock(Raw::class);

        $this->exportRequestGuardMock->expects($this->once())
            ->method('authorize')
            ->with(2)
            ->willReturn($deniedResult);

        $this->storeEmulationMock->expects($this->never())->method('runInStore');
        $this->feedGeneratorFactoryMock->expects($this->never())->method('create');
        $this->streamFactoryMock->expects($this->never())->method('create');
        $this->fileFactoryMock->expects($this->never())->method('create');

        $controller = $this->createController($controllerClass);
        $this->assertSame($deniedResult, $controller->execute());
    }

    /**
     * @dataProvider exportControllerProvider
     */
    public function test_it_generates_feed_when_request_is_authorized(
        string $controllerClass,
        string $expectedFeedType
    ): void {
        $this->requestMock->method('getParam')->with('store', 1)->willReturn(1);
        $this->exportRequestGuardMock->expects($this->once())
            ->method('authorize')
            ->with(1)
            ->willReturn(null);

        $this->communicationConfigMock->method('getChannel')->willReturn('de');
        $this->feedFileServiceMock->expects($this->once())
            ->method('getFeedExportFilename')
            ->with($expectedFeedType, 'de')
            ->willReturn("export_{$expectedFeedType}_de.csv");

        $stream = $this->createConfiguredMock(StreamInterface::class, ['getContent' => 'csv-data']);
        $this->streamFactoryMock->expects($this->once())
            ->method('create')
            ->with(['filename' => "factfinder/export_{$expectedFeedType}_de.csv"])
            ->willReturn($stream);

        $feed = $this->createMock(Feed::class);
        $feed->expects($this->once())->method('generate')->with($stream);
        $this->feedGeneratorFactoryMock->expects($this->once())
            ->method('create')
            ->with($expectedFeedType)
            ->willReturn($feed);

        $this->fileFactoryMock->expects($this->once())
            ->method('create')
            ->with("export_{$expectedFeedType}_de.csv", 'csv-data');

        $this->storeEmulationMock->expects($this->once())
            ->method('runInStore')
            ->with(1, $this->isType('callable'))
            ->willReturnCallback(function (int $storeId, callable $proceed): void {
                $this->assertSame(1, $storeId);
                $proceed();
            });

        $controller = $this->createController($controllerClass);
        $controller->execute();
    }

    public function exportControllerProvider(): array
    {
        return [
            'product export controller'  => [Product::class, 'product'],
            'category export controller' => [Category::class, 'category'],
            'cms export controller'      => [Cms::class, 'cms'],
        ];
    }

    private function createController(string $controllerClass): Product
    {
        $context = $this->createConfiguredMock(Context::class, ['getRequest' => $this->requestMock]);

        return new $controllerClass(
            $context,
            $this->communicationConfigMock,
            $this->storeEmulationMock,
            $this->feedGeneratorFactoryMock,
            $this->fileFactoryMock,
            $this->streamFactoryMock,
            $this->storeManagerMock,
            $this->feedFileServiceMock,
            $this->exportRequestGuardMock
        );
    }

    protected function setUp(): void
    {
        $this->requestMock              = $this->createMock(RequestInterface::class);
        $this->communicationConfigMock  = $this->createMock(CommunicationConfig::class);
        $this->storeEmulationMock       = $this->createMock(StoreEmulation::class);
        $this->feedGeneratorFactoryMock = $this->createMock(FeedGeneratorFactory::class);
        $this->fileFactoryMock          = $this->createMock(FileFactory::class);
        $this->streamFactoryMock        = $this->getMockBuilder(StreamInterfaceFactory::class)
            ->disableOriginalConstructor()
            ->setMethods(['create'])
            ->getMock();
        $this->storeManagerMock         = $this->createConfiguredMock(StoreManagerInterface::class, [
            'getDefaultStoreView' => $this->createConfiguredMock(StoreInterface::class, ['getId' => 1]),
        ]);
        $this->feedFileServiceMock    = $this->createMock(FeedFileService::class);
        $this->exportRequestGuardMock = $this->createMock(ExportRequestGuard::class);
    }
}
