<?php

namespace Tests\Feature;

use App\Services\WebpImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebpImageTest extends TestCase
{
    public function test_uploads_become_valid_webp_with_bounded_dimensions_and_size(): void
    {
        Storage::fake('public');
        foreach (['jpg', 'png', 'webp'] as $extension) {
            $path = app(WebpImageService::class)->store(
                UploadedFile::fake()->image('photo.' . $extension, 2400, 1200),
                'properties',
            );
            $bytes = Storage::disk('public')->get($path);
            $info = getimagesizefromstring($bytes);
            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame(IMAGETYPE_WEBP, $info[2]);
            $this->assertSame([1600, 800], [$info[0], $info[1]]);
            $this->assertLessThanOrEqual(250 * 1024, strlen($bytes));
        }
        $this->assertCount(3, Storage::disk('public')->allFiles());
    }

    public function test_profile_photo_uses_smaller_dimensions_and_budget(): void
    {
        Storage::fake('public');
        $path = app(WebpImageService::class)->store(
            UploadedFile::fake()->image('portrait.jpg', 1200, 1800),
            'agents',
            'photo',
            512,
            80 * 1024,
        );
        $bytes = Storage::disk('public')->get($path);
        $size = getimagesizefromstring($bytes);
        $this->assertSame(512, $size[1]);
        $this->assertLessThanOrEqual(80 * 1024, strlen($bytes));
    }

    public function test_transparency_is_preserved_and_small_images_are_not_enlarged(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(80, 40);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);
        $path = app(WebpImageService::class)->store(
            UploadedFile::fake()->createWithContent('transparent.png', $bytes),
            'properties',
        );
        $decoded = imagecreatefromstring(Storage::disk('public')->get($path));
        $this->assertSame(80, imagesx($decoded));
        $this->assertSame(
            127,
            imagecolorsforindex($decoded, imagecolorat($decoded, 0, 0))['alpha'],
        );
        imagedestroy($decoded);
    }

    public function test_watermark_is_baked_into_listing_and_project_photos_but_not_avatars(): void
    {
        Storage::fake('public');
        $source = imagecreatetruecolor(600, 400);
        imagefill($source, 0, 0, imagecolorallocate($source, 255, 255, 255));
        ob_start();
        imagepng($source);
        $bytes = ob_get_clean();
        imagedestroy($source);
        foreach (['properties', 'projects', 'agents'] as $directory) {
            $path = app(WebpImageService::class)->store(
                UploadedFile::fake()->createWithContent('photo.png', $bytes),
                $directory,
            );
            $output = imagecreatefromstring(Storage::disk('public')->get($path));
            $marked = 0;
            for ($y = 160; $y < 240; $y += 2) {
                for ($x = 150; $x < 450; $x += 2) {
                    $pixel = imagecolorsforindex($output, imagecolorat($output, $x, $y));
                    if (min($pixel['red'], $pixel['green'], $pixel['blue']) < 235) {
                        $marked++;
                    }
                }
            }
            if ($directory === 'agents') {
                $this->assertSame(0, $marked);
            } else {
                $this->assertGreaterThan(100, $marked);
            }
            $this->assertLessThanOrEqual(250 * 1024, Storage::disk('public')->size($path));
            imagedestroy($output);
        }
    }
}
