<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response
            ->assertStatus(200)
            ->assertDontSee(asset('images/branding/masr-security-hero.jpg'), false)
            ->assertSee(route('locale.switch', ['locale' => 'ar', 'back_to' => '/login']), false)
            ->assertSee(__('auth_pages.welcome_back'))
            ->assertSee(__('auth_pages.no_account'))
            ->assertSee(__('auth_pages.create_account_now'))
            ->assertSee('href="'.route('register').'"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'x-on:click="showPassword = !showPassword"'));
    }

    public function test_arabic_login_screen_links_to_registration(): void
    {
        $response = $this->withSession(['locale' => 'ar'])->get('/login');

        $response
            ->assertOk()
            ->assertSee(__('auth_pages.no_account', locale: 'ar'))
            ->assertSee(__('auth_pages.create_account_now', locale: 'ar'))
            ->assertSee('href="'.route('register').'"', false);
    }

    public function test_login_password_toggle_renders_a_complete_accessible_label_expression(): void
    {
        $response = $this->get('/login')->assertOk();

        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);
        $button = $xpath->query('//button[@*[name()="x-bind:aria-label"]]')->item(0);

        $this->assertSame("showPassword ? 'Hide password' : 'Show password'", $button?->getAttribute('x-bind:aria-label'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_equivalent_email_and_phone_formats_share_a_login_throttle_key(): void
    {
        $keyFor = fn (string $identifier): string => LoginRequest::create('/login', 'POST', ['email' => $identifier])->throttleKey();

        $this->assertSame($keyFor(' Customer@Example.com '), $keyFor('customer@example.com'));
        $this->assertSame($keyFor('+20 101 234 5678'), $keyFor('٠١٠١٢٣٤٥٦٧٨'));
        $this->assertSame($keyFor('01012345678'), $keyFor('201012345678'));
    }
}
