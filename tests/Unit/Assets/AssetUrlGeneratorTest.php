<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Assets;

use Everfrost\Silverweave\Assets\AssetUrlGenerator;
use Everfrost\Silverweave\Assets\Exception\InvalidAssetPathException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AssetUrlGeneratorTest extends TestCase
{
    public function testItUsesRootByDefault(): void
    {
        $generator = new AssetUrlGenerator();

        self::assertSame('/assets/main.js', $generator->generate('assets/main.js'));
    }


    #[DataProvider('validUrls')]
    public function testItGeneratesPublicUrls(string $baseUrl, string $path, string $expected): void
    {
        $generator = new AssetUrlGenerator($baseUrl);

        self::assertSame($expected, $generator->generate($path));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function validUrls(): iterable
    {
        yield 'root path' => [
            '/',
            'assets/main.js',
            '/assets/main.js',
        ];
        yield 'base directory' => [
            '/build',
            'assets/main.js',
            '/build/assets/main.js',
        ];
        yield 'trailing slash' => [
            '/build/',
            'assets/main.js',
            '/build/assets/main.js',
        ];
        yield 'application subdirectory' => [
            '/evermore/build/',
            'assets/main.js',
            '/evermore/build/assets/main.js',
        ];
        yield 'absolute URL' => [
            'https://cdn.example.com',
            'assets/main.js',
            'https://cdn.example.com/assets/main.js',
        ];
        yield 'absolute URL with directory' => [
            'https://cdn.example.com/build/',
            'assets/main.js',
            'https://cdn.example.com/build/assets/main.js',
        ];
        yield 'absolute URL with port' => [
            'http://localhost:8080/build',
            'assets/main.js',
            'http://localhost:8080/build/assets/main.js',
        ];
        yield 'filename with spaces' => [
            '/build',
            'assets/my logo.webp',
            '/build/assets/my%20logo.webp',
        ];
        yield 'filename with Unicode characters' => [
            '/build',
            'assets/été.webp',
            '/build/assets/%C3%A9t%C3%A9.webp',
        ];
    }

    #[DataProvider('invalidPaths')]
    public function testItRejectsInvalidAssetPaths(string $path): void
    {
        $generator = new AssetUrlGenerator('/build');

        $this->expectException(InvalidAssetPathException::class);

        $generator->generate($path);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPaths(): iterable
    {
        yield 'empty path' => [''];
        yield 'absolute path' => ['/assets/main.js'];
        yield 'external URL' => ['https://example.com/main.js'];
        yield 'protocol relative URL' => ['//example.com/main.js'];
        yield 'parent directory' => ['../main.js'];
        yield 'nested traversal' => ['assets/../main.js'];
        yield 'current directory' => ['./main.js'];
        yield 'double separator' => ['assets//main.js'];
        yield 'trailing separator' => ['assets/'];
        yield 'Windows separator' => ['assets\\main.js'];
        yield 'Windows absolute path' => ['C:/main.js'];
        yield 'query string' => ['main.js?v=1'];
        yield 'fragment' => ['main.js#fragment'];
        yield 'encoded traversal' => ['%2e%2e/main.js'];
        yield 'encoded separator' => ['assets%2fmain.js'];
        yield 'null byte' => ["assets/\0main.js"];
        yield 'leading space' => [' main.js'];
        yield 'unsupported scheme' => ['javascript:alert(1)'];
    }


    #[DataProvider('invalidBaseUrls')]
    public function testItRejectsInvalidBaseUrls(string $baseUrl): void
    {
        $this->expectException(InvalidAssetPathException::class);

        new AssetUrlGenerator($baseUrl);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBaseUrls(): iterable
    {
        yield 'empty URL' => [''];
        yield 'relative directory' => ['build'];
        yield 'protocol relative URL' => ['//cdn.example.com'];
        yield 'unsupported scheme' => ['ftp://cdn.example.com'];
        yield 'missing host' => ['https://'];
        yield 'query string' => ['/build?v=1'];
        yield 'fragment' => ['/build#fragment'];
        yield 'directory traversal' => ['/build/../assets'];
        yield 'double separator' => ['/build//assets'];
        yield 'credentials' => ['https://user:pass@cdn.example.com'];
        yield 'encoded traversal' => ['/build/%2e%2e'];
        yield 'Windows separator' => ['/build\\assets'];
        yield 'whitespace' => [' /build'];
    }
}
