<?php

namespace App\Models;

use App\Contracts\Purchasable;
use App\Enums\ProductStatus;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string|null $base_price
 * @property string $discount_amount
 * @property ProductStatus $status
 */
class Package extends Model implements Purchasable
{
    /** @use HasFactory<PackageFactory> */
    use Concerns\HasTranslatableAttributes, HasFactory;

    protected $fillable = [
        'name_ar',
        'name_en',
        'slug',
        'description_ar',
        'description_en',
        'cover_image',
        'base_price',
        'use_component_pricing',
        'discount_amount',
        'status',
        'featured',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'use_component_pricing' => 'boolean',
            'featured' => 'boolean',
            'status' => ProductStatus::class,
        ];
    }

    /** @return HasMany<PackageItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class)->with('product');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'package_items')
            ->withPivot('quantity');
    }

    /**
     * @param  Builder<Package>  $query
     * @return Builder<Package>
     */
    public function scopeVisibleToShoppers(Builder $query): Builder
    {
        $sum = '(SELECT SUM(package_items.quantity * CASE WHEN products.sale_price > 0 AND products.sale_price < products.price THEN products.sale_price ELSE products.price END) FROM package_items JOIN products ON products.id = package_items.product_id WHERE package_items.package_id = packages.id)';

        return $query->active()->whereHas('items')
            ->whereDoesntHave('items', fn ($items) => $items->whereDoesntHave('product', fn ($products) => $products->visibleToShoppers()))
            ->where(function ($pricing) use ($sum): void {
                $pricing->where(fn ($fixed) => $fixed->where('use_component_pricing', false)->where('base_price', '>', 0))
                    ->orWhere(function ($dynamic) use ($sum): void {
                        $dynamic->where(fn ($mode) => $mode->where('use_component_pricing', true)->orWhereNull('base_price'))
                            ->where(fn ($base) => $base->whereNull('base_price')->orWhere('base_price', '>', 0))
                            ->whereRaw($sum.' > COALESCE(packages.discount_amount, 0)');
                    });
            });
    }

    /**
     * Sum of component prices before any package discount.
     */
    public function componentsTotal(): string
    {
        $total = BigDecimal::of('0.00');

        foreach ($this->items as $item) {
            if ($item->product !== null) {
                $total = $total->plus(BigDecimal::of($item->product->displayPrice())->multipliedBy($item->quantity));
            }
        }

        return (string) $total->toScale(2, RoundingMode::HalfUp);
    }

    public function useComponentPricing(): bool
    {
        return (bool) $this->use_component_pricing;
    }

    public function effectivePricing(): string
    {
        if ($this->requiresQuote()) {
            return '0.00';
        }
        if (! $this->useComponentPricing() && $this->base_price !== null) {
            return $this->base_price;
        }

        return (string) BigDecimal::max('0', BigDecimal::of($this->componentsTotal())->minus($this->discount_amount ?? '0'))->toScale(2, RoundingMode::HalfUp);
    }

    // -------- Purchasable contract --------

    public function cartTypeKey(): string
    {
        return 'package';
    }

    public function purchasableId(): int
    {
        return $this->id;
    }

    public function purchasableName(): string
    {
        return $this->trans('name');
    }

    public function displayPrice(): string
    {
        return $this->effectivePricing();
    }

    public function originalPrice(): string
    {
        return $this->componentsTotal();
    }

    /** Packages can be ordered when all component products are active. */
    public function availableQuantity(): ?int
    {
        if ($this->items->isEmpty()) {
            return 0;
        }

        foreach ($this->items as $item) {
            $product = $item->product;

            if ($product === null || ! $product->isVisibleToShoppers()) {
                return 0;
            }

        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->effectivePricing() > 0 && $this->availableQuantity() === null && $this->status === ProductStatus::Active;
    }

    public function requiresQuote(): bool
    {
        if (! $this->useComponentPricing() && $this->base_price !== null) {
            return BigDecimal::of($this->base_price)->isLessThanOrEqualTo('0');
        }

        return ($this->base_price !== null && BigDecimal::of($this->base_price)->isZero())
            || BigDecimal::of($this->componentsTotal())->isLessThanOrEqualTo($this->discount_amount ?? '0')
            || $this->items->isEmpty() || $this->items->contains(
                fn (PackageItem $item): bool => $item->product === null || $item->product->requiresQuote(),
            );
    }

    public function isOutOfStock(): bool
    {
        return $this->availableQuantity() === 0;
    }

    public function stockLabel(): string
    {
        if ($this->requiresQuote()) {
            return __('store.quote_price');
        }
        if ($this->isOutOfStock()) {
            return __('store.out_of_stock');
        }

        return __('store.in_stock');
    }

    public function firstImageUrl(): ?string
    {
        if ($this->cover_image) {
            return media_url($this->cover_image);
        }

        $item = $this->items->first();

        return $item?->product?->firstImageUrl();
    }

    public function firstImageIsIllustrative(): bool
    {
        return ! $this->cover_image && ($this->items->first()?->product?->firstImageIsIllustrative() ?? false);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
