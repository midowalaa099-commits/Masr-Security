<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CatalogReconcile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

#[Signature('catalog:reconcile {manifest : Prepared catalogue JSON file}
    {--apply : Apply the reviewed preview}
    {--expect= : Preview token required when applying}
    {--actor= : Admin user ID required when applying}
    {--publish : Activate staged products only after their category and photos are ready}
    {--report= : Save the preview or result as private JSON}')]
#[Description('Preview or reconcile selling prices and publish staged catalogue listings')]
class ReconcileCatalog extends Command
{
    public function handle(CatalogReconcile $import): int
    {
        $previousActor = Auth::user();
        try {
            $path = $this->argument('manifest');
            if (! is_file($path) || ! is_readable($path)) {
                $this->error('The manifest file is not readable.');

                return self::FAILURE;
            }
            $manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if ($this->option('apply')) {
                $actor = User::query()->find($this->option('actor'));
                if ($actor === null || ! $actor->isAdmin() || ! $this->option('expect')) {
                    $this->error('Applying requires an admin --actor and the reviewed --expect preview token.');

                    return self::FAILURE;
                }
                Auth::setUser($actor);
                $result = $import->apply($manifest, $this->option('expect'), (bool) $this->option('publish'));
            } else {
                $result = $import->preview($manifest, (bool) $this->option('publish'));
            }
            if ($this->option('report')) {
                if (file_put_contents($this->option('report'), json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
                    $this->warn('The result report could not be saved.');
                }
            }
            if ($result['already_applied']) {
                $this->info('This phase was already applied. Later admin edits were preserved.');

                return self::SUCCESS;
            }
            $this->table(['Row', 'Action', 'Model', 'Price', 'Review / conflict'], collect($result['rows'])->map(fn (array $row): array => [
                $row['source_row'], $row['action'], $row['model'] ?? '', $row['quote'] ?? false ? 'Request a quote' : ($row['price'] ?? ''),
                $row['reason'] ?? implode('; ', $row['review_notes'] ?? []),
            ])->all());
            $this->line('Preview token: '.$result['token']);
            $this->info(isset($result['applied']) ? 'Reviewed catalogue changes applied.' : 'Preview only. No database or image changes were made.');

            return collect($result['rows'])->contains('action', 'conflict') ? self::FAILURE : self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error(implode(' ', $exception->validator->errors()->all()));

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            if ($previousActor !== null) {
                Auth::setUser($previousActor);
            } else {
                Auth::forgetUser();
            }
        }
    }
}
