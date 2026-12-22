<?php

namespace Nevestul4o\NetworkController\Tests\Unit;

use Imagick;
use Nevestul4o\NetworkController\Controllers\UploadController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UploadControllerTest extends TestCase
{
    public static function imageSizes(): array
    {
        return [
            'fractional height' => [800, 450, 300, 168],
            'integer height' => [800, 600, 300, 225],
            'minimum height' => [800, 1, 300, 1],
            'no upscaling' => [200, 150, 200, 150],
        ];
    }

    #[DataProvider('imageSizes')]
    public function test_resize_to_300_pixels(int $width, int $height, int $expectedWidth, int $expectedHeight): void
    {
        $controller = new class extends UploadController {
            public function __construct()
            {
                // Use temporary files without initializing application upload directories.
            }

            public function resize(string $source, string $target): void
            {
                $this->resizeImage($source, $target, 300);
            }
        };

        $source = tempnam(sys_get_temp_dir(), 'original');
        $target = tempnam(sys_get_temp_dir(), 'resized');
        try {
            $image = new Imagick();
            $image->newImage($width, $height, 'white', 'png');
            $image->writeImage($source);

            $controller->resize($source, $target);

            self::assertSame(
                ['width' => $expectedWidth, 'height' => $expectedHeight],
                (new Imagick($target))->getImageGeometry()
            );
        } finally {
            unlink($source);
            unlink($target);
        }
    }
}
