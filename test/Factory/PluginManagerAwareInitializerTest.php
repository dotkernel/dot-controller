<?php

declare(strict_types=1);

namespace DotTest\Controller\Factory;

use Dot\Controller\AbstractController;
use Dot\Controller\Factory\PluginManagerAwareInitializer as Subject;
use Dot\Controller\Plugin\PluginManager;
use Dot\Controller\Plugin\PluginManagerAwareInterface;
use Laminas\Diactoros\Response;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use stdClass;

class PluginManagerAwareInitializerTest extends TestCase
{
    private Subject $subject;
    private ContainerInterface|MockObject $container;
    private PluginManager|MockObject $pluginManager;

    /**
     * @throws Exception
     */
    public function setUp(): void
    {
        $this->subject       = new Subject();
        $this->container     = $this->createMock(ContainerInterface::class);
        $this->pluginManager = $this->createStub(PluginManager::class);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function testInvokeSetsPluginManagerWhenInstanceIsPluginManagerAwareInterface(): void
    {
        $this->container->expects($this->once())
            ->method('get')
            ->with(PluginManager::class)
            ->willReturn($this->pluginManager);

        $instance = $this->createMock(PluginManagerAwareInterface::class);

        $instance->expects($this->once())
            ->method('setPluginManager')
            ->with($this->equalTo($this->pluginManager));

        $this->subject->__invoke($this->container, $instance);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testInvokeSetsDebugFlagWhenInstanceIsAbstractController(): void
    {
        $this->container->method('get')
            ->willReturnMap([
                [PluginManager::class, $this->pluginManager],
                ['config', ['debug' => true]],
            ]);

        $instance = new class extends AbstractController {
            public function dispatch(): ResponseInterface
            {
                return new Response();
            }
        };

        $this->subject->__invoke($this->container, $instance);

        $this->assertTrue($instance->isDebug());
        $this->assertSame($this->pluginManager, $instance->getPluginManager());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[AllowMockObjectsWithoutExpectations]
    public function testInvokeDefaultsDebugFlagToFalseWhenNotConfigured(): void
    {
        $this->container->method('get')
            ->willReturnMap([
                [PluginManager::class, $this->pluginManager],
                ['config', []],
            ]);

        $instance = new class extends AbstractController {
            public function dispatch(): ResponseInterface
            {
                return new Response();
            }
        };
        $instance->setDebug(true);

        $this->subject->__invoke($this->container, $instance);

        $this->assertFalse($instance->isDebug());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testInvokeIgnoresUnrelatedInstances(): void
    {
        $this->container->expects($this->never())->method('get');

        $this->subject->__invoke($this->container, new stdClass());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testInvokeIgnoresNullInstance(): void
    {
        $this->container->expects($this->never())->method('get');

        $this->subject->__invoke($this->container);
    }
}
