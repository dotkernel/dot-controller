<?php

declare(strict_types=1);

namespace DotTest\Controller\Factory;

use ArrayObject;
use Dot\Controller\AbstractController;
use Dot\Controller\Event\ControllerEvent;
use Dot\Controller\Event\ControllerEventListenerInterface;
use Dot\Controller\Exception\RuntimeException;
use Dot\Controller\Factory\ControllerEventListenersInitializer as Subject;
use DotTest\Controller\TestAsset\OtherRecordingListener;
use DotTest\Controller\TestAsset\RecordingListener;
use DotTest\Controller\TestAsset\TestController;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use stdClass;

class ControllerEventListenersInitializerTest extends TestCase
{
    private Subject $subject;

    public function setUp(): void
    {
        $this->subject = new Subject();
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function testInvokeIgnoresNonControllerInstances(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->never())->method('get');
        $container->expects($this->never())->method('has');

        $this->subject->__invoke($container, new stdClass());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testInvokeAttachesListenersToControllers(): void
    {
        $container = $this->createContainer([
            TestController::class => [RecordingListener::class],
        ]);

        $controller = new TestController();
        $this->subject->__invoke($container, $controller);

        $this->assertSame(
            [RecordingListener::class . '::onBeforeDispatch'],
            $this->triggerBeforeDispatch($controller)
        );
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAttachesListenerRetrievedFromContainer(): void
    {
        $listener  = new RecordingListener();
        $container = $this->createContainer(
            [TestController::class => ['my.listener']],
            ['my.listener' => $listener]
        );

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame(
            [RecordingListener::class . '::onBeforeDispatch'],
            $this->triggerBeforeDispatch($controller)
        );
        $this->assertSame(
            [RecordingListener::class . '::onAfterDispatch'],
            $this->triggerAfterDispatch($controller)
        );
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAttachesListenerInstantiatedFromClassName(): void
    {
        $container = $this->createContainer([
            TestController::class => [
                ['type' => RecordingListener::class],
            ],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame(
            [RecordingListener::class . '::onBeforeDispatch'],
            $this->triggerBeforeDispatch($controller)
        );
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testListenAllAttachesListenersToEveryController(): void
    {
        $container = $this->createContainer([
            ControllerEventListenerInterface::LISTEN_ALL => [RecordingListener::class],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame(
            [RecordingListener::class . '::onBeforeDispatch'],
            $this->triggerBeforeDispatch($controller)
        );
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testListenersForOtherControllersAreNotAttached(): void
    {
        $container = $this->createContainer([
            'Some\Other\Controller' => [RecordingListener::class],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame([], $this->triggerBeforeDispatch($controller));
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testListenersAreAttachedWithConfiguredPriority(): void
    {
        $container = $this->createContainer([
            TestController::class => [
                ['type' => RecordingListener::class, 'priority' => 1],
                ['type' => OtherRecordingListener::class, 'priority' => 100],
            ],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame(
            [
                OtherRecordingListener::class . '::onBeforeDispatch',
                RecordingListener::class . '::onBeforeDispatch',
            ],
            $this->triggerBeforeDispatch($controller)
        );
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testStringListenersUseDefaultPriority(): void
    {
        $container = $this->createContainer([
            TestController::class => [
                ['type' => RecordingListener::class, 'priority' => 0],
                OtherRecordingListener::class,
            ],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame(
            [
                OtherRecordingListener::class . '::onBeforeDispatch',
                RecordingListener::class . '::onBeforeDispatch',
            ],
            $this->triggerBeforeDispatch($controller)
        );
    }

    /**
     * @return iterable<string, array{0: array<array-key, mixed>}>
     */
    public static function ignoredConfigProvider(): iterable
    {
        yield 'event_listeners key missing' => [[]];
        yield 'event_listeners is not an array' => [['event_listeners' => 'invalid']];
        yield 'controller listeners are not an array' => [
            ['event_listeners' => [TestController::class => RecordingListener::class]],
        ];
        yield 'listener config is neither string nor array' => [
            ['event_listeners' => [TestController::class => [123, null]]],
        ];
    }

    /**
     * @param array<array-key, mixed> $dotControllerConfig
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[DataProvider('ignoredConfigProvider')]
    public function testInvalidOrMissingConfigIsIgnored(array $dotControllerConfig): void
    {
        $container = new ServiceManager([
            'services' => [
                'config' => ['dot_controller' => $dotControllerConfig],
            ],
        ]);

        $controller = new TestController();
        $this->subject->attachControllerListeners($container, $controller);

        $this->assertSame([], $this->triggerBeforeDispatch($controller));
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testThrowsWhenContainerServiceIsNotAListener(): void
    {
        $container = $this->createContainer(
            [TestController::class => ['invalid.listener']],
            ['invalid.listener' => new stdClass()]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Controller event listener must be an instance of '
            . ControllerEventListenerInterface::class . ', but ' . stdClass::class . ' was provided'
        );

        $this->subject->attachControllerListeners($container, new TestController());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testThrowsWhenClassIsNotAListener(): void
    {
        $container = $this->createContainer([
            TestController::class => [stdClass::class],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('but ' . stdClass::class . ' was provided');

        $this->subject->attachControllerListeners($container, new TestController());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testThrowsWhenListenerCannotBeResolved(): void
    {
        $container = $this->createContainer([
            TestController::class => ['Unknown\Listener\ClassName'],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('but string was provided');

        $this->subject->attachControllerListeners($container, new TestController());
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testThrowsWhenArrayListenerConfigHasNoType(): void
    {
        $container = $this->createContainer([
            TestController::class => [['priority' => 10]],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('but string was provided');

        $this->subject->attachControllerListeners($container, new TestController());
    }

    /**
     * @param array<array-key, mixed> $eventListeners
     * @param array<string, mixed> $services
     */
    private function createContainer(array $eventListeners, array $services = []): ContainerInterface
    {
        $services['config'] = [
            'dot_controller' => [
                'event_listeners' => $eventListeners,
            ],
        ];

        return new ServiceManager(['services' => $services]);
    }

    /**
     * @return list<string>
     */
    private function triggerBeforeDispatch(AbstractController $controller): array
    {
        return $this->trigger($controller, ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH);
    }

    /**
     * @return list<string>
     */
    private function triggerAfterDispatch(AbstractController $controller): array
    {
        return $this->trigger($controller, ControllerEvent::EVENT_CONTROLLER_AFTER_DISPATCH);
    }

    /**
     * @return list<string>
     */
    private function trigger(AbstractController $controller, string $eventName): array
    {
        $log = new ArrayObject();
        $controller->getEventManager()->triggerEvent(
            new ControllerEvent($eventName, $controller, ['log' => $log])
        );

        return $log->getArrayCopy();
    }
}
