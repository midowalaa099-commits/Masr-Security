<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ProductSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['sku', 'name_en', 'name_ar', 'price', 'sale_price', 'category_slug', 'brand'];

    public function test_sheet_updates_prices_creates_draft_products_and_undo_restores_prices(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $existing = Product::factory()->create(['sku' => 'CAM-1', 'price' => 1000, 'sale_price' => 900]);
        $category = Category::factory()->create(['slug' => 'cameras']);
        ProductBrand::query()->firstOrCreate(['name' => 'Hikvision']);

        $response = $this->upload([
            self::HEADERS,
            ['cam-1', '', '', 1200.5, null, '', ''],
            ['NEW-1', 'Dome camera', 'كاميرا قبة', '1500', 1400, 'cameras', 'hikvision'],
        ]);
        $batch = DB::table('bulk_price_changes')->latest('id')->first();
        $response->assertRedirect(route('admin.pricing.show', $batch->id));

        $this->assertSame('1000.00', $existing->fresh()->price);
        $this->assertDatabaseMissing('products', ['sku' => 'NEW-1']);
        $this->get(route('admin.pricing.show', $batch->id))->assertOk()->assertSee('1200.50')->assertSee('Dome camera');

        $this->post(route('admin.pricing.apply', $batch->id), ['confirmed' => 1, 'token' => $batch->token])->assertRedirect();
        $this->assertSame('1200.50', $existing->fresh()->price);
        $this->assertSame('900.00', $existing->fresh()->sale_price);
        $created = Product::query()->where('sku', 'NEW-1')->firstOrFail();
        $this->assertSame(ProductStatus::Draft, $created->status);
        $this->assertSame(['1500.00', '1400.00', $category->id, 'Hikvision'], [$created->price, $created->sale_price, $created->category_id, $created->brand]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'spreadsheet_product_created', 'entity_id' => $created->id]);

        $this->post(route('admin.pricing.undo', $batch->id), ['confirmed' => 1, 'token' => $batch->token])->assertRedirect();
        $this->assertSame('1000.00', $existing->fresh()->price);
        $this->assertNotNull($created->fresh());
    }

    public function test_invalid_rows_are_listed_and_not_applied(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Product::factory()->create(['sku' => 'CAM-1', 'price' => 1000, 'sale_price' => null]);

        $this->upload([
            self::HEADERS,
            ['CAM-1', '', '', '1,000', null, '', ''],
            ['', 'No sku', 'بدون', 10, null, '', ''],
            ['NEW-1', 'Only English', '', 10, null, '', ''],
            ['NEW-2', 'Bad category', 'قسم', 10, null, 'missing', ''],
            ['NEW-3', 'Sale too high', 'خصم', 10, 20, '', ''],
            ['NEW-4', 'Twice', 'مرتين', 10, null, '', ''],
            ['new-4', 'Twice again', 'مرتين', 10, null, '', ''],
        ]);
        $options = json_decode(DB::table('bulk_price_changes')->latest('id')->value('options'), true);

        $this->assertSame([2, 3, 4, 5, 6, 8], array_column($options['errors'], 'row'));
        $this->assertSame([], $options['prices']);
        $this->assertSame(['NEW-4'], array_column($options['new_products'], 'sku'));
    }

    public function test_sku_created_after_preview_blocks_apply(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->upload([self::HEADERS, ['NEW-1', 'Dome', 'قبة', 100, null, '', '']]);
        $batch = DB::table('bulk_price_changes')->latest('id')->first();
        Product::factory()->create(['sku' => 'NEW-1']);

        $this->post(route('admin.pricing.apply', $batch->id), ['confirmed' => 1, 'token' => $batch->token])
            ->assertSessionHasErrors('pricing');
        $this->assertSame('preview', DB::table('bulk_price_changes')->where('id', $batch->id)->value('status'));
    }

    public function test_bad_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->upload([['name', 'cost'], ['x', 1]])->assertSessionHasErrors('file');
        $this->post(route('admin.pricing.spreadsheet.import'), ['file' => UploadedFile::fake()->createWithContent('prices.xlsx', 'not a zip')])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, DB::table('bulk_price_changes')->count());
    }

    public function test_export_round_trips_current_prices_and_is_admin_only(): void
    {
        Product::factory()->create(['sku' => 'CAM-1', 'name_en' => '=HYPERLINK("x")', 'price' => 1000, 'sale_price' => 900]);
        $this->actingAs(User::factory()->create())->get(route('admin.pricing.spreadsheet.export'))->assertForbidden();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.pricing.spreadsheet.export'))->assertOk();
        $reader = new Reader;
        $reader->open($response->baseResponse->getFile()->getPathname());
        $rows = [];
        foreach ($reader->getSheetIterator()->current()->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
        $reader->close();

        $this->assertSame(self::HEADERS, $rows[0]);
        $this->assertSame(['CAM-1', '=HYPERLINK("x")'], array_slice($rows[1], 0, 2));
        $this->assertEquals([1000, 900], array_slice($rows[1], 3, 2));
    }

    /** @param list<list<mixed>> $rows */
    private function upload(array $rows): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'sheet').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $this->post(route('admin.pricing.spreadsheet.import'), ['file' => new UploadedFile($path, 'prices.xlsx', null, null, true)]);
    }
}
