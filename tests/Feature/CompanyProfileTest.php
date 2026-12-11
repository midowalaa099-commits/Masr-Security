<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Product;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['en', 'Security expertise.', 'CCTV systems', 'ar'])]
    #[TestWith(['ar', 'خبرة أمنية', 'أنظمة كاميرات المراقبة', 'en'])]
    public function test_about_displays_the_company_content_and_only_the_selected_language_profile(string $locale, string $heading, string $service, string $otherLocale): void
    {
        $response = $this->withSession(['locale' => $locale])->get(route('about'));

        $response->assertOk()->assertSee($heading)->assertSee($service)
            ->assertSee('2017')->assertDontSee('2016')
            ->assertSee('/images/company-profile/'.$locale.'/page-01-thumb.webp', false)
            ->assertDontSee('/images/company-profile/'.$otherLocale.'/page-', false)
            ->assertViewHas('profilePages', function (array $pages) use ($locale): bool {
                $this->assertCount(10, $pages);
                foreach ($pages as $page) {
                    $this->assertFileExists(public_path(parse_url($page['thumbnail'], PHP_URL_PATH)));
                    $this->assertFileExists(public_path(parse_url($page['image'], PHP_URL_PATH)));
                    $this->assertStringContainsString('/'.$locale.'/', $page['image']);
                }

                return true;
            });

        $response->assertViewHas('clientGroups', function (Collection $groups): bool {
            $this->assertCount(3, $groups['healthcare']);
            $this->assertCount(3, $groups['education']);
            foreach ($groups as $clients) {
                foreach ($clients as $client) {
                    $this->assertFileExists(public_path($client['logo']));
                }
            }

            return true;
        });
    }

    public function test_switching_languages_changes_the_profile_on_the_about_page(): void
    {
        $this->get(route('about'))->assertSee('/images/company-profile/en/page-10-thumb.webp', false);

        $this->get(route('locale.switch', ['locale' => 'ar', 'back_to' => '/about']))
            ->assertRedirect('/about')->assertSessionHas('locale', 'ar');

        $this->get(route('about'))->assertSee('/images/company-profile/ar/page-10-thumb.webp', false)
            ->assertDontSee('/images/company-profile/en/page-', false);
    }

    #[TestWith(['en', 'Smouha, Alexandria.', 'Follow Masr Security'])]
    #[TestWith(['ar', 'سموحة، الإسكندرية.', 'تابع مصر سيكيوريتي'])]
    public function test_contact_page_uses_profile_details_when_admin_settings_are_blank(string $locale, string $address, string $socialHeading): void
    {
        app(SettingsService::class)->setMany(['phone' => '', 'email' => '', 'address' => '', 'facebook' => '', 'instagram' => '', 'tiktok' => '']);

        $this->withSession(['locale' => $locale])->get(route('contact'))
            ->assertOk()->assertSee('tel:01022160604', false)
            ->assertSee('mailto:info@masrsecurity.com', false)->assertSee($address)
            ->assertSee($socialHeading)
            ->assertSee('https://www.facebook.com/profile.php?id=61586652051946', false)
            ->assertSee('https://www.instagram.com/masr_security', false)
            ->assertSee('https://www.tiktok.com/@masrsecurity', false);
    }

    public function test_admin_contact_and_social_settings_override_profile_defaults(): void
    {
        app(SettingsService::class)->setMany([
            'phone' => '01099999999', 'email' => 'office@example.com', 'address' => 'Updated office address',
            'facebook' => 'https://www.facebook.com/updated-masr',
            'instagram' => 'https://www.instagram.com/updated-masr',
            'tiktok' => 'https://www.tiktok.com/@updated-masr',
        ]);

        $this->get(route('contact'))->assertSee('tel:01099999999', false)
            ->assertSee('mailto:office@example.com', false)->assertSee('Updated office address')
            ->assertSee('https://www.facebook.com/updated-masr', false)
            ->assertSee('https://www.instagram.com/updated-masr', false)
            ->assertSee('https://www.tiktok.com/@updated-masr', false)
            ->assertDontSee('01022160604')->assertDontSee('info@masrsecurity.com');
    }

    #[TestWith(['en', 'Integrated solutions for every space', 'Clients who trust us'])]
    #[TestWith(['ar', 'حلول متكاملة لكل مساحة', 'عملاء يثقون بنا'])]
    public function test_home_explains_services_clients_and_support_in_each_language(string $locale, string $servicesHeading, string $clientsHeading): void
    {
        $this->withSession(['locale' => $locale])->get(route('home'))
            ->assertOk()->assertSee($servicesHeading)->assertSee($clientsHeading)
            ->assertSee('/images/company-profile/clients/alexandria-university.webp', false)
            ->assertSee(route('about').'#company-profile', false)
            ->assertSee('mailto:info@masrsecurity.com', false);
    }

    public function test_shopping_and_quote_pages_link_to_company_installation_support(): void
    {
        $product = Product::factory()->create();
        $package = Package::factory()->create();
        PackageItem::factory()->for($package)->for($product, 'product')->create();

        foreach ([route('shop'), route('products.show', $product), route('packages.show', $package)] as $url) {
            $this->get($url)->assertOk()->assertSee('A complete solution, with a team behind it')
                ->assertSee(route('about').'#team', false)
                ->assertSee(route('quote.create'), false);
        }

        $this->get(route('quote.create'))->assertOk()->assertSee('Our engineers can help')
            ->assertSee(route('about').'#services', false);
    }
}
