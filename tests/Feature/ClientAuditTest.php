<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClientAuditTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['en', 'Inactive', 'Component', 'Awaiting Payment', 'Success', 'Credit / Debit Card', 'Contacted'])]
    #[TestWith(['ar', 'معطل', 'مكوّن', 'بانتظار الدفع', 'ناجح', 'بطاقة ائتمان / خصم', 'تم التواصل'])]
    public function test_admin_status_type_and_payment_labels_follow_the_selected_language(
        string $locale,
        string $productStatus,
        string $productType,
        string $orderStatus,
        string $paymentStatus,
        string $paymentMethod,
        string $quoteStatus,
    ): void {
        Payment::factory()->create(['method' => 'card']);
        $this->actingAs(User::factory()->admin()->create())->withSession(['locale' => $locale]);

        $this->get(route('admin.products.create'))->assertOk()->assertSee($productStatus)->assertSee($productType);
        $this->get(route('admin.orders.index'))->assertOk()->assertSee($orderStatus);
        $this->get(route('admin.payments.index'))->assertOk()->assertSee($paymentStatus)->assertSee($paymentMethod);
        $this->get(route('admin.quotes.index'))->assertOk()->assertSee($quoteStatus);
    }

    public function test_guest_can_view_the_confirmation_after_five_previous_orders(): void
    {
        $previous = Order::factory()->count(5)->create(['user_id' => null])->pluck('order_number')->all();
        $product = Product::factory()->create(['price' => '100.00', 'sale_price' => null]);
        $this->withSession(['recent_order_numbers' => $previous])
            ->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 1])->assertRedirect();

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Audit customer', 'phone' => '01012345678', 'payment_method' => 'cash_on_delivery',
        ]);

        $order = Order::query()->whereNotIn('order_number', $previous)->firstOrFail();
        $response->assertRedirect(route('checkout.success', $order));
        $this->get($response->headers->get('Location'))->assertOk()->assertSee($order->order_number);
        $this->assertSame([...array_slice($previous, 1), $order->order_number], session('recent_order_numbers'));
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login'), ['email' => 'audit-missing@example.test', 'password' => 'invalid'])
                ->assertUnprocessable();
        }

        $this->postJson(route('login'), ['email' => 'audit-missing@example.test', 'password' => 'invalid'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_checkout_rejects_an_address_that_exceeds_database_capacity(): void
    {
        $product = Product::factory()->create(['price' => '100.00', 'sale_price' => null]);
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->postJson(route('checkout.store'), [
            'customer_name' => 'Audit customer', 'phone' => '01012345678',
            'payment_method' => 'cash_on_delivery', 'address_line' => str_repeat('A', 256),
        ])->assertUnprocessable()->assertJsonValidationErrors('address_line');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_confirmation_uses_the_latest_payment_with_at_most_five_queries(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();
        OrderItem::factory()->for($order)->create();
        Payment::factory()->for($order)->create(['created_at' => '2026-10-20 10:00:00']);
        $latest = Payment::factory()->for($order)->create(['created_at' => '2026-10-21 10:00:00']);
        $this->actingAs($customer)->get('/')->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('checkout.success', $order))->assertOk()
            ->assertViewHas('payment', fn (Payment $payment): bool => $payment->is($latest));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(5, count($queries));
    }

    public function test_routes_resolve_existing_controllers_methods_and_middleware(): void
    {
        $this->app->make(Kernel::class);
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if ($action !== 'Closure') {
                [$controller, $method] = array_pad(explode('@', $action), 2, '__invoke');
                $this->assertTrue(class_exists($controller), $action);
                $this->assertTrue(method_exists($controller, $method), $action);
            }
            foreach (app('router')->gatherRouteMiddleware($route) as $middleware) {
                $this->assertTrue(class_exists(explode(':', $middleware)[0]), $middleware);
            }
            if (str_starts_with((string) $route->getName(), 'admin.')) {
                $this->assertContains('auth', $route->gatherMiddleware());
                $this->assertContains('admin', $route->gatherMiddleware());
            }
        }
        foreach (File::allFiles(app_path('Http/Controllers')) as $file) {
            preg_match_all('/view\([\'"]([a-zA-Z0-9_.-]+)[\'"]/', $file->getContents(), $matches);
            foreach ($matches[1] as $view) {
                $this->assertTrue(view()->exists($view), $view);
            }
        }
    }

    public function test_english_and_arabic_catalogues_contain_the_same_keys_and_literal_references(): void
    {
        foreach (File::files(lang_path('en')) as $file) {
            $english = Arr::dot(require $file->getPathname());
            $arabic = Arr::dot(require lang_path('ar/'.$file->getFilename()));
            $this->assertSame([], array_diff_key($english, $arabic), $file->getFilename());
            $this->assertSame([], array_diff_key($arabic, $english), $file->getFilename());
        }
        $missing = [];
        foreach ([app_path(), resource_path('views')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                preg_match_all('/(?:__|trans|trans_choice)\(\s*[\'"]([a-z_]+\.[a-zA-Z0-9_.-]+)[\'"]/', $file->getContents(), $matches);
                foreach ($matches[1] as $key) {
                    if (str_ends_with($key, '.') || str_ends_with($key, '_')) {
                        continue;
                    }
                    foreach (['en', 'ar'] as $locale) {
                        if (! app('translator')->has($key, $locale)) {
                            $missing[] = "$locale:$key in {$file->getRelativePathname()}";
                        }
                    }
                }
            }
        }
        $this->assertSame([], $missing);
    }

    #[TestWith(['en', 'ltr'])]
    #[TestWith(['ar', 'rtl'])]
    public function test_customer_and_admin_pages_render_in_each_direction(string $locale, string $direction): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['price' => '100.00', 'sale_price' => null]);
        $package = Package::factory()->create();
        PackageItem::factory()->for($package)->for($product)->create();
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();
        OrderItem::factory()->for($order)->create();
        $payment = Payment::factory()->for($order)->create();
        $quote = QuoteRequest::factory()->create();

        $this->withSession(['locale' => $locale]);
        foreach (['/', '/shop', '/shop?q=Camera&sort=price_asc', '/categories/'.$category->id,
            '/products/'.$product->slug, '/packages', '/packages/'.$package->slug,
            '/about', '/contact', '/quote', '/login', '/register', '/forgot-password', '/reset-password/audit-token',
        ] as $path) {
            $this->assertLocalizedPage($path, $locale, $direction);
        }
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 2])->assertRedirect();
        foreach (['/cart', '/checkout'] as $path) {
            $this->assertLocalizedPage($path, $locale, $direction);
        }
        $this->actingAs($customer);
        foreach (['/account', '/account/edit', '/account/password', '/account/orders', '/account/orders/'.$order->id,
            '/confirm-password', '/checkout/success/'.$order->id,
        ] as $path) {
            $this->assertLocalizedPage($path, $locale, $direction);
        }
        $this->actingAs(User::factory()->admin()->create());
        foreach (['/admin', '/admin/products', '/admin/products/create', '/admin/products/'.$product->slug.'/edit',
            '/admin/categories', '/admin/categories/create', '/admin/categories/'.$category->id.'/edit',
            '/admin/packages', '/admin/packages/create', '/admin/packages/'.$package->slug.'/edit',
            '/admin/orders', '/admin/orders/'.$order->id, '/admin/payments', '/admin/payments/'.$payment->id,
            '/admin/settings', '/admin/quotes', '/admin/quotes/'.$quote->id, '/admin/audit-logs',
            '/admin/brands', '/admin/pricing', '/admin/clients', '/admin/clients/create',
        ] as $path) {
            $this->assertLocalizedPage($path, $locale, $direction);
        }
    }

    private function assertLocalizedPage(string $path, string $locale, string $direction): void
    {
        $samples = [];
        $sampleCount = getenv('MASR_BENCHMARK') === '1' ? 5 : 1;
        Cache::flush();
        for ($sample = 0; $sample < $sampleCount; $sample++) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = hrtime(true);
            $response = $this->get($path)->assertOk();
            $samples[] = (hrtime(true) - $start) / 1e6;
            $queries = DB::getQueryLog();
            DB::disableQueryLog();
            $response->assertSee('<html lang="'.$locale.'" dir="'.$direction.'"', false);
            preg_match_all('/<form\b[^>]*method=[\'"]post[\'"][^>]*>(.*?)<\/form>/is', $response->getContent(), $forms);
            foreach ($forms[1] as $form) {
                $this->assertStringContainsString('name="_token"', $form, 'Missing CSRF token on '.$path);
            }
        }
        if (getenv('MASR_BENCHMARK') === '1') {
            sort($samples);
            fwrite(STDERR, json_encode(['page' => $path, 'locale' => $locale,
                'median_ms' => round($samples[2], 2), 'queries' => count($queries),
                'sql_ms' => round(array_sum(array_column($queries, 'time')), 2),
                'html_bytes' => strlen($response->getContent()),
            ]).PHP_EOL);
        }
    }
}
