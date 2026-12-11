<?php

namespace App\Services;

use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MediaStorage
{
    private const STORAGE_PREFIX = 'supabase/';

    public function store(UploadedFile $file, string $directory): string
    {
        $path = self::STORAGE_PREFIX.$directory.'/'.Str::uuid().'.'.$file->guessExtension();
        $disk = Storage::disk('s3');

        if ($disk instanceof AwsS3V3Adapter) {
            // Supabase controls public downloads at the bucket level, not through object ACLs.
            $contents = $file->get();

            if ($contents === false || $contents === '') {
                throw new RuntimeException('The image could not be read.');
            }

            $disk->getClient()->putObject([
                'Bucket' => config('filesystems.disks.s3.bucket'),
                'Key' => $path,
                'Body' => $contents,
                'ContentType' => $file->getMimeType(),
                'CacheControl' => 'public, max-age=31536000, immutable',
            ]);
        } else {
            $storedPath = $file->store(self::STORAGE_PREFIX.$directory, 's3');

            if ($storedPath === false) {
                throw new RuntimeException('The image could not be stored in object storage.');
            }

            $path = $storedPath;
        }

        try {
            $contents = $file->get();
            if (is_string($contents) && $contents !== '') {
                app(MediaVariants::class)->generate($path, $contents);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $path;
    }

    public function url(?string $path): string
    {
        if (blank($path)) {
            return '';
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        $disk = Str::startsWith($path, self::STORAGE_PREFIX) ? 's3' : 'public';

        $filesystem = Storage::disk($disk);

        return $filesystem->url($path);
    }

    /**
     * @param  list<string>  $paths
     * @return list<string> Failed storage keys.
     */
    public function deleteMany(array $paths): array
    {
        $paths = array_values(array_unique(array_filter($paths, fn (string $path): bool => filled($path) && ! Str::startsWith($path, ['http://', 'https://', '/']))));
        if ($paths === []) {
            return [];
        }
        $objects = array_values(array_filter($paths, fn (string $path): bool => Str::startsWith($path, self::STORAGE_PREFIX)));
        $failed = [];
        $disk = Storage::disk('s3');
        if ($disk instanceof AwsS3V3Adapter) {
            foreach (array_chunk($objects, 1000) as $chunk) {
                try {
                    $result = $disk->getClient()->deleteObjects([
                        'Bucket' => config('filesystems.disks.s3.bucket'),
                        'Delete' => ['Objects' => array_map(fn (string $key): array => ['Key' => $key], $chunk), 'Quiet' => true],
                    ]);
                    foreach ($result['Errors'] ?? [] as $error) {
                        $failed[] = $error['Key'];
                    }
                } catch (Throwable $exception) {
                    report($exception);
                    $failed = array_merge($failed, $chunk);
                }
            }
            $paths = array_values(array_diff($paths, $objects));
            foreach (array_diff($objects, $failed) as $path) {
                try {
                    app(MediaVariants::class)->delete($path);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed[] = $path;
                }
            }
        }
        foreach ($paths as $path) {
            try {
                $this->delete($path);
            } catch (Throwable $exception) {
                report($exception);
                $failed[] = $path;
            }
        }

        return $failed;
    }

    public function delete(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['http://', 'https://', '/'])) {
            return;
        }

        $disk = Str::startsWith($path, self::STORAGE_PREFIX) ? 's3' : 'public';

        app(MediaVariants::class)->delete($path);
        if (! Storage::disk($disk)->delete($path)) {
            throw new RuntimeException('The image could not be deleted from object storage.');
        }
    }
}
