<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Omikron\Factfinder\Controller\Adminhtml\Export\Feed;
use Omikron\Factfinder\Controller\Adminhtml\Export\Preview;
use Omikron\Factfinder\Controller\Adminhtml\FieldRoles\Update;
use Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestApiConnection;
use Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestConnection;
use Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestFtpConnection;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @covers \Omikron\Factfinder\Controller\Adminhtml\Export\Feed
 * @covers \Omikron\Factfinder\Controller\Adminhtml\Export\Preview
 * @covers \Omikron\Factfinder\Controller\Adminhtml\FieldRoles\Update
 * @covers \Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestApiConnection
 * @covers \Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestConnection
 * @covers \Omikron\Factfinder\Controller\Adminhtml\TestConnection\TestFtpConnection
 */
class AdminResourceAclTest extends TestCase
{
    /**
     * @dataProvider adminhtmlControllerProvider
     */
    public function test_adminhtml_controllers_declare_module_acl_resource(string $controllerClass): void
    {
        $reflection = new ReflectionClass($controllerClass);
        $constant   = $reflection->getReflectionConstant('ADMIN_RESOURCE');

        $this->assertNotFalse($constant, sprintf('%s must define ADMIN_RESOURCE.', $controllerClass));
        $this->assertSame(
            $controllerClass,
            $constant->getDeclaringClass()->getName(),
            sprintf('%s must explicitly declare ADMIN_RESOURCE rather than inheriting it.', $controllerClass)
        );
        $this->assertNotSame(Action::ADMIN_RESOURCE, $constant->getValue());
        $this->assertSame('Omikron_Factfinder::config', $constant->getValue());
    }

    public function adminhtmlControllerProvider(): array
    {
        return [
            'Export Feed'       => [Feed::class],
            'Export Preview'    => [Preview::class],
            'FieldRoles Update' => [Update::class],
            'TestApiConnection' => [TestApiConnection::class],
            'TestConnection'    => [TestConnection::class],
            'TestFtpConnection' => [TestFtpConnection::class],
        ];
    }
}
