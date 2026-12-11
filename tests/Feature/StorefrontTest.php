<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_locale_does_not_create_a_customer_cart(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('locale.switch', 'ar'))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('carts', ['user_id' => $customer->id]);
    }

    public function test_guest_can_view_home_shop_and_informational_pages(): void
    {
        Category::factory()->count(2)->create();
        Product::factory()->count(3)->featured()->create();

        $this->get('/')->assertOk();
        $this->get(route('shop'))->assertOk();
        $this->get(route('about'))->assertOk();
        $this->get(route('contact'))->assertOk();
        $this->get(route('quote.create'))->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_about_page_content_is_fully_localized(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee(__('store.about_company_intro'))
            ->assertSee(__('store.about_genuine_title'));

        $this->withSession(['locale' => 'ar'])
            ->get(route('about'))
            ->assertOk()
            ->assertSee('مصر سيكيوريتي')
            ->assertSee('منتجات أصلية')
            ->assertDontSee('Genuine products');
    }

    public function test_guest_header_includes_login_and_registration_links_in_both_locales(): void
    {
        $this->get(route('home'))
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee(__('store.login'))
            ->assertSee(__('store.register'))
            ->assertSee('Skip to content')
            ->assertSee('aria-label="Navigation"', false)
            ->assertSee('All rights reserved.')
            ->assertSee('100% original products')
            ->assertSee('24-month warranty')
            ->assertSee('Delivery to every governorate');

        $this->withSession(['locale' => 'ar'])
            ->get(route('home'))
            ->assertSee('تسجيل الدخول')
            ->assertSee('إنشاء حساب')
            ->assertSee('انتقل إلى المحتوى')
            ->assertSee('aria-label="التنقل"', false)
            ->assertSee('جميع الحقوق محفوظة.')
            ->assertSee('١٠٠٪')
            ->assertSee('٢٤ شهرًا')
            ->assertSee('جميع المحافظات');
    }

    public function test_category_shop_and_detail_pages_render(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->get(route('categories.show', $category))->assertOk()->assertSee($product->name_en);
        $this->get(route('shop', ['category' => $category->id]))->assertOk();
        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name_en);
    }

    public function test_category_urls_with_non_numeric_identifiers_return_not_found(): void
    {
        $this->get(route('categories.show', ['category' => 'cables-connectors']))->assertNotFound();
    }

    public function test_zero_private_stock_does_not_hide_a_product_or_expose_stock_status(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 0]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee(__('store.free_shipping'))
            ->assertSee(__('store.add_to_cart'))
            ->assertDontSee(__('store.out_of_stock'));

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee($product->name_en)
            ->assertDontSee(__('store.out_of_stock'));
    }

    public function test_product_specs_translate_imported_labels_and_skip_the_repeated_model_number(): void
    {
        $product = Product::factory()->create(['model_number' => 'DS-2CD1043G2-I']);
        $product->specs()->createMany([
            ['spec_key' => 'Warehouse model', 'spec_value_en' => 'ds-2cd1043g2-i', 'spec_value_ar' => 'ds-2cd1043g2-i', 'sort_order' => 0],
            ['spec_key' => 'Protection rating', 'spec_value_en' => 'IP67', 'spec_value_ar' => 'IP67', 'sort_order' => 1],
            ['spec_key' => 'Unmapped label', 'spec_value_en' => 'Yes', 'spec_value_ar' => 'نعم', 'sort_order' => 2],
        ]);

        $this->withSession(['locale' => 'ar'])
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('درجة الحماية')
            ->assertDontSee('Protection rating')
            ->assertSee('Unmapped label')
            ->assertDontSee('ds-2cd1043g2-i');
    }

    public function test_product_cards_show_headline_spec_chips_but_not_brand_model_or_sku_rows(): void
    {
        $product = Product::factory()->create(['sku' => 'CARD-SKU-1']);
        $product->specs()->createMany([
            ['spec_key' => 'Brand', 'spec_value_en' => 'BrandChipX', 'spec_value_ar' => 'BrandChipX', 'sort_order' => 0],
            ['spec_key' => 'Model', 'spec_value_en' => 'ModelChipX', 'spec_value_ar' => 'ModelChipX', 'sort_order' => 1],
            ['spec_key' => 'SKU', 'spec_value_en' => 'SkuChipX', 'spec_value_ar' => 'SkuChipX', 'sort_order' => 2],
            ['spec_key' => 'Warehouse model', 'spec_value_en' => 'WarehouseModelChipX', 'spec_value_ar' => 'WarehouseModelChipX', 'sort_order' => 2],
            ['spec_key' => 'Resolution', 'spec_value_en' => '4MP', 'spec_value_ar' => '4 ميجابيكسل', 'sort_order' => 3],
            ['spec_key' => 'Power', 'spec_value_en' => 'PoE', 'spec_value_ar' => 'PoE', 'sort_order' => 4],
        ]);

        $this->get(route('shop'))
            ->assertOk()
            ->assertSeeInOrder(['>4MP</li>', '>PoE</li>'], false)
            ->assertDontSee('BrandChipX')
            ->assertDontSee('ModelChipX')
            ->assertDontSee('SkuChipX')
            ->assertDontSee('WarehouseModelChipX');
    }

    public function test_shop_spec_filters_normalise_resolution_and_narrow_results(): void
    {
        $category = Category::factory()->create();
        $specs = [
            'Rated4MP Cam' => [['Rated resolution', '4 MP'], ['Lens', '2.8 mm']],
            'Pixels4MP Cam' => [['Maximum resolution', '2560 × 1440'], ['Lens', '4 mm']],
            'Star2MP Cam' => [['Resolution', '1920*1080'], ['Lens', '2.8 mm']],
        ];
        foreach ($specs as $name => $rows) {
            Product::factory()->create(['name_en' => $name, 'category_id' => $category->id])->specs()->createMany(
                collect($rows)->map(fn (array $row): array => ['spec_key' => $row[0], 'spec_value_en' => $row[1], 'spec_value_ar' => $row[1]])->all(),
            );
        }

        $this->get(route('shop'))->assertOk()->assertDontSee('name="spec[resolution]"', false);
        $this->get(route('shop', ['category' => $category->id]))->assertOk()
            ->assertSee('name="spec[resolution]"', false)->assertSee('<option value="4" >4 MP</option>', false)->assertSee('2 MP')->assertSee('2.8 mm');

        $this->get(route('shop', ['spec' => ['resolution' => '4']]))
            ->assertOk()->assertSee('Rated4MP Cam')->assertSee('Pixels4MP Cam')->assertDontSee('Star2MP Cam');

        $this->get(route('shop', ['spec' => ['resolution' => '4', 'lens' => '2.8 mm']]))
            ->assertOk()->assertSee('Rated4MP Cam')->assertDontSee('Pixels4MP Cam')->assertDontSee('Star2MP Cam');

        $this->get(route('shop', ['spec' => ['colour' => 'red']]))->assertSessionHasErrors('spec');
    }

    public function test_home_category_tile_without_an_image_uses_a_photo_from_its_subcategory_products(): void
    {
        $parent = Category::factory()->create(['image' => null, 'sort_order' => 1]);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'image' => null]);
        $product = Product::factory()->create(['category_id' => $child->id]);
        $product->images()->create(['path' => 'products/tile-fallback.jpg', 'sort_order' => 0]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('tile-fallback', false);
    }

    public function test_product_page_offers_a_whatsapp_chat_that_names_the_product(): void
    {
        app(SettingsService::class)->set('whatsapp', '+20 100 000 0000');
        $product = Product::factory()->create(['name_en' => 'Dome Cam Test', 'model_number' => 'DS-TEST-1']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('https://wa.me/201000000000?text=', false)
            ->assertSee(rawurlencode('Dome Cam Test (DS-TEST-1)'), false)
            ->assertSee('Need help choosing? Ask on WhatsApp');
    }

    public function test_shop_pagination_is_translated_and_the_footer_links_the_address_to_google_maps(): void
    {
        Product::factory()->count(13)->create();

        $this->withSession(['locale' => 'ar'])
            ->get(route('shop'))
            ->assertOk()
            ->assertSee('عرض 1–12 من 13')
            ->assertDontSee('Showing 1 to 12')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Masr+Security%2C+Sidi+Gaber%2C+Alexandria', false);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=Masr+Security%2C+Sidi+Gaber%2C+Alexandria"', false);
    }

    public function test_product_with_several_photos_shows_thumbnails_and_a_zoomable_viewer(): void
    {
        $product = Product::factory()->create();
        foreach (['front.jpg', 'side.jpg', 'back.jpg'] as $order => $path) {
            $product->images()->create(['path' => $path, 'sort_order' => $order]);
        }

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('aria-label="Open photo"', false)
            ->assertSee('aria-label="Show photo 3"', false)
            ->assertSee('<dialog x-ref="viewer"', false)
            ->assertSee('Zoom in')
            ->assertSee('Photo :current of :total');
    }

    public function test_package_listing_and_detail_pages_render(): void
    {
        $componentA = Product::factory()->component()->create(['price' => 500, 'stock_quantity' => 10]);
        $componentB = Product::factory()->component()->create(['price' => 300, 'stock_quantity' => 10]);

        $package = Package::factory()->create();
        $package->items()->saveMany([
            new PackageItem(['product_id' => $componentA->id, 'quantity' => 1]),
            new PackageItem(['product_id' => $componentB->id, 'quantity' => 1]),
        ]);

        $this->get(route('packages.index'))->assertOk();
        $this->get(route('packages.show', $package))->assertOk();
    }

    public function test_customer_can_submit_a_quote_request(): void
    {
        $this->post(route('quote.store'), [
            'name' => 'Mohamed',
            'phone' => '01000000000',
            'email' => 'mohamed@example.com',
            'company' => 'Acme',
            'message' => 'Need a quote for 5 cameras.',
            'requested_products' => ['Bullet Camera', 'NVR'],
        ])->assertRedirect(route('quote.create'));

        $this->assertDatabaseHas('quote_requests', [
            'name' => 'Mohamed',
            'phone' => '01000000000',
            'email' => 'mohamed@example.com',
        ]);
    }

    public function test_quote_submissions_are_limited_to_five_per_minute_per_ip(): void
    {
        $quote = [
            'name' => 'Mohamed',
            'phone' => '01000000000',
            'email' => 'mohamed@example.com',
        ];

        for ($submission = 0; $submission < 5; $submission++) {
            $this->post(route('quote.store'), $quote)
                ->assertRedirect(route('quote.create'));
        }

        $this->post(route('quote.store'), $quote)
            ->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post(route('quote.store'), $quote)
            ->assertRedirect(route('quote.create'));

        $this->assertDatabaseCount('quote_requests', 6);
    }

    public function test_quote_request_validates_phone(): void
    {
        $this->from(route('quote.create'))
            ->post(route('quote.store'), [
                'name' => 'Mohamed',
                'phone' => 'not-a-phone',
            ])
            ->assertSessionHasErrors('phone');

        $this->assertCount(0, QuoteRequest::all());
    }

    public function test_locale_switch_persists_locale(): void
    {
        $this->post(route('locale.switch', 'ar'))
            ->assertRedirect()
            ->assertSessionHas('locale', 'ar');

        $this->get(route('home'))->assertOk();
    }
}
