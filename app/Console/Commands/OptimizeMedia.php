<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MediaVariants;
use App\Services\SettingsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

#[Signature('media:optimize {--apply : Store derivatives; otherwise preview only} {--admin= : Admin ID for attribution} {--only= : Limit source paths to this prefix} {--limit=0 : Maximum number of pending images} {--force : Regenerate completed sources}')]
#[Description('Preview or resumably create responsive media without changing original files or catalog records')]
class OptimizeMedia extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MediaVariants $variants, SettingsService $settings, AuditLogger $audit): int
    {
        if ($this->option('apply')) {
            $admin = User::query()->find($this->option('admin'));
            if (! $admin?->isAdmin()) {
                $this->error('Apply requires a valid --admin ID.');

                return self::FAILURE;
            }
            Auth::setUser($admin);
        }
        $sources = ProductImage::query()->pluck('storage_key')->filter()->all();
        $sources = array_merge($sources, Package::query()->pluck('cover_image')->filter()->all());
        $collect = function (mixed $value) use (&$collect, &$sources): void {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $collect($item);
                }
            } elseif (is_string($value) && preg_match('~^(?:supabase/|/images/).+\.(?:jpe?g|png|webp)$~i', $value)) {
                $sources[] = $value;
            }
        };
        foreach ($settings->all() as $key => $value) {
            if (! str_starts_with($key, MediaVariants::PREFIX)) {
                $collect(json_decode((string) $value, true) ?? $value);
            }
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(public_path('images'))) as $file) {
            if ($file->isFile() && preg_match('/\.(?:jpe?g|png|webp)$/i', $file->getFilename())) {
                $sources[] = substr($file->getPathname(), strlen(public_path()));
            }
        }
        $sources = array_values(array_unique($sources));
        sort($sources);
        $done = $failed = $pending = 0;
        foreach ($sources as $source) {
            if ($this->option('only') && ! str_starts_with($source, $this->option('only'))) {
                continue;
            }
            if (! $this->option('force') && $variants->manifest($source) !== null) {
                $done++;

                continue;
            }
            if ((int) $this->option('limit') > 0 && $pending >= (int) $this->option('limit')) {
                break;
            }
            $pending++;
            if (! $this->option('apply')) {
                $this->line('Pending: '.$source);

                continue;
            }
            try {
                if (str_starts_with($source, '/images/')) {
                    $resolved = realpath(public_path($source));
                    if ($resolved === false || ! str_starts_with($resolved, realpath(public_path('images')).DIRECTORY_SEPARATOR)) {
                        throw new RuntimeException('Source must be inside the public image directory.');
                    }
                    $contents = file_get_contents($resolved);
                } else {
                    $contents = Storage::disk(str_starts_with($source, 'supabase/') ? 's3' : 'public')->get($source);
                }
                if (! is_string($contents) || $contents === '') {
                    throw new RuntimeException('Source image is unreadable.');
                }
                DB::transaction(function () use ($variants, $source, $contents, $audit): void {
                    $manifest = $variants->generate($source, $contents);
                    $audit->log('media_optimized', newValues: ['source' => $source, 'original_bytes' => strlen($contents), 'variants' => $manifest['variants']]);
                });
                $this->line('Optimized: '.$source);
            } catch (Throwable $exception) {
                $failed++;
                $this->warn('Kept original: '.$source.' — '.$exception->getMessage());
            }
        }
        $this->info("Images considered: {$pending}; already optimized: {$done}; failures: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
