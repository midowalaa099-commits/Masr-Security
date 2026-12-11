<?php

namespace App\Models;

use App\Contracts\Purchasable;
use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Services\CatalogCategories;
use Brick\Math\BigDecimal;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $price
 * @property string|null $sale_price
 * @property ProductStatus $status
 * @property ProductType $type
 * @property ProductSource $source
 */
class Product extends Model implements Purchasable
{
    /** @use HasFactory<ProductFactory> */
    use Concerns\HasTranslatableAttributes, HasFactory;

    /**
     * Public-domain real-world product photography used until the owner uploads
     * the exact supplier image for this SKU.
     *
     * @var array<string, string>
     */
    private const STOREFRONT_IMAGE_FALLBACKS = [
        'HIK-DOM-4MP' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/71/HIK-VISION_security_camera.JPG/960px-HIK-VISION_security_camera.JPG',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'source' => 'manual',
    ];

    protected $fillable = [
        'category_id',
        'sku',
        'name_ar',
        'name_en',
        'slug',
        'description_ar',
        'description_en',
        'brand',
        'model_number',
        'price',
        'sale_price',
        'stock_quantity',
        'low_stock_threshold',
        'status',
        'type',
        'source',
        'featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'featured' => 'boolean',
            'status' => ProductStatus::class,
            'type' => ProductType::class,
            'source' => ProductSource::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /** @return HasMany<ProductSpec, $this> */
    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort_order');
    }

    /**
     * Specs worth showing as card chips: imported listings lead with Brand, Model (or "Warehouse model") and SKU rows, which say nothing a buyer compares on.
     *
     * @return HasMany<ProductSpec, $this>
     */
    public function headlineSpecs(): HasMany
    {
        return $this->specs()->whereNotIn('spec_key', ['Brand', 'Model', 'Warehouse model', 'SKU']);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === ProductStatus::Active;
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeVisibleToShoppers(Builder $query): Builder
    {
        return $query->active()->where('price', '>', 0)
            ->whereIn('category_id', app(CatalogCategories::class)->active()->modelKeys());
    }

    public function isVisibleToShoppers(): bool
    {
        return $this->isActive() && ! $this->requiresQuote()
            && app(CatalogCategories::class)->active()->contains('id', $this->category_id);
    }

    public function isOnSale(): bool
    {
        return $this->sale_price !== null
            && $this->sale_price > 0
            && $this->sale_price < $this->price;
    }

    /**
     * The price the customer actually pays, preferring sale price.
     */
    public function effectivePrice(): string
    {
        return $this->isOnSale() && $this->sale_price !== null ? $this->sale_price : $this->price;
    }

    public function displayPrice(): string
    {
        return $this->effectivePrice();
    }

    public function originalPrice(): string
    {
        return $this->price;
    }

    public function isAvailable(): bool
    {
        return $this->isVisibleToShoppers();
    }

    public function requiresQuote(): bool
    {
        return BigDecimal::of($this->price)->isLessThanOrEqualTo('0');
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity !== null && $this->stock_quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->isActive() && $this->stock_quantity !== null && ! $this->isOutOfStock() && $this->stock_quantity <= $this->low_stock_threshold;
    }

    // -------- Purchasable contract --------

    public function cartTypeKey(): string
    {
        return 'product';
    }

    public function purchasableId(): int
    {
        return $this->id;
    }

    public function purchasableName(): string
    {
        return $this->trans('name');
    }

    /** Customer ordering is independent of the optional internal stock count. */
    public function availableQuantity(): ?int
    {
        return $this->isAvailable() ? null : 0;
    }

    public function stockLabel(): string
    {
        if ($this->requiresQuote()) {
            return __('store.quote_price');
        }
        if ($this->isOutOfStock()) {
            return __('store.out_of_stock');
        }

        if ($this->isLowStock()) {
            return __('store.low_stock');
        }

        return __('store.in_stock');
    }

    public function firstImageUrl(): ?string
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $image->url ?? self::STOREFRONT_IMAGE_FALLBACKS[$this->sku] ?? null;
    }

    public function firstImageIsIllustrative(): bool
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $image?->isIllustrative() ?? false;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
