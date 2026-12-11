<?php

namespace App\Services;

use App\Models\ProductSpec;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shop spec filters built from the specs products already have.
 *
 * Imported spec values are inconsistent ("2560 × 1440", "2304*1296", "4 MP"), so each facet normalises them to one comparable value first.
 */
class SpecFacets
{
    public const FACETS = ['type', 'resolution', 'lens'];

    /**
     * Narrows the query to the selected facet values and returns the options to show, each counted against the other selections.
     *
     * @param  array<string, string|null>  $selected
     * @return array<string, array<string, array{label: string, count: int}>>
     */
    public function apply(Builder $query, array $selected): array
    {
        $selected = array_filter(array_intersect_key($selected, array_flip(self::FACETS)), fn ($value): bool => filled($value));
        $valuesByProduct = [];
        $labels = [];

        $specs = ProductSpec::query()
            ->whereIn('product_id', (clone $query)->reorder()->select('id'))
            ->whereIn('spec_key', ['Product type', 'Rated resolution', 'Maximum resolution', 'Resolution', 'Lens'])
            ->orderByRaw("CASE spec_key WHEN 'Rated resolution' THEN 0 ELSE 1 END")
            ->get(['product_id', 'spec_key', 'spec_value_en', 'spec_value_ar']);

        foreach ($specs as $spec) {
            [$facet, $value, $label] = $this->normalise($spec);
            if ($value === null || isset($valuesByProduct[$spec->product_id][$facet])) {
                continue;
            }
            $valuesByProduct[$spec->product_id][$facet] = $value;
            $labels[$facet][$value] ??= $label;
        }

        $matches = fn (array $values, ?string $except = null): bool => collect($selected)
            ->every(fn (string $value, string $facet): bool => $facet === $except || ($values[$facet] ?? null) === $value);

        $options = [];
        foreach (self::FACETS as $facet) {
            foreach ($valuesByProduct as $values) {
                if (isset($values[$facet]) && $matches($values, $facet)) {
                    $options[$facet][$values[$facet]] = ['label' => $labels[$facet][$values[$facet]], 'count' => ($options[$facet][$values[$facet]]['count'] ?? 0) + 1];
                }
            }
            if (isset($selected[$facet]) && ! isset($options[$facet][$selected[$facet]])) {
                $options[$facet][$selected[$facet]] = ['label' => $selected[$facet], 'count' => 0];
            }
        }

        if ($selected !== []) {
            $query->whereIn('id', array_keys(array_filter($valuesByProduct, $matches)));
        }

        return array_map(fn (array $facetOptions): array => $this->sorted($facetOptions), array_filter($options));
    }

    /**
     * @return array{0: string, 1: string|null, 2: string}
     */
    public function normalise(ProductSpec $spec): array
    {
        $english = trim((string) $spec->spec_value_en);
        $lens = preg_match('/^(\d+(?:\.\d+)?)\s*mm$/i', $english, $match) ? $match[1].' mm' : null;
        $megapixels = self::megapixels($english);

        return match ($spec->spec_key) {
            'Product type' => ['type', $english !== '' ? $english : null, $spec->value()],
            'Lens' => ['lens', $lens, (string) $lens],
            default => ['resolution', $megapixels ? (string) $megapixels : null, __('store.megapixels', ['count' => $megapixels])],
        };
    }

    /**
     * Megapixels from "4 MP", "1080p / 2MP" or a pixel size such as "2560 × 1440" (rounded, as cameras are sold).
     */
    public static function megapixels(string $value): ?int
    {
        if (preg_match('/(\d+)\s*MP\b/i', $value, $match)) {
            return (int) $match[1];
        }
        if (preg_match('/(\d{3,4})\s*[×x*]\s*(\d{3,4})/u', $value, $match)) {
            return (int) round($match[1] * $match[2] / 1_000_000) ?: null;
        }

        return null;
    }

    /**
     * @param  array<string, array{label: string, count: int}>  $options
     * @return array<string, array{label: string, count: int}>
     */
    private function sorted(array $options): array
    {
        uksort($options, fn ($a, $b): int => strnatcmp((string) $a, (string) $b));

        return $options;
    }
}
