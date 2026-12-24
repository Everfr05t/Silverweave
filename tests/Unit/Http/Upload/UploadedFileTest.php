<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http\Upload;

use Everfrost\Silverweave\Http\Upload\UploadedFile;
use Everfrost\Silverweave\Http\Upload\UploadError;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UploadedFileTest extends TestCase
{
    public function testItStoresFileMetadata(): void
    {
        $file = new UploadedFile('document.pdf', 'application/pdf', '/tmp/upload', 1024, UploadError::OK);

        self::assertSame('document.pdf', $file->clientFilename());
        self::assertSame('application/pdf', $file->clientMediaType());
        self::assertSame('/tmp/upload', $file->temporaryPath());
        self::assertSame(1024, $file->size());
        self::assertSame(UploadError::OK, $file->error());
        self::assertTrue($file->isSuccessful());
    }

    public function testItIdentifiesFailedUploads(): void
    {
        $file = new UploadedFile('', '', '', 0, UploadError::NO_FILE);

        self::assertFalse($file->isSuccessful());
        self::assertFalse($file->isUploadedFile());
    }

    public function testItRejectsMovingOrdinaryFiles(): void
    {
        $file = new UploadedFile('example.php', 'text/plain', __FILE__, 1024, UploadError::OK);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('The file is not a valid HTTP upload.');

        $file->moveTo(__FILE__ . '.upload-test');
    }

    public function testItRejectsNegativeFileSizes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new UploadedFile('example.txt', 'text/plain', '/tmp/upload', -1, UploadError::OK);
    }
}
