<?php

declare(strict_types=1);

namespace DotTest\Controller\Event;

use Dot\Controller\AbstractController;
use Dot\Controller\Event\ControllerEvent;
use Dot\Controller\Event\DispatchControllerEventsTrait as Subject;
use Dot\Controller\Exception\RuntimeException;
use Laminas\Diactoros\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use stdClass;

class DispatchControllerEventsTraitTest extends TestCase
{
    private AbstractController $subject;

    protected function setUp(): void
    {
        $this->subject = new class extends AbstractController {
            use Subject;

            public function dispatch(): ResponseInterface
            {
                return new Response();
            }
        };
    }

    public function testInvalidControllerDispatch(): void
    {
        $eventName = 'test.event.name';

        $data = ['key' => 'value'];

        $invalidController = new class {
            use Subject;
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only controllers can dispatch controller events');

        $invalidController->dispatchEvent($eventName, ['data' => $data]);
    }

    public function testDispatchWithDefaultTarget(): void
    {
        $eventName = 'test.event.name';

        $data = ['key' => 'value'];

        $result = $this->subject->dispatchEvent($eventName, ['data' => $data]);

        $this->assertInstanceOf(ControllerEvent::class, $result);

        $this->assertSame($eventName, $result->getName());
        $this->assertSame($this->subject, $result->getTarget());
        $this->assertSame($data, $result->getParam('data'));
    }

    public function testDispatchEventWithExplicitTarget(): void
    {
        $eventName = 'test.event.name';

        $data = ['key' => 'value'];

        $targetObject = new stdClass();

        $result = $this->subject->dispatchEvent($eventName, ['data' => $data], $targetObject);

        $this->assertInstanceOf(ControllerEvent::class, $result);

        $this->assertSame($eventName, $result->getName());
        $this->assertSame($targetObject, $result->getTarget());
        $this->assertSame($data, $result->getParam('data'));
    }

    public function testDispatchEventWithStringTarget(): void
    {
        $result = $this->subject->dispatchEvent('test.event.name', [], 'string-target');

        $this->assertInstanceOf(ControllerEvent::class, $result);
        $this->assertSame('string-target', $result->getTarget());
    }

    public function testDispatchEventReturnsResponseFromListenerAndStopsPropagation(): void
    {
        $eventName        = 'test.event.name';
        $listenerResponse = new Response();
        $lateListenerRan  = false;

        $this->subject->getEventManager()->attach($eventName, fn (): ResponseInterface => $listenerResponse, 10);
        $this->subject->getEventManager()->attach(
            $eventName,
            function () use (&$lateListenerRan): void {
                $lateListenerRan = true;
            },
            1
        );

        $result = $this->subject->dispatchEvent($eventName);

        $this->assertSame($listenerResponse, $result);
        $this->assertFalse($lateListenerRan);
    }

    public function testDispatchEventReturnsEventWhenListenersReturnNonResponseValues(): void
    {
        $eventName = 'test.event.name';
        $this->subject->getEventManager()->attach($eventName, fn (): string => 'not a response');

        $result = $this->subject->dispatchEvent($eventName, ['key' => 'value']);

        $this->assertInstanceOf(ControllerEvent::class, $result);
        $this->assertSame('value', $result->getParam('key'));
    }
}
