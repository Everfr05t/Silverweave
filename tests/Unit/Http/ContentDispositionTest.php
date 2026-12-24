<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http;

use Everfrost\Silverweave\Http\ContentDisposition;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContentDispositionTest extends TestCase
{
    public function testItCreatesAttachmentDispositions(): void
    {
        self::assertSame(
            'attachment; filename="document.pdf"; filename*=UTF-8\'\'document.pdf',
            ContentDisposition::attachment('document.pdf')
        );
    }

    public function testItSupportsUnicodeFilenames(): void
    {
        $disposition = ContentDisposition::attachment('facture décembre.pdf');

        self::assertSame(
            'attachment; filename="facture d_cembre.pdf"; filename*=UTF-8\'\'facture%20d%C3%A9cembre.pdf',
            $disposition
        );
    }

    public function testItCreatesInlineDispositions(): void
    {
        self::assertSame(
            'inline; filename="document.pdf"; filename*=UTF-8\'\'document.pdf',
            ContentDisposition::inline('document.pdf')
        );
    }

    #[DataProvider('invalidFilenameProvider')]
    public function testItRejectsInvalidFilenames(string $filename): void
    {
        $this->expectException(InvalidArgumentException::class);

        ContentDisposition::attachment($filename);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidFilenameProvider(): array
    {
        return [
            'empty' => [''],
            'parent-directory' => ['..'],
            'forward-slash' => ['../document.pdf'],
            'backslash' => ['folder\\document.pdf'],
            'header-injection' => ["document.pdf\r\nX-Test: value"],
        ];
    }
}
