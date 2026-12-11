<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\PackageItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageItem extends Model
{
    /** @use HasFactory<PackageItemFactory> */
    use HasFactory;

    protected $fillable = [
        'package_id',
        'product_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function lineTotal(): string
    {
        return (string) BigDecimal::of($this->product?->displayPrice() ?? '0')->multipliedBy($this->quantity)->toScale(2);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
