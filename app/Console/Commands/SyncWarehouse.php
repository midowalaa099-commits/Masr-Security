<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\WarehouseSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Throwable;

#[Signature('catalog:sync-warehouse {manifest : Prepared warehouse JSON file} {--apply} {--expect=} {--actor=} {--report=} {--backup=} ')]
#[Description('Preview selling-price reconciliation and protected unpriced-product cleanup')]
class SyncWarehouse extends Command
{
    public function handle(WarehouseSync $sync): int
    {
        $previous = Auth::user();
        try {
            $manifest = json_decode(file_get_contents($this->argument('manifest')), true, flags: JSON_THROW_ON_ERROR);
            if ($this->option('apply')) {
                $actor = User::query()->find($this->option('actor'));
                if (! $actor?->isAdmin() || ! $this->option('expect')) {
                    $this->error('Applying requires an admin actor and reviewed preview token.');

                    return self::FAILURE;
                }
                Auth::setUser($actor);
                $result = $sync->apply($manifest, $this->option('expect'));
            } else {
                $result = $sync->preview($manifest);
                if ($this->option('backup')) {
                    $backup = ['products' => Product::query()->with(['images', 'specs'])->get()->toArray(), 'packages' => Package::query()->with('items')->get()->toArray(), 'categories' => Category::all()->toArray()];
                    if (file_put_contents($this->option('backup'), json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
                        throw new \RuntimeException('Backup could not be saved.');
                    }
                    chmod($this->option('backup'), 0600);
                }
            }
            if ($this->option('report')) {
                file_put_contents($this->option('report'), json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                chmod($this->option('report'), 0600);
            }
            $this->line(json_encode(['already_applied' => $result['already_applied'], 'token' => $result['token'] ?? null, 'rows' => collect($result['rows'])->countBy('action')->all(), 'cleanup' => collect($result['cleanup'] ?? [])->countBy('action')->all(), 'hidden_packages' => count($result['hide_packages'] ?? [])], JSON_THROW_ON_ERROR));

            return collect($result['rows'])->contains('action', 'conflict') ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetUser();
        }
    }
}
