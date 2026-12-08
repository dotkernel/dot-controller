<?php

declare(strict_types=1);

namespace DotTest\Controller\TestAsset;

use Dot\Controller\AbstractActionController;
use Laminas\Diactoros\Response\TextResponse;
use Psr\Http\Message\ResponseInterface;

class TestController extends AbstractActionController
{
    /** @var list<string> */
    public array $calledActions = [];

    public function indexAction(): ResponseInterface
    {
        $this->calledActions[] = 'index';
        return new TextResponse('index');
    }

    public function someActionNameAction(): ResponseInterface
    {
        $this->calledActions[] = 'someActionName';
        return new TextResponse('someActionName');
    }

    public function requestAttributeAction(): ResponseInterface
    {
        $this->calledActions[] = 'requestAttribute';
        return new TextResponse((string) $this->getRequest()->getAttribute('injected', 'missing'));
    }
}
