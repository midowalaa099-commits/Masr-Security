<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogCategories
{
    private const KEY = 'storefront.categories.v1';

    /** @return Collection<int, Category> */
    public function active(): Collection
    {
        $categories = $this->all()->keyBy('id');

        return $categories->filter(function (Category $category) use ($categories): bool {
            $visited = [];
            while ($category !== null) {
                if (! $category->is_active || isset($visited[$category->id])) {
                    return false;
                }
                $visited[$category->id] = true;
                if ($category->parent_id === null) {
                    return true;
                }
                $category = $categories->get($category->parent_id);
            }

            return false;
        })->values();
    }

    /** @return Collection<int, Category> */
    public function all(): Collection
    {
        $rows = Cache::memo()->remember(self::KEY, 300, fn (): array => Category::query()
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Category $category): array => $category->getAttributes())
            ->all());

        return Category::hydrate($rows);
    }

    /** @return list<int> */
    public function descendants(int $id): array
    {
        $groups = $this->active()->groupBy('parent_id');
        $ids = [];
        $pending = [$id];
        while ($pending !== []) {
            $current = array_pop($pending);
            if (in_array($current, $ids, true)) {
                continue;
            }
            $ids[] = $current;
            foreach ($groups->get($current, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $ids;
    }

    public static function forget(): void
    {
        Cache::memo()->forget(self::KEY);
    }
}
