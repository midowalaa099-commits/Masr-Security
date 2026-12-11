<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSpecSeeder extends Seeder
{
    /**
     * Headline specs for the demo products, keyed by SKU; the first three show as chips on product cards.
     *
     * @var array<string, list<array{0: string, 1: string, 2: string}>>
     */
    private const SPECS = [
        'HIK-BUL-4MP' => [['Resolution', '4MP', '4 ميجابيكسل'], ['Night vision', 'ColorVu', 'رؤية ليلية ملونة'], ['Power', 'PoE', 'PoE']],
        'HIK-BUL-8MP' => [['Resolution', '8MP 4K', '8 ميجابيكسل 4K'], ['Night vision', 'ColorVu', 'رؤية ليلية ملونة'], ['Audio', 'Built-in mic', 'ميكروفون مدمج']],
        'HIK-DOM-4MP' => [['Resolution', '4MP', '4 ميجابيكسل'], ['Night vision', 'ColorVu', 'رؤية ليلية ملونة'], ['Power', 'PoE', 'PoE']],
        'HIK-PTZ-2MP' => [['Resolution', '2MP', '2 ميجابيكسل'], ['Zoom', '25× optical', 'زوم بصري 25×'], ['Power', 'PoE', 'PoE']],
        'HIK-WDC-2MP' => [['Resolution', '2MP', '2 ميجابيكسل'], ['Connectivity', 'Wi-Fi', 'واي فاي'], ['Audio', 'Two-way audio', 'صوت ثنائي الاتجاه']],
        'HIK-NVR-8CH' => [['Channels', '8 channels', '8 قنوات'], ['PoE ports', '8 PoE ports', '8 منافذ PoE'], ['Hard drives', '1 SATA bay', 'منفذ هارد واحد']],
        'HIK-NVR-16CH' => [['Channels', '16 channels', '16 قناة'], ['Output', '4K output', 'خرج 4K'], ['Hard drives', '2 SATA bays', 'منفذين هارد']],
        'HIK-DVR-8CH' => [['Channels', '8 channels', '8 قنوات'], ['Camera type', 'TurboHD / analog', 'TurboHD / أنالوج'], ['Hard drives', '1 SATA bay', 'منفذ هارد واحد']],
        'HIK-ACC-FINGER' => [['Verification', 'Face + fingerprint', 'وجه + بصمة'], ['Cards', 'Card reader', 'قارئ كروت'], ['Use', 'Time attendance', 'حضور وانصراف']],
        'HIK-IDIS-65' => [['Screen size', '65"', '65 بوصة'], ['Resolution', '4K UHD', '4K UHD'], ['Input', 'Multi-touch', 'لمس متعدد']],
        'HIK-SW-8P' => [['PoE ports', '8 PoE ports', '8 منافذ PoE'], ['Uplink', 'Gigabit uplink', 'منفذ جيجابت'], ['Management', 'Unmanaged', 'بدون إدارة']],
        'HIK-HDD-1TB' => [['Capacity', '1TB', '1 تيرا'], ['Grade', 'Surveillance', 'مخصص للمراقبة'], ['Interface', 'SATA', 'SATA']],
        'HIK-HDD-2TB' => [['Capacity', '2TB', '2 تيرا'], ['Grade', 'Surveillance', 'مخصص للمراقبة'], ['Interface', 'SATA', 'SATA']],
        'HIK-CAB-30M' => [['Length', '30 m', '30 متر'], ['Type', 'Video + power', 'فيديو + كهرباء'], ['Connector', 'BNC', 'BNC']],
    ];

    /**
     * Attach specs to demo products that have none yet, so reruns never duplicate rows.
     */
    public function run(): void
    {
        $products = Product::query()->whereIn('sku', array_keys(self::SPECS))->doesntHave('specs')->get();

        foreach ($products as $product) {
            foreach (self::SPECS[$product->sku] as $order => [$key, $valueEn, $valueAr]) {
                $product->specs()->create([
                    'spec_key' => $key,
                    'spec_value_en' => $valueEn,
                    'spec_value_ar' => $valueAr,
                    'sort_order' => $order,
                ]);
            }
        }

        $this->command?->info('Added specs to '.$products->count().' demo products.');
    }
}
