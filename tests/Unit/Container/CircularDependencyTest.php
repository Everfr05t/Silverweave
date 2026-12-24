<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\CircularDependencyException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Tests\Fixtures\Container\CircularServiceA;
use Everfrost\Silverweave\Tests\Fixtures\Container\CircularServiceB;
use PHPUnit\Framework\TestCase;
use stdClass;

final class CircularDependencyTest extends TestCase
{
    private function captureCycle(Container $container, string $id): CircularDependencyException
    {
        try {
            $container->get($id);
        } catch (CircularDependencyException $exception) {
            return $exception;
        }

        self::fail('Expected circular dependency to be detected.');
    }


    public function testItDetectsDirectCircularDependencies(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (ContainerInterface $container): object => $container->get('service')
            )
        );

        $container = new Container($registry);

        $exception = $this->captureCycle($container, 'service');

        self::assertSame(['service', 'service'], $exception->path());
        self::assertSame(
            'Circular dependency detected: service -> service.',
            $exception->getMessage()
        );
    }

    public function testItDetectsIndirectCircularDependencies(): void
    {
        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forFactory(
                    'a',
                    static fn (ContainerInterface $container): object => $container->get('b')
                )
            )
            ->register(
                ServiceDefinition::forFactory(
                    'b',
                    static fn (ContainerInterface $container): object => $container->get('c')
                )
            )
            ->register(
                ServiceDefinition::forFactory(
                    'c',
                    static fn (ContainerInterface $container): object => $container->get('a')
                )
            );

        $container = new Container($registry);

        $exception = $this->captureCycle($container, 'a');

        self::assertSame(['a', 'b', 'c', 'a'], $exception->path());
    }


    public function testItDetectsAutowiringCircularDependencies(): void
    {
        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forClass(CircularServiceA::class, CircularServiceA::class)
            )
            ->register(
                ServiceDefinition::forClass(CircularServiceB::class, CircularServiceB::class)
            );

        $container = new Container($registry);

        $exception = $this->captureCycle($container, CircularServiceA::class);

        self::assertSame(
            [
                CircularServiceA::class,
                CircularServiceB::class,
                CircularServiceA::class,
            ],
            $exception->path()
        );
    }

    public function testItDetectsTransientCircularDependencies(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (ContainerInterface $container): object => $container->get('service'),
                ServiceLifetime::Transient
            )
        );

        $container = new Container($registry);

        $exception = $this->captureCycle($container, 'service');

        self::assertSame(['service', 'service'], $exception->path());
    }

    public function testItCanResolveOtherServicesAfterFailure(): void
    {
        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forFactory(
                    'circular',
                    static fn (ContainerInterface $container): object => $container->get('circular')
                )
            )
            ->register(
                ServiceDefinition::forClass('valid', stdClass::class)
            );

        $container = new Container($registry);

        $this->captureCycle($container, 'circular');

        self::assertInstanceOf(stdClass::class, $container->get('valid'));
    }

    public function testItCanRetryAfterCircularDependencyFailure(): void
    {
        $state = new class () {
            public bool $first = true;
        };

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static function (ContainerInterface $container) use ($state): object {
                    if ($state->first) {
                        $state->first = false;

                        return $container->get('service');
                    }

                    return new stdClass();
                }
            )
        );

        $container = new Container($registry);

        $exception = $this->captureCycle($container, 'service');

        self::assertSame(['service', 'service'], $exception->path());
        self::assertInstanceOf(stdClass::class, $container->get('service'));
    }

    public function testItDoesNotConfuseSharedDependenciesWithCycles(): void
    {
        $dependency = new stdClass();

        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forInstance('dependency', $dependency)
            )
            ->register(
                ServiceDefinition::forFactory(
                    'left',
                    static fn (ContainerInterface $container): object => $container->get('dependency')
                )
            )
            ->register(
                ServiceDefinition::forFactory(
                    'right',
                    static fn (ContainerInterface $container): object => $container->get('dependency')
                )
            )
            ->register(
                ServiceDefinition::forFactory(
                    'root',
                    static function (ContainerInterface $container): object {
                        $container->get('left');

                        return $container->get('right');
                    }
                )
            );

        $container = new Container($registry);

        self::assertSame($dependency, $container->get('root'));
    }
}
