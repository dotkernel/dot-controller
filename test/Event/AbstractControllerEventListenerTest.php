<?php

declare(strict_types=1);

namespace DotTest\Controller\Event;

use ArrayObject;
use Dot\Controller\Event\AbstractControllerEventListener;
use Dot\Controller\Event\ControllerEvent;
use DotTest\Controller\TestAsset\RecordingListener;
use Laminas\EventManager\EventManager;
use PHPUnit\Framework\TestCase;

class AbstractControllerEventListenerTest extends TestCase
{
    public function testDefaultHandlersAreNoOp(): void
    {
        $listener = new class extends AbstractControllerEventListener {
        };
        $event    = new ControllerEvent(ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH, null, ['key' => 'value']);

        $listener->onBeforeDispatch($event);
        $listener->onAfterDispatch($event);

        $this->assertSame(['key' => 'value'], $event->getParams());
        $this->assertFalse($event->propagationIsStopped());
    }

    public function testAttachedListenerHandlesBothControllerEvents(): void
    {
        $events   = new EventManager();
        $listener = new RecordingListener();
        $listener->attach($events);

        $log = new ArrayObject();
        $events->triggerEvent(new ControllerEvent(ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH, null, [
            'log' => $log,
        ]));
        $events->triggerEvent(new ControllerEvent(ControllerEvent::EVENT_CONTROLLER_AFTER_DISPATCH, null, [
            'log' => $log,
        ]));

        $this->assertSame([
            RecordingListener::class . '::onBeforeDispatch',
            RecordingListener::class . '::onAfterDispatch',
        ], $log->getArrayCopy());
    }

    public function testDetachRemovesListeners(): void
    {
        $events   = new EventManager();
        $listener = new RecordingListener();
        $listener->attach($events);
        $listener->detach($events);

        $log = new ArrayObject();
        $events->triggerEvent(new ControllerEvent(ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH, null, [
            'log' => $log,
        ]));

        $this->assertSame([], $log->getArrayCopy());
    }
}
