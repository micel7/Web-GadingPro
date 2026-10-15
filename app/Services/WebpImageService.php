<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebpImageService
{
    public function store(
        UploadedFile $file,
        string $directory,
        string $field = 'images',
        ?int $maxDimension = null,
        ?int $maxBytes = null,
    ): string {
        if (
            !extension_loaded('gd') ||
            !function_exists('imagewebp') ||
            !(gd_info()['WebP Support'] ?? false)
        ) {
            throw ValidationException::withMessages([
                $field => 'Server perlu ekstensi PHP GD dengan dukungan WebP untuk memproses foto.',
            ]);
        }

        $size = @getimagesize($file->getRealPath());
        if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([
                $field => 'Foto harus berupa JPG, PNG, atau WebP yang valid.',
            ]);
        }
        [$width, $height] = $size;
        $maxDimension ??= (int) config('property_images.max_dimension');
        $maxBytes ??= (int) config('property_images.max_output_bytes');
        if (
            $width < 1 ||
            $height < 1 ||
            $width * $height > config('property_images.max_input_pixels')
        ) {
            throw ValidationException::withMessages([
                $field => 'Resolusi foto maksimal 24 megapiksel. Perkecil foto sebelum diunggah.',
            ]);
        }
        $memoryLimit = trim(ini_get('memory_limit'));
        if ($memoryLimit !== '-1') {
            $unit = strtolower(substr($memoryLimit, -1));
            $limit =
                (int) $memoryLimit *
                match ($unit) {
                    'g' => 1024 ** 3,
                    'm' => 1024 ** 2,
                    'k' => 1024,
                    default => 1,
                };
            $estimated =
                memory_get_usage(true) +
                $width * $height * 8 +
                $maxDimension ** 2 * 8 +
                16 * 1024 ** 2;
            if ($estimated > $limit) {
                throw ValidationException::withMessages([
                    $field =>
                        'Resolusi foto melebihi kapasitas pemrosesan server. Perkecil foto terlebih dahulu.',
                ]);
            }
        }

        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (!$source) {
            throw ValidationException::withMessages([
                $field => 'Foto tidak dapat dibaca. Pilih file gambar lain.',
            ]);
        }
        $canvas = null;
        try {
            // Apply phone-camera orientation before stripping metadata during encoding.
            if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file->getRealPath());
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $angle = match ($orientation) {
                    3 => 180,
                    5, 6 => 270,
                    7, 8 => 90,
                    default => 0,
                };
                if ($angle) {
                    $rotated = imagerotate($source, $angle, 0);
                    if ($rotated === false) {
                        throw ValidationException::withMessages([
                            $field => 'Orientasi foto tidak dapat diproses.',
                        ]);
                    }
                    imagedestroy($source);
                    $source = $rotated;
                }
                if (in_array($orientation, [2, 5, 7], true)) {
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                }
                if ($orientation === 4) {
                    imageflip($source, IMG_FLIP_VERTICAL);
                }
            }
            $width = imagesx($source);
            $height = imagesy($source);
            $edge = min($maxDimension, max($width, $height));
            do {
                $ratio = min(1, $edge / max($width, $height));
                $newWidth = max(1, (int) round($width * $ratio));
                $newHeight = max(1, (int) round($height * $ratio));
                $canvas = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
                imagecopyresampled(
                    $canvas,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $newWidth,
                    $newHeight,
                    $width,
                    $height,
                );
                if (in_array(trim($directory, '/'), ['properties', 'projects'], true)) {
                    $this->applyWatermark($canvas, $field);
                }
                foreach (
                    array_unique([(int) config('property_images.quality'), 68, 58])
                    as $quality
                ) {
                    ob_start();
                    try {
                        $success = imagewebp($canvas, null, $quality);
                        $encoded = ob_get_contents();
                    } finally {
                        ob_end_clean();
                    }
                    // GD can report success without output: validate the actual bytes too.
                    if (!$success || !$encoded || !@getimagesizefromstring($encoded)) {
                        throw ValidationException::withMessages([
                            $field => 'Konversi WebP gagal. Coba gunakan foto lain.',
                        ]);
                    }
                    if (strlen($encoded) <= $maxBytes) {
                        break;
                    }
                }
                imagedestroy($canvas);
                $canvas = null;
                if (strlen($encoded) <= $maxBytes) {
                    break;
                }
                $edge = (int) floor($edge * 0.75);
            } while ($edge >= 160);

            if (strlen($encoded) > $maxBytes) {
                throw ValidationException::withMessages([
                    $field => 'Foto tidak dapat dikompres ke batas ukuran. Pilih foto lain.',
                ]);
            }
            $path = trim($directory, '/') . '/' . Str::uuid() . '.webp';
            if (!Storage::disk('public')->put($path, $encoded)) {
                throw new \RuntimeException('Foto WebP tidak dapat disimpan.');
            }

            return $path;
        } finally {
            if ($canvas) {
                imagedestroy($canvas);
            }
            imagedestroy($source);
        }
    }

    private function applyWatermark(\GdImage $canvas, string $field): void
    {
        $path = public_path(config('property_images.watermark_path'));
        $logo = is_file($path) ? @imagecreatefrompng($path) : false;
        if (!$logo) {
            throw ValidationException::withMessages([
                $field => 'Logo watermark tidak dapat dibaca. Hubungi admin.',
            ]);
        }

        $scaled = null;
        try {
            // The supplied logo is already translucent. Normalize its strongest alpha
            // before applying the configured opacity, avoiding an invisible double fade.
            $minimumAlpha = 127;
            for ($y = 0; $y < imagesy($logo); $y++) {
                for ($x = 0; $x < imagesx($logo); $x++) {
                    $color = imagecolorsforindex($logo, imagecolorat($logo, $x, $y));
                    $minimumAlpha = min($minimumAlpha, $color['alpha']);
                }
            }
            $alphaScale = 127 / max(1, 127 - $minimumAlpha);
            // Remove transparent padding so the visible logo has consistent sizing.
            $cropped = imagecropauto($logo, IMG_CROP_TRANSPARENT);
            if ($cropped !== false) {
                imagedestroy($logo);
                $logo = $cropped;
            }
            $width = imagesx($canvas);
            $height = imagesy($canvas);
            // Match the browser preview and keep logo sizing consistent in square thumbnails.
            $watermarkEdge = min($width, $height) * config('property_images.watermark_width_ratio');
            $ratio = min($watermarkEdge / imagesx($logo), $watermarkEdge / imagesy($logo));
            $logoWidth = max(1, (int) round(imagesx($logo) * $ratio));
            $logoHeight = max(1, (int) round(imagesy($logo) * $ratio));
            $scaled = imagecreatetruecolor($logoWidth, $logoHeight);
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
            imagecopyresampled(
                $scaled,
                $logo,
                0,
                0,
                0,
                0,
                $logoWidth,
                $logoHeight,
                imagesx($logo),
                imagesy($logo),
            );
            $opacity = max(0, min(1, (float) config('property_images.watermark_opacity')));
            for ($y = 0; $y < $logoHeight; $y++) {
                for ($x = 0; $x < $logoWidth; $x++) {
                    $pixel = imagecolorat($scaled, $x, $y);
                    $alpha = (int) round(
                        127 - (127 - (($pixel >> 24) & 127)) * $opacity * $alphaScale,
                    );
                    imagesetpixel($scaled, $x, $y, ($alpha << 24) | ($pixel & 0xffffff));
                }
            }
            imagealphablending($canvas, true);
            imagecopy(
                $canvas,
                $scaled,
                (int) round(($width - $logoWidth) / 2),
                (int) round(($height - $logoHeight) / 2),
                0,
                0,
                $logoWidth,
                $logoHeight,
            );
            imagealphablending($canvas, false);
        } finally {
            if ($scaled) {
                imagedestroy($scaled);
            }
            imagedestroy($logo);
        }
    }
}
