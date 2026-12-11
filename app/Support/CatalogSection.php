<?php

namespace App\Support;

use App\Models\ProductBrand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CatalogSection
{
    /**
     * @param  Collection<int, ProductBrand>  $brands
     * @return array<string, string>
     */
    public static function options(Collection $brands): array
    {
        $options = [
            'all' => app()->getLocale() === 'ar' ? 'جميع المنتجات' : 'All Products',
        ];
        foreach ($brands as $brand) {
            $options[self::key($brand)] = $brand->name;
        }

        return $options;
    }

    /** @param array<string, string> $options */
    public static function normalize(mixed $section, array $options): string
    {
        $section = is_string($section) ? mb_strtolower(trim($section)) : '';

        return array_key_exists($section, $options) ? $section : 'all';
    }

    public static function key(ProductBrand $brand): string
    {
        $name = mb_strtolower(trim($brand->name));

        return in_array($name, ['hikvision', 'hilook', 'ezviz'], true) ? $name : 'brand-'.$brand->id;
    }

    public static function apply(Builder $query, ?ProductBrand $brand): void
    {
        if ($brand !== null) {
            $query->whereRaw('LOWER(TRIM(brand)) = ?', [mb_strtolower(trim($brand->name))]);
        }
    }
}
