<?php

declare(strict_types=1);

namespace DotTest\Controller;

use Dot\Controller\AbstractActionController;
use Dot\Controller\Event\ControllerEvent;
use DotTest\Controller\TestAsset\TestController;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class AbstractActionControllerTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testNonExistingActionWillReturnResponse(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createStub(RequestHandlerInterface::class);

        $request->expects($this->any())->method('getAttribute')->withAnyParameters()->willReturn('test');

        $subject = new class extends AbstractActionController {
        };

        $response = $subject->process($request, $handler);
        $this->assertContainsOnlyInstancesOf(ResponseInterface::class, [$response]);
    }

    /**
     * @throws Exception
     */
    public function testExistingActionWillReturnResponse(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createStub(RequestHandlerInterface::class);

        $request->expects($this->any())->method('getAttribute')->withAnyParameters()->willReturn('index');

        $subject = new class extends AbstractActionController {
            public function indexAction(): ResponseInterface
            {
                return new Response();
            }
        };

        $response = $subject->process($request, $handler);
        $this->assertContainsOnlyInstancesOf(ResponseInterface::class, [$response]);
    }

    /**
     * @throws Exception
     */
    public function testNonExistingActionDelegatesToHandler(): void
    {
        $request          = (new ServerRequest())->withAttribute('action', 'missing');
        $expectedResponse = new Response();

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())
            ->method('handle')
            ->with($this->identicalTo($request))
            ->willReturn($expectedResponse);

        $controller = new TestController();

        $this->assertSame($expectedResponse, $controller->process($request, $handler));
        $this->assertSame([], $controller->calledActions);
    }

    /**
     * @return iterable<string, array{0: ServerRequest, 1: string}>
     */
    public static function actionProvider(): iterable
    {
        yield 'missing attribute defaults to index' => [new ServerRequest(), 'index'];
        yield 'empty attribute defaults to index' => [
            (new ServerRequest())->withAttribute('action', ''),
            'index',
        ];
        yield 'whitespace attribute defaults to index' => [
            (new ServerRequest())->withAttribute('action', '   '),
            'index',
        ];
        yield 'action is trimmed and lowercased' => [
            (new ServerRequest())->withAttribute('action', '  INDEX '),
            'index',
        ];
        yield 'separators are converted to camelCase' => [
            (new ServerRequest())->withAttribute('action', 'some-action_name'),
            'someActionName',
        ];
        yield 'dots are converted to camelCase' => [
            (new ServerRequest())->withAttribute('action', 'some.action.name'),
            'someActionName',
        ];
    }

    /**
     * @throws Exception
     */
    #[DataProvider('actionProvider')]
    public function testActionResolution(ServerRequest $request, string $expectedAction): void
    {
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        $controller = new TestController();
        $response   = $controller->process($request, $handler);

        $this->assertSame([$expectedAction], $controller->calledActions);
        $this->assertSame($expectedAction, (string) $response->getBody());
    }

    /**
     * @throws Exception
     */
    public function testBeforeDispatchListenerResponseShortCircuitsAction(): void
    {
        $listenerResponse = new Response();
        $controller       = new TestController();
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH,
            fn (): ResponseInterface => $listenerResponse
        );

        $afterDispatchCalled = false;
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_AFTER_DISPATCH,
            function () use (&$afterDispatchCalled): void {
                $afterDispatchCalled = true;
            }
        );

        $response = $controller->process(new ServerRequest(), $this->createStub(RequestHandlerInterface::class));

        $this->assertSame($listenerResponse, $response);
        $this->assertSame([], $controller->calledActions);
        $this->assertFalse($afterDispatchCalled);
    }

    /**
     * @throws Exception
     */
    public function testAfterDispatchListenerResponseReplacesActionResponse(): void
    {
        $listenerResponse = new Response();
        $controller       = new TestController();

        $actionResponse = null;
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_AFTER_DISPATCH,
            function (ControllerEvent $event) use (&$actionResponse, $listenerResponse): ResponseInterface {
                $actionResponse = $event->getParam('response');
                return $listenerResponse;
            }
        );

        $response = $controller->process(new ServerRequest(), $this->createStub(RequestHandlerInterface::class));

        $this->assertSame($listenerResponse, $response);
        $this->assertSame(['index'], $controller->calledActions);
        $this->assertInstanceOf(ResponseInterface::class, $actionResponse);
        $this->assertSame('index', (string) $actionResponse->getBody());
    }

    /**
     * @throws Exception
     */
    public function testDispatchEventsReceiveExpectedParams(): void
    {
        $request    = (new ServerRequest())->withAttribute('action', 'index');
        $handler    = $this->createStub(RequestHandlerInterface::class);
        $controller = new TestController();

        $beforeParams = [];
        $afterParams  = [];
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH,
            function (ControllerEvent $event) use (&$beforeParams): void {
                $beforeParams = $event->getParams();
            }
        );
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_AFTER_DISPATCH,
            function (ControllerEvent $event) use (&$afterParams): void {
                $afterParams = $event->getParams();
            }
        );

        $response = $controller->process($request, $handler);

        $this->assertSame($request, $beforeParams['request']);
        $this->assertSame($handler, $beforeParams['handler']);
        $this->assertSame($controller, $beforeParams['controller']);
        $this->assertSame('indexAction', $beforeParams['method']);

        $this->assertSame($request, $afterParams['request']);
        $this->assertSame($handler, $afterParams['handler']);
        $this->assertSame($controller, $afterParams['controller']);
        $this->assertSame('indexAction', $afterParams['method']);
        $this->assertSame($response, $afterParams['response']);
    }

    /**
     * @throws Exception
     */
    public function testBeforeDispatchListenerCanReplaceRequest(): void
    {
        $controller = new TestController();
        $controller->getEventManager()->attach(
            ControllerEvent::EVENT_CONTROLLER_BEFORE_DISPATCH,
            function (ControllerEvent $event): void {
                /** @var ServerRequest $request */
                $request = $event->getParam('request');
                $event->setParam('request', $request->withAttribute('injected', 'from-listener'));
            }
        );

        $request  = (new ServerRequest())->withAttribute('action', 'request-attribute');
        $response = $controller->process($request, $this->createStub(RequestHandlerInterface::class));

        $this->assertSame('from-listener', (string) $response->getBody());
        $this->assertNotSame($request, $controller->getRequest());
        $this->assertSame('from-listener', $controller->getRequest()->getAttribute('injected'));
    }
}
