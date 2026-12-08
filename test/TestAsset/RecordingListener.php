<?php

declare(strict_types=1);

namespace DotTest\Controller\TestAsset;

use ArrayObject;
use Dot\Controller\Event\AbstractControllerEventListener;
use Dot\Controller\Event\ControllerEvent;

/**
 * Appends "<class>::<method>" to the ArrayObject found in the event's "log" param
 */
class RecordingListener extends AbstractControllerEventListener
{
    public function onBeforeDispatch(ControllerEvent $e): void
    {
        $this->record($e, 'onBeforeDispatch');
    }

    public function onAfterDispatch(ControllerEvent $e): void
    {
        $this->record($e, 'onAfterDispatch');
    }

    private function record(ControllerEvent $e, string $method): void
    {
        $log = $e->getParam('log');
        if ($log instanceof ArrayObject) {
            $log->append(static::class . '::' . $method);
        }
    }
}
