<?php

namespace App\Services;

use App\Models\Product;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

/**
 * Matches a camera count to a recorder, PoE switches, hard drives and cable kits from the live catalogue.
 *
 * Imported listings carry little structured data, so the facts come from Hikvision/HiLook model codes:
 * DS-7608NXI-K1/8P is an 8-channel NVR with one drive bay and 8 PoE ports; DS-3E0518P is an 18-port switch with 16 PoE.
 */
class SystemBuilder
{
    public const MAX_CAMERAS = 64;

    /** Terabytes per camera for roughly a week of continuous H.265 recording. */
    private const TERABYTES_PER_CAMERA = 0.25;

    /** Total switch ports in the model code => PoE ports, for Hikvision's PoE switch line. */
    private const SWITCH_POE_PORTS = [5 => 4, 6 => 4, 9 => 8, 10 => 8, 18 => 16, 26 => 24, 52 => 48];

    /**
     * @return array{type: string, lines: list<array{role: string, product: Product, quantity: int, total: string}>, missing: list<string>, total: string}
     */
    public function recommend(int $cameraCount, string $cameraType, ?Product $camera = null): array
    {
        $catalog = Product::query()->visibleToShoppers()->get();
        $lines = [];
        $missing = [];

        if ($camera !== null && self::cameraKind(self::modelOf($camera)) === $cameraType) {
            $lines[] = ['role' => 'camera', 'product' => $camera, 'quantity' => $cameraCount];
        }

        $recorder = $this->cheapestRecorderPlan($catalog, $cameraCount, $cameraType);
        if ($recorder === null) {
            $missing[] = 'recorder';
        } else {
            $lines[] = ['role' => 'recorder', 'product' => $recorder['product'], 'quantity' => 1];
            foreach ($recorder['switches'] as [$switch, $quantity]) {
                $lines[] = ['role' => 'switch', 'product' => $switch, 'quantity' => $quantity];
            }
        }

        $drive = $this->drivePlan($catalog, $cameraCount, $recorder['spec']['bays'] ?? 1);
        if ($drive === null) {
            $missing[] = 'drive';
        } else {
            $lines[] = ['role' => 'drive', 'product' => $drive[0], 'quantity' => $drive[1]];
            if (self::driveTerabytes($drive[0]->name_en) * $drive[1] < self::neededTerabytes($cameraCount)) {
                $missing[] = 'drive_small';
            }
        }

        if ($cameraType === 'analog') {
            $cableKit = $catalog->filter(fn (Product $product): bool => self::isCoaxCableKit($product->name_en))->sortBy(fn (Product $product): float => (float) $product->displayPrice())->first();
            if ($cableKit === null) {
                $missing[] = 'cables';
            } else {
                $lines[] = ['role' => 'cables', 'product' => $cableKit, 'quantity' => $cameraCount];
            }
        } else {
            // Network cable runs depend on the building, so they are quoted after a site visit.
            $missing[] = 'network_cable';
        }

        $total = BigDecimal::zero();
        foreach ($lines as $index => $line) {
            $lineTotal = BigDecimal::of($line['product']->displayPrice())->multipliedBy($line['quantity']);
            $lines[$index]['total'] = (string) $lineTotal->toScale(2);
            $total = $total->plus($lineTotal);
        }

        return ['type' => $cameraType, 'lines' => $lines, 'missing' => $missing, 'total' => (string) $total->toScale(2)];
    }

    /**
     * Shopper-visible cameras that work with a recorder, grouped by kind for the picker.
     *
     * @return array{ip: Collection<int, Product>, analog: Collection<int, Product>}
     */
    public function cameras(): array
    {
        $cameras = Product::query()->visibleToShoppers()->get()
            ->filter(fn (Product $product): bool => self::cameraKind(self::modelOf($product)) !== null)
            ->sortBy(fn (Product $product): float => (float) $product->displayPrice());

        return [
            'ip' => $cameras->filter(fn (Product $product): bool => self::cameraKind(self::modelOf($product)) === 'ip')->values(),
            'analog' => $cameras->filter(fn (Product $product): bool => self::cameraKind(self::modelOf($product)) === 'analog')->values(),
        ];
    }

    public static function neededTerabytes(int $cameraCount): int
    {
        return max(1, (int) ceil($cameraCount * self::TERABYTES_PER_CAMERA));
    }

    public static function modelOf(Product $product): string
    {
        return strtoupper(trim((string) ($product->model_number ?: $product->name_en)));
    }

    /**
     * @return array{kind: string, channels: int, poe: int, bays: int}|null
     */
    public static function recorderSpec(string $model): ?array
    {
        if (! preg_match('/\bI?DS-7\d(\d{2})([NH])|\b(NVR|DVR)-\d(\d{2})/i', $model, $match)) {
            return null;
        }

        $channels = (int) ($match[1] !== '' ? $match[1] : $match[4]);
        if ($channels === 0) {
            return null;
        }

        return [
            'kind' => $match[2] !== '' ? (strtoupper($match[2]) === 'N' ? 'nvr' : 'dvr') : strtolower($match[3]),
            'channels' => $channels,
            'poe' => preg_match('/\/(\d+)P\b/i', $model, $poe) ? (int) $poe[1] : 0,
            'bays' => preg_match('/-[KQM](\d)\b/i', $model, $bays) ? max(1, (int) $bays[1]) : 1,
        ];
    }

