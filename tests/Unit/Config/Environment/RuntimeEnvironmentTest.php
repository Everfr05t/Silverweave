<?php


declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config\Environment;

use Everfrost\Silverweave\Config\Environment\RuntimeEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RuntimeEnvironmentTest extends TestCase
{
    #[DataProvider('environments')]
    public function testItIdentifiesRuntimeEnvironments(
        RuntimeEnvironment $environment,
        bool $development,
        bool $testing,
        bool $production,
        bool $debug
    ): void {
        self::assertSame($development, $environment->isDevelopment());
        self::assertSame($testing, $environment->isTesting());
        self::assertSame($production, $environment->isProduction());
        self::assertSame($debug, $environment->isDebug());
    }


    /**
     * @return iterable<string, array{
     *     RuntimeEnvironment,
     *     bool,
     *     bool,
     *     bool,
     *     bool
     * }>
     */
    public static function environments(): iterable
    {
        yield 'development' => [
            RuntimeEnvironment::Development, true, false, false, true
        ];
        yield 'testing' => [
            RuntimeEnvironment::Testing, false, true, false, true
        ];
        yield 'production' => [
            RuntimeEnvironment::Production, false, false, true, false
        ];
    }
}
