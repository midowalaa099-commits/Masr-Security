<?php

namespace App\Services;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use Brick\Math\BigDecimal;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Reads and writes the admin price sheet: existing SKUs get new prices, unknown SKUs become draft products.
 */
class ProductSpreadsheet
{
    public const COLUMNS = ['sku', 'name_en', 'name_ar', 'price', 'sale_price', 'category_slug', 'brand'];

    private const MAX_ROWS = 1000;

    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
        private readonly AuditLogger $audit,
        private readonly BulkPriceCalculator $calculator,
    ) {}

    public function export(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::COLUMNS));
        foreach (Product::query()->with('category:id,slug')->lazyById(500) as $product) {
            $writer->addRow(Row::fromValues([
                $product->sku, $product->name_en, $product->name_ar, (float) $product->price,
                $product->sale_price === null ? null : (float) $product->sale_price,
                $product->category?->slug, $product->brand,
            ], detectFormulas: false));
        }
        $writer->close();
    }

    /**
     * @return array{scope: string, file_name: string, prices: array<int, array{price: string, sale_price?: string}>, new_products: list<array<string, mixed>>, errors: list<array{row: int, sku: string, message: string}>}
     */
    public function read(string $path, string $fileName): array
    {
        $rows = $this->rows($path);
        $products = Product::query()->pluck('id', 'sku')->mapWithKeys(fn (int $id, string $sku): array => [mb_strtolower($sku) => $id]);
        $categories = Category::query()->pluck('id', 'slug');
        $brands = ProductBrand::query()->pluck('name')->mapWithKeys(fn (string $name): array => [mb_strtolower($name) => $name]);
        $result = ['scope' => 'spreadsheet', 'file_name' => mb_substr($fileName, 0, 255), 'prices' => [], 'new_products' => [], 'errors' => []];
        $seen = [];

        foreach ($rows as $line => $row) {
            $sku = $this->text($row['sku'] ?? null);
            $error = fn (string $message): array => ['row' => $line, 'sku' => $sku, 'message' => $message];
            if ($sku === '' || mb_strlen($sku) > 100) {
                $result['errors'][] = $error(__('pricing.sheet_invalid_sku'));

                continue;
            }
            if (isset($seen[mb_strtolower($sku)])) {
                $result['errors'][] = $error(__('pricing.sheet_duplicate_sku'));

                continue;
            }
            $seen[mb_strtolower($sku)] = true;
            $price = $this->money($row['price'] ?? null);
            $salePrice = $this->money($row['sale_price'] ?? null);
            if ($price === null || $price === false || $salePrice === false) {
                $result['errors'][] = $error(__('pricing.sheet_invalid_price'));

                continue;
            }

            $productId = $products[mb_strtolower($sku)] ?? null;
            if ($productId !== null) {
                $result['prices'][$productId] = ['price' => $price] + ($salePrice === null ? [] : ['sale_price' => $salePrice]);

                continue;
            }

            $nameEn = $this->text($row['name_en'] ?? null);
            $nameAr = $this->text($row['name_ar'] ?? null);
            $categorySlug = $this->text($row['category_slug'] ?? null);
            $brand = $this->text($row['brand'] ?? null);
            $invalid = match (true) {
                $nameEn === '' || $nameAr === '' || mb_strlen($nameEn) > 255 || mb_strlen($nameAr) > 255 => __('pricing.sheet_names_required'),
                $categorySlug !== '' && ! isset($categories[$categorySlug]) => __('pricing.sheet_unknown_category'),
                $brand !== '' && ! isset($brands[mb_strtolower($brand)]) => __('pricing.sheet_unknown_brand'),
                default => ($reason = $this->calculator->invalidReason(['price' => $price, 'sale_price' => $salePrice])) === null ? null : __('pricing.'.$reason),
            };
            if ($invalid !== null) {
                $result['errors'][] = $error($invalid);

                continue;
            }
            $result['new_products'][] = [
                'sku' => $sku, 'name_en' => $nameEn, 'name_ar' => $nameAr, 'price' => $price, 'sale_price' => $salePrice,
                'category_id' => $categorySlug === '' ? null : $categories[$categorySlug],
                'brand' => $brand === '' ? null : $brands[mb_strtolower($brand)],
            ];
        }

        return $result;
    }

    /** @param list<array<string, mixed>> $rows */
    public function createProducts(array $rows, int $batchId): void
    {
        foreach ($rows as $row) {
            $taken = Product::query()->whereRaw('LOWER(sku) = ?', [mb_strtolower($row['sku'])])->exists();
            $categoryGone = $row['category_id'] !== null && ! Category::query()->whereKey($row['category_id'])->exists();
            if ($taken || $categoryGone) {
                throw ValidationException::withMessages(['pricing' => __('pricing.changed_since_preview')]);
            }
            $product = Product::create($row + [
                'slug' => $this->slugs->generate($row['name_en'], 'product', new Product),
                'stock_quantity' => null, 'low_stock_threshold' => 5, 'featured' => false,
                'status' => ProductStatus::Draft, 'type' => ProductType::Simple, 'source' => ProductSource::Manual,
            ]);
            $this->audit->log('spreadsheet_product_created', $product, newValues: $row + ['batch_id' => $batchId]);
        }
    }

    /** @return array<int, array<string, mixed>> spreadsheet line number => values keyed by column name */
    private function rows(string $path): array
    {
        $reader = new Reader;
        $rows = [];
        $headers = null;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $values = $row->toArray();
                    if ($headers === null) {
                        $headers = array_map(fn (mixed $value): string => str_replace(' ', '_', mb_strtolower($this->text($value))), $values);

                        continue;
                    }
                    if ($row->isEmpty()) {
                        continue;
                    }
                    if (count($rows) === self::MAX_ROWS) {
                        throw ValidationException::withMessages(['file' => __('pricing.sheet_too_many_rows', ['max' => self::MAX_ROWS])]);
                    }
                    $rows[$line] = collect($headers)->filter()->mapWithKeys(fn (string $header, int $index): array => [$header => $values[$index] ?? null])->all();
                }
                break;
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => __('pricing.sheet_unreadable')]);
        } finally {
            $reader->close();
        }

        if ($headers === null || array_diff(['sku', 'price'], $headers) !== []) {
            throw ValidationException::withMessages(['file' => __('pricing.sheet_missing_columns', ['columns' => implode(', ', self::COLUMNS)])]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('pricing.sheet_empty')]);
        }

        return $rows;
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** Null when blank, false when not a valid EGP amount, otherwise a 2-decimal string. */
    private function money(mixed $value): string|false|null
    {
        if (is_float($value) || is_int($value)) {
            $value = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        }
        $value = $this->text($value);
        if ($value === '') {
            return null;
        }

        return preg_match('/^\d{1,9}(\.\d{1,2})?$/', $value) === 1 ? (string) BigDecimal::of($value)->toScale(2) : false;
    }
}
