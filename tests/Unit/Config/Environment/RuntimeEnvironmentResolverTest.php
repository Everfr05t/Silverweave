<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config\Environment;

use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironmentResolver;
use Everfrost\Silverweave\Config\Exception\InvalidRuntimeEnvironmentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RuntimeEnvironmentResolverTest extends TestCase
{
    #[DataProvider('validEnvironments')]
    public function testItResolvesRuntimeEnvironments(
        string $value,
        RuntimeEnvironment $expected
    ): void {
        $environment = new Environment(['APP_ENV' => $value]);

        $resolver = new RuntimeEnvironmentResolver();

        self::assertSame($expected, $resolver->resolve($environment));
    }

    public function testItRejectsMissingEnvironment(): void
    {
        $this->expectException(InvalidRuntimeEnvironmentException::class);

        (new RuntimeEnvironmentResolver())->resolve(new Environment());
    }


    #[DataProvider('invalidEnvironments')]
    public function testItRejectsInvalidEnvironments(string $value): void
    {
        $environment = new Environment(['APP_ENV' => $value]);

        $this->expectException(InvalidRuntimeEnvironmentException::class);

        (new RuntimeEnvironmentResolver())->resolve($environment);
    }


    /**
     * @return iterable<string, array{
     *     string,
     *     RuntimeEnvironment
     * }>
     */
    public static function validEnvironments(): iterable
    {
        yield 'development' => ['development', RuntimeEnvironment::Development];
        yield 'testing' => ['testing', RuntimeEnvironment::Testing];
        yield 'production' => ['production', RuntimeEnvironment::Production];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidEnvironments(): iterable
    {
        yield 'empty' => [''];
        yield 'unknown' => ['unknown'];
        yield 'uppercase' => ['PRODUCTION'];
        yield 'whitespace' => [' production '];
        yield 'unsupported alias' => ['dev'];
    }
}
