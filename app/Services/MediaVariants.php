<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaVariants
{
    public const PREFIX = 'media.variants.';

    public function __construct(private readonly SettingsService $settings) {}

    /** @return array{width: int, height: int, variants: list<array{path: string, width: int, height: int, bytes: int}>}|null */
    public function manifest(string $source): ?array
    {
        $value = $this->settings->get(self::PREFIX.hash('sha256', $this->sourceKey($source)));

        return is_string($value) ? json_decode($value, true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function sourceKey(string $source): string
    {
        $base = rtrim((string) config('filesystems.disks.s3.url'), '/');

        return $base !== '' && str_starts_with($source, $base.'/') ? substr($source, strlen($base) + 1) : $source;
    }

    public function delete(string $source): void
    {
        $source = $this->sourceKey($source);
        if (! str_starts_with($source, 'supabase/') && $this->manifest($source) === null) {
            return;
        }
        $hash = hash('sha256', $this->sourceKey($source));
        Setting::query()->where('key', self::PREFIX.$hash)->delete();
        $this->settings->flushCache();
        if (! Storage::disk('s3')->deleteDirectory('supabase/variants/'.$hash)) {
            throw new RuntimeException('The image derivatives could not be deleted.');
        }
    }

    /** @return array{width: int, height: int, variants: list<array{path: string, width: int, height: int, bytes: int}>} */
    public function generate(string $source, string $contents): array
    {
        if (! function_exists('imagewebp') || strlen($contents) > 32 * 1024 * 1024) {
            throw new RuntimeException('Image optimization is unavailable or the source exceeds 32 MB.');
        }
        $dimensions = @getimagesizefromstring($contents);
        if ($dimensions === false || $dimensions[0] * $dimensions[1] > 8000000) {
            throw new RuntimeException('The image is invalid or exceeds the safe pixel limit.');
        }
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw new RuntimeException('The image could not be decoded.');
        }
        try {
            if ($dimensions[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $file = tmpfile();
                if ($file !== false) {
                    try {
                        fwrite($file, $contents);
                        $exif = @exif_read_data(stream_get_meta_data($file)['uri']);
                        $orientation = (int) ($exif['Orientation'] ?? 1);
                        if (in_array($orientation, [2, 4, 5, 7], true)) {
                            imageflip($image, in_array($orientation, [4, 7], true) ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
                        }
                        $rotation = match ($orientation) {
                            3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0
                        };
                        if ($rotation !== 0) {
                            $rotated = imagerotate($image, $rotation, 0);
                            if ($rotated !== false) {
                                imagedestroy($image);
                                $image = $rotated;
                            }
                        }
                    } finally {
                        fclose($file);
                    }
                }
            }
            $width = imagesx($image);
            $height = imagesy($image);
            $manifest = ['width' => $width, 'height' => $height, 'variants' => []];
            $root = 'supabase/variants/'.hash('sha256', $this->sourceKey($source)).'/v1/'.substr(hash('sha256', $contents), 0, 16);
            $widths = array_unique(array_map(fn (int $size): int => min($width, $size), [160, 320, 640, 960, 1440, 1920]));
            foreach ($widths as $size) {
                $scaledHeight = max(1, (int) round($height * $size / $width));
                $scaled = imagecreatetruecolor($size, $scaledHeight);
                imagealphablending($scaled, false);
                imagesavealpha($scaled, true);
                imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
                imagecopyresampled($scaled, $image, 0, 0, 0, 0, $size, $scaledHeight, $width, $height);
                ob_start();
                try {
                    if (! imagewebp($scaled, null, 82)) {
                        throw new RuntimeException('The optimized image could not be encoded.');
                    }
                    $encoded = (string) ob_get_contents();
                } finally {
                    ob_end_clean();
                    imagedestroy($scaled);
                }
                $path = $root.'/'.$size.'.webp';
                $disk = Storage::disk('s3');
                if ($disk instanceof AwsS3V3Adapter) {
                    $disk->getClient()->putObject(['Bucket' => config('filesystems.disks.s3.bucket'), 'Key' => $path, 'Body' => $encoded,
                        'ContentType' => 'image/webp', 'CacheControl' => 'public, max-age=31536000, immutable']);
                } elseif (! $disk->put($path, $encoded, ['ContentType' => 'image/webp', 'CacheControl' => 'public, max-age=31536000, immutable'])) {
                    throw new RuntimeException('The optimized image could not be stored.');
                }
                $manifest['variants'][] = ['path' => $path, 'width' => $size, 'height' => $scaledHeight, 'bytes' => strlen($encoded)];
            }
            DB::transaction(fn () => $this->settings->set(self::PREFIX.hash('sha256', $this->sourceKey($source)), json_encode($manifest, JSON_THROW_ON_ERROR)));

            return $manifest;
        } finally {
            imagedestroy($image);
        }
    }

    /** @return array{src: string, srcset: string|null, width: int, height: int} */
    public function attributes(string $source, int $preferredWidth = 640): array
    {
        $bundled = match ($source) {
            '/images/branding/masr-security-hero.jpg' => ['name' => 'hero', 'width' => 2659, 'height' => 984, 'sizes' => [640, 1280, 1920]],
            '/images/branding/masr-security-logo.jpg' => ['name' => 'logo', 'width' => 1254, 'height' => 1254, 'sizes' => [160, 320]],
            default => null,
        };
        if ($bundled !== null) {
            $width = collect($bundled['sizes'])->first(fn (int $size): bool => $size >= $preferredWidth)
                ?? end($bundled['sizes']);
            $base = '/images/branding/masr-security-'.$bundled['name'].'-';

            return [
                'src' => asset($base.$width.'.webp'),
                'srcset' => implode(', ', array_map(fn (int $size): string => asset($base.$size.'.webp').' '.$size.'w', $bundled['sizes'])),
                'width' => $bundled['width'], 'height' => $bundled['height'],
            ];
        }

        $manifest = $this->manifest($source);
        if ($manifest === null) {
            return ['src' => $source, 'srcset' => null, 'width' => 800, 'height' => 600];
        }
        $variants = $manifest['variants'];
        $selected = collect($variants)->first(fn (array $variant): bool => $variant['width'] >= $preferredWidth) ?? end($variants);

        return ['src' => app(MediaStorage::class)->url($selected['path']),
            'srcset' => implode(', ', array_map(fn (array $variant): string => app(MediaStorage::class)->url($variant['path']).' '.$variant['width'].'w', $variants)),
            'width' => $manifest['width'], 'height' => $manifest['height']];
    }
}
