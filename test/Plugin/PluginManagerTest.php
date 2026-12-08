<?php

declare(strict_types=1);

namespace DotTest\Controller\Plugin;

use Dot\Controller\Plugin\PluginInterface;
use Dot\Controller\Plugin\PluginManager as Subject;
use Laminas\ServiceManager\Exception\InvalidServiceException;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use stdClass;

use function sprintf;

class PluginManagerTest extends TestCase
{
    protected ContainerInterface|MockObject $container;
    protected Subject $subject;

    /**
     * @throws Exception
     */
    protected function setup(): void
    {
        $this->container = $this->createStub(ContainerInterface::class);
        $this->subject   = new Subject($this->container);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws Exception
     */
    public function testInstanceOf(): void
    {
        $plugin = $this->createStub(PluginInterface::class);
        $this->expectNotToPerformAssertions();
        $this->subject->validate($plugin);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testInvalidInstanceOf(): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->subject->validate('invalidPlugin');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testInvalidScalarInstanceMessage(): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage(sprintf(
            '%s can only create instances of %s; string is invalid',
            Subject::class,
            PluginInterface::class
        ));

        $this->subject->validate('invalidPlugin');
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testInvalidObjectInstanceMessage(): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage(sprintf(
            '%s can only create instances of %s; %s is invalid',
            Subject::class,
            PluginInterface::class,
            stdClass::class
        ));

        $this->subject->validate(new stdClass());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetReturnsRegisteredPlugin(): void
    {
        $plugin  = new class implements PluginInterface {
        };
        $subject = new Subject($this->container, ['services' => ['myPlugin' => $plugin]]);

        $this->assertTrue($subject->has('myPlugin'));
        $this->assertSame($plugin, $subject->get('myPlugin'));
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testGetRejectsInvalidPlugin(): void
    {
        $subject = new Subject($this->container, ['invokables' => ['invalid' => stdClass::class]]);

        $this->expectException(InvalidServiceException::class);
        $subject->get('invalid');
    }
}