    public static function switchPoePorts(string $model): ?int
    {
        if (! preg_match('/\bDS-3E\d{2}(\d{2})\w*P\b/i', $model, $match)) {
            return null;
        }

        return self::SWITCH_POE_PORTS[(int) $match[1]] ?? null;
    }

    public static function driveTerabytes(string $name): ?int
    {
        if (! preg_match('/\bHDD\b|hard\s*(disk|drive)/i', $name) || ! preg_match('/\b(\d+)\s*TB\b/i', $name, $match)) {
            return null;
        }

        return (int) $match[1] ?: null;
    }

    public static function cameraKind(string $model): ?string
    {
        return match (true) {
            (bool) preg_match('/\b(DS-2CD|DS-2DE|DS-2SE|IPC-)/i', $model) => 'ip',
            (bool) preg_match('/\b(DS-2CE|THC-)/i', $model) => 'analog',
            default => null,
        };
    }

    public static function isCoaxCableKit(string $name): bool
    {
        return (bool) preg_match('/cable/i', $name) && ! preg_match('/\b(cat\s*5e?|cat\s*6|utp|ethernet|network|hdmi)\b/i', $name);
    }

    /**
     * The recorder (plus PoE switches for network cameras) with the lowest combined price that covers every camera.
     *
     * @param  Collection<int, Product>  $catalog
     * @return array{product: Product, spec: array{kind: string, channels: int, poe: int, bays: int}, switches: list<array{0: Product, 1: int}>}|null
     */
    private function cheapestRecorderPlan(Collection $catalog, int $cameraCount, string $cameraType): ?array
    {
        $kind = $cameraType === 'ip' ? 'nvr' : 'dvr';
        $switches = $catalog->map(fn (Product $product): array => [$product, self::switchPoePorts(self::modelOf($product))])
            ->filter(fn (array $candidate): bool => $candidate[1] !== null);

        $best = null;
        $bestCost = null;
        foreach ($catalog as $product) {
            $spec = self::recorderSpec(self::modelOf($product));
            if ($spec === null || $spec['kind'] !== $kind || $spec['channels'] < $cameraCount) {
                continue;
            }

            $uncoveredCameras = $cameraType === 'ip' ? max(0, $cameraCount - $spec['poe']) : 0;
            $switchPlan = $uncoveredCameras > 0 ? $this->switchPlan($switches, $uncoveredCameras) : [];
            if ($switchPlan === null) {
                continue;
            }

            $cost = BigDecimal::of($product->displayPrice());
            foreach ($switchPlan as [$switch, $quantity]) {
                $cost = $cost->plus(BigDecimal::of($switch->displayPrice())->multipliedBy($quantity));
            }

            if ($bestCost === null || $cost->isLessThan($bestCost)) {
                $best = ['product' => $product, 'spec' => $spec, 'switches' => $switchPlan];
                $bestCost = $cost;
            }
        }

        return $best;
    }

    /**
     * The cheapest single switch with enough PoE ports, otherwise enough of the largest one.
     *
     * @param  Collection<int, array{0: Product, 1: int}>  $switches
     * @return list<array{0: Product, 1: int}>|null
     */
    private function switchPlan(Collection $switches, int $ports): ?array
    {
        $single = $switches->filter(fn (array $candidate): bool => $candidate[1] >= $ports)
            ->sortBy(fn (array $candidate): float => (float) $candidate[0]->displayPrice())->first();
        if ($single !== null) {
            return [[$single[0], 1]];
        }

        $largest = $switches->sortByDesc(fn (array $candidate): int => $candidate[1])->first();

        return $largest === null ? null : [[$largest[0], (int) ceil($ports / $largest[1])]];
    }

    /**
     * The smallest drive that holds about a week of footage, or as many of the largest as the recorder has bays for.
     *
     * @param  Collection<int, Product>  $catalog
     * @return array{0: Product, 1: int}|null
     */
    private function drivePlan(Collection $catalog, int $cameraCount, int $bays): ?array
    {
        $drives = $catalog->map(fn (Product $product): array => [$product, self::driveTerabytes($product->name_en)])
            ->filter(fn (array $candidate): bool => $candidate[1] !== null);
        $neededTerabytes = self::neededTerabytes($cameraCount);

        $fits = $drives->filter(fn (array $candidate): bool => $candidate[1] >= $neededTerabytes)
            ->sortBy(fn (array $candidate): array => [$candidate[1], (float) $candidate[0]->displayPrice()])->first();
        if ($fits !== null) {
            return [$fits[0], 1];
        }

        $largest = $drives->sortByDesc(fn (array $candidate): int => $candidate[1])->first();

        return $largest === null ? null : [$largest[0], min($bays, (int) ceil($neededTerabytes / $largest[1]))];
    }
}
