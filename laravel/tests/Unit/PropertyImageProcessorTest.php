<?php

namespace Tests\Unit;

use App\Exceptions\InvalidPropertyImageException;
use App\Services\PropertyImageProcessor;
use GdImage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PropertyImageProcessorTest extends TestCase
{
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    #[Test]
    public function it_resizes_the_main_and_thumbnail_to_webp(): void
    {
        $processor = new PropertyImageProcessor;
        $variants = $processor->variants($this->makeImage(2400, 1200));

        $main = getimagesizefromstring($variants['main']);
        $thumb = getimagesizefromstring($variants['thumb']);

        $this->assertSame('image/webp', $main['mime']);
        $this->assertSame('image/webp', $thumb['mime']);
        $this->assertSame(1600, $main[0]);
        $this->assertSame(800, $main[1]);
        $this->assertSame(400, $thumb[0]);
        $this->assertSame(200, $thumb[1]);
        $this->assertSame(1600, $variants['width']);
        $this->assertSame(800, $variants['height']);
        $this->assertGreaterThan(0, $variants['size']);
    }

    #[Test]
    public function it_does_not_upscale_smaller_images(): void
    {
        $processor = new PropertyImageProcessor;
        $variants = $processor->variants($this->makeImage(800, 600));

        $this->assertSame(800, $variants['width']);
        $this->assertSame(600, $variants['height']);
    }

    #[Test]
    public function it_rejects_files_that_are_not_images(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'broken').'.jpg';
        file_put_contents($path, 'this is not an image');
        $this->files[] = $path;

        $this->expectException(InvalidPropertyImageException::class);

        (new PropertyImageProcessor)->variants($path);
    }

    #[Test]
    public function it_rejects_images_smaller_than_the_minimum_size(): void
    {
        $this->expectException(InvalidPropertyImageException::class);

        (new PropertyImageProcessor)->variants($this->makeImage(120, 120));
    }

    #[Test]
    public function exif_orientation_maps_to_the_expected_rotation(): void
    {
        $this->assertSame(0, PropertyImageProcessor::rotationForOrientation(1));
        $this->assertSame(180, PropertyImageProcessor::rotationForOrientation(3));
        $this->assertSame(-90, PropertyImageProcessor::rotationForOrientation(6));
        $this->assertSame(90, PropertyImageProcessor::rotationForOrientation(8));
    }

    private function makeImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $this->assertInstanceOf(GdImage::class, $image);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 132, 204, 22));

        $path = tempnam(sys_get_temp_dir(), 'src').'.jpg';
        imagejpeg($image, $path, 90);
        imagedestroy($image);

        $this->files[] = $path;

        return $path;
    }
}
