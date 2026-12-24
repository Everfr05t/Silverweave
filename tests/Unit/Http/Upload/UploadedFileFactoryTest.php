<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Http\Upload;

use Everfrost\Silverweave\Http\Upload\UploadedFileFactory;
use Everfrost\Silverweave\Http\Upload\UploadError;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UploadedFileFactoryTest extends TestCase
{
    public function testItNormalizesSingleUploads(): void
    {
        $files = (new UploadedFileFactory())->fromArray([
            'document' => [
                'name' => 'contract.pdf',
                'type' => 'application/pdf',
                'tmp_name' => '/tmp/upload',
                'size' => 2048,
                'error' => UPLOAD_ERR_OK,
            ],
        ]);

        self::assertCount(1, $files['document']);
        self::assertSame('contract.pdf', $files['document'][0]->clientFilename());
    }

    public function testItNormalizesMultipleUploads(): void
    {
        $files = (new UploadedFileFactory())->fromArray([
            'images' => [
                'name' => ['hall.webp', 'library.webp'],
                'type' => ['image/webp', 'image/webp'],
                'tmp_name' => ['/tmp/first', '/tmp/second'],
                'size' => [1024, 2048],
                'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
            ],
        ]);

        self::assertCount(2, $files['images']);
        self::assertSame('hall.webp', $files['images'][0]->clientFilename());
        self::assertSame('library.webp', $files['images'][1]->clientFilename());
    }

    public function testItPreservesUploadErrors(): void
    {
        $files = (new UploadedFileFactory())->fromArray([
            'document' => [
                'name' => '',
                'type' => '',
                'tmp_name' => '',
                'size' => 0,
                'error' => UPLOAD_ERR_NO_FILE,
            ],
        ]);

        self::assertSame(UploadError::NO_FILE, $files['document'][0]->error());
        self::assertFalse($files['document'][0]->isSuccessful());
    }

    public function testItRejectsMalformedUploadStructures(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new UploadedFileFactory())->fromArray([
            'document' => [
                'name' => ['contract.pdf'],
                'type' => [],
                'tmp_name' => ['/tmp/upload'],
                'size' => [1024],
                'error' => [UPLOAD_ERR_OK],
            ],
        ]);
    }
}
