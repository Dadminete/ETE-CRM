<?php

namespace Tests\Support;

use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class TestImage
{
    public static function png(string $name = 'test-image.png'): File
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );

        if (! is_string($contents)) {
            throw new RuntimeException('Invalid PNG test fixture.');
        }

        return UploadedFile::fake()->createWithContent($name, $contents);
    }
}
