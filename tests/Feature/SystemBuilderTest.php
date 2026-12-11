<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemBuilderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, Product>
     */
    private function catalog(): array
    {
        $make = fn (string $name, string $model, float $price): Product => Product::factory()->create(['name_en' => $name, 'model_number' => $model, 'price' => $price]);

        return [
            'nvr8poe' => $make('NVR 8ch PoE', 'DS-7608NXI-K1/8P', 3000),
            'nvr16' => $make('NVR 16ch', 'DS-7616NXI-K2', 4000),
            'nvr16poe' => $make('NVR 16ch PoE', 'DS-7616NXI-K2/16P', 5500),
            'switch8' => $make('Switch 8 PoE', 'DS-3E0510P-E/M', 1400),
            'switch16' => $make('Switch 16 PoE', 'DS-3E0518P-E/M', 2500),
            'dvr4' => $make('DVR 4ch', 'DS-7104HGHI-M1', 1200),
            'hdd1' => $make('1TB Surveillance HDD', 'WD-PURPLE-1TB', 1600),
            'hdd4' => $make('4TB Surveillance HDD', 'WD-PURPLE-4TB', 4200),
            'cable' => $make('30m CCTV Cable Kit', 'CABLE-30M', 450),
            'ipcam' => $make('IP Bullet 4MP', 'DS-2CD1043G2-LIU', 1500),
            'analogcam' => $make('Analog Bullet 2MP', 'DS-2CE16D0T-LPFS', 700),
        ];
    }

    public function test_network_system_picks_the_cheapest_recorder_and_switch_combination(): void
    {
        $products = $this->catalog();

        // 10 cameras: the 8-channel NVR is too small; 16ch + 16-port switch (6,500) loses to the 16ch PoE NVR (5,500).
        $response = $this->get(route('system-builder', ['cameras' => 10, 'type' => 'ip', 'camera' => $products['ipcam']->id]))->assertOk();
        $recommendation = $response->viewData('recommendation');

        $lines = collect($recommendation['lines'])->map(fn (array $line): array => [$line['role'], $line['product']->id, $line['quantity']])->all();
        $this->assertSame([
            ['camera', $products['ipcam']->id, 10],
            ['recorder', $products['nvr16poe']->id, 1],
            ['drive', $products['hdd4']->id, 1],
        ], $lines);
        $this->assertSame(['network_cable'], $recommendation['missing']);
        $this->assertSame('24700.00', $recommendation['total']);
        $response->assertSee('NVR 16ch PoE')->assertSee('24,700.00');
    }

    public function test_network_cameras_beyond_the_recorders_poe_ports_get_a_switch(): void
    {
        $products = $this->catalog();
        $products['nvr16poe']->update(['price' => 9000]);

        $lines = collect($this->get(route('system-builder', ['cameras' => 10, 'type' => 'ip']))->viewData('recommendation')['lines']);

        $this->assertSame($products['nvr16']->id, $lines->firstWhere('role', 'recorder')['product']->id);
        $this->assertSame($products['switch16']->id, $lines->firstWhere('role', 'switch')['product']->id);
    }

    public function test_analog_system_uses_a_dvr_and_one_cable_kit_per_camera(): void
    {
        $products = $this->catalog();

        // Choosing an analog camera overrides the network type sent with the form.
        $recommendation = $this->get(route('system-builder', ['cameras' => 4, 'type' => 'ip', 'camera' => $products['analogcam']->id]))->viewData('recommendation');

        $this->assertSame('analog', $recommendation['type']);
        $lines = collect($recommendation['lines'])->mapWithKeys(fn (array $line): array => [$line['role'] => [$line['product']->id, $line['quantity']]])->all();
        $this->assertSame([
            'camera' => [$products['analogcam']->id, 4],
            'recorder' => [$products['dvr4']->id, 1],
            'drive' => [$products['hdd1']->id, 1],
            'cables' => [$products['cable']->id, 4],
        ], $lines);
        $this->assertSame([], $recommendation['missing']);
    }

    public function test_storage_shortfall_is_flagged_instead_of_promising_a_week_of_recording(): void
    {
        $products = $this->catalog();
        Product::factory()->create(['name_en' => 'NVR 32ch one bay', 'model_number' => 'DS-7632NXI-K1', 'price' => 6000]);

        // 24 cameras need about 6 TB; the largest drive is 4 TB and the recorder has a single bay.
        $response = $this->get(route('system-builder', ['cameras' => 24, 'type' => 'ip']))->assertOk();
        $recommendation = $response->viewData('recommendation');

        $drive = collect($recommendation['lines'])->firstWhere('role', 'drive');
        $this->assertSame([$products['hdd4']->id, 1], [$drive['product']->id, $drive['quantity']]);
        $this->assertContains('drive_small', $recommendation['missing']);
        $response->assertSee(__('store.builder_missing_drive_small'))->assertDontSee(__('store.builder_storage_note'));
    }

    public function test_too_many_cameras_asks_for_a_quote_instead_of_a_recorder(): void
    {
        $this->catalog();

        $this->get(route('system-builder', ['cameras' => 40, 'type' => 'ip']))
            ->assertOk()
            ->assertSee(__('store.builder_missing_recorder'))
            ->assertSee(route('quote.create'));
    }

    public function test_adding_the_system_to_the_cart_rebuilds_it_on_the_server(): void
    {
        $products = $this->catalog();

        $this->post(route('system-builder.cart'), ['cameras' => 4, 'type' => 'analog', 'camera' => $products['analogcam']->id, 'products' => [$products['nvr16poe']->id]])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success', __('store.builder_added'));

        $items = app(CartService::class)->items()->mapWithKeys(fn ($item): array => [$item->id => $item->quantity])->all();
        ksort($items);
        $expected = [$products['dvr4']->id => 1, $products['hdd1']->id => 1, $products['cable']->id => 4, $products['analogcam']->id => 4];
        ksort($expected);
        $this->assertSame($expected, $items);
    }

    public function test_builder_page_renders_in_arabic_and_validates_the_camera_count(): void
    {
        $this->withSession(['locale' => 'ar'])->get(route('system-builder'))->assertOk()->assertSee('صمّم نظامك');
        $this->get(route('system-builder', ['cameras' => 0]))->assertSessionHasErrors('cameras');
    }
}
