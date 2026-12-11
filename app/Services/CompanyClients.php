<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\CompanyProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * @phpstan-type ClientRecord array{id: string, name_en: string, name_ar: string, logo: string, sector: string, sort_order: int, active: bool, homepage: bool, source_url?: string|null}
 * @phpstan-type ClientView array{id: string, name_en: string, name_ar: string, logo: string, sector: string, sort_order: int, active: bool, homepage: bool, source_url?: string|null, name: string, url: string}
 */
class CompanyClients
{
    public const KEY = 'company_clients';

    public function __construct(private readonly MediaStorage $media, private readonly AuditLogger $audit, private readonly SettingsService $settings) {}

    /** @return list<ClientRecord> */
    public function defaults(): array
    {
        $clients = [];
        foreach (CompanyProfile::clientGroups() as $sector => $ids) {
            foreach ($ids as $id) {
                $clients[] = ['id' => $id, 'name_en' => trans('company.client_names.'.$id, [], 'en'), 'name_ar' => trans('company.client_names.'.$id, [], 'ar'),
                    'logo' => '/images/company-profile/clients/'.$id.'.webp', 'sector' => $sector, 'sort_order' => count($clients), 'active' => true,
                    'homepage' => in_array($id, ['amreya-cement', 'sesco-trans', 'helnan', 'baity-food', 'ganzouri', 'alexandria-university'], true)];
            }
        }

        return $clients;
    }

    /** @return list<ClientRecord> */
    public function all(): array
    {
        $json = DB::transactionLevel() > 0 ? Setting::query()->where('key', self::KEY)->value('value') : $this->settings->get(self::KEY);

        return $json === null ? $this->defaults() : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return Collection<int, ClientView> */
    public function visible(bool $homepage = false): Collection
    {
        return collect($this->all())->filter(fn (array $client): bool => $client['active'] && (! $homepage || $client['homepage']))
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])->values()->map($this->present(...));
    }

    /**
     * @param  ClientRecord  $client
     * @return ClientView
     */
    private function present(array $client): array
    {
        return $client + ['name' => $client['name_'.app()->getLocale()], 'url' => $this->media->url($client['logo'])];
    }

    public function version(): string
    {
        return hash('sha256', json_encode($this->all(), JSON_THROW_ON_ERROR));
    }

    /** @param array<string, mixed> $input */
    public function save(?string $id, array $input, ?UploadedFile $file): string
    {
        $newLogo = $file ? $this->media->store($file, 'clients') : null;
        try {
            return DB::transaction(function () use ($id, $input, $newLogo): string {
                Setting::query()->insertOrIgnore(['key' => self::KEY, 'value' => json_encode($this->defaults(), JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
                $setting = Setting::query()->where('key', self::KEY)->lockForUpdate()->firstOrFail();
                $clients = json_decode($setting->value, true, flags: JSON_THROW_ON_ERROR);
                if (! hash_equals(hash('sha256', json_encode($clients, JSON_THROW_ON_ERROR)), $input['version'])) {
                    throw ValidationException::withMessages(['version' => __('catalog.client_conflict')]);
                }
                $existing = collect($clients)->firstWhere('id', $id);
                abort_if($id !== null && $existing === null, 404);
                $id ??= (string) Str::uuid();
                if (collect($clients)->contains(fn (array $client): bool => $client['id'] !== $id && Str::lower(trim($client['name_en'])) === Str::lower(trim($input['name_en'])))) {
                    throw ValidationException::withMessages(['name_en' => __('catalog.client_duplicate')]);
                }
                $record = ['id' => $id, 'name_en' => $input['name_en'], 'name_ar' => $input['name_ar'], 'sector' => $input['sector'],
                    'sort_order' => (int) $input['sort_order'], 'active' => (bool) ($input['active'] ?? false), 'homepage' => (bool) ($input['homepage'] ?? false),
                    'logo' => $newLogo ?? $existing['logo'] ?? null, 'source_url' => $input['source_url'] ?? $existing['source_url'] ?? null];
                if ($record['logo'] === null) {
                    throw ValidationException::withMessages(['logo' => __('catalog.logo_required')]);
                }
                $clients = collect($clients)->reject(fn (array $client): bool => $client['id'] === $id)->push($record)->values()->all();
                $setting->update(['value' => json_encode($clients, JSON_THROW_ON_ERROR)]);
                $this->audit->log('client_saved', $setting, $existing, $record);
                DB::afterCommit(fn () => $this->settings->flushCache());
                if ($newLogo && $existing) {
                    DB::afterCommit(function () use ($existing): void {
                        try {
                            $this->media->delete($existing['logo']);
                        } catch (Throwable $exception) {
                            report($exception);
                            $this->audit->log('client_logo_cleanup_failed', newValues: ['logo' => $existing['logo']]);
                        }
                    });
                }

                return $id;
            });
        } catch (Throwable $exception) {
            if ($newLogo) {
                try {
                    $this->media->delete($newLogo);
                } catch (Throwable $cleanup) {
                    report($cleanup);
                }
            }
            throw $exception;
        }
    }
}
