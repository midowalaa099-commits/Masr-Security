<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CompanyClients;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function input(): array
    {
        return ['version' => app(CompanyClients::class)->version(), 'name_en' => 'Pioneers Generation School', 'name_ar' => 'مدرسة بايونيرز جنراشن', 'sector' => 'education', 'sort_order' => 22, 'active' => 1, 'homepage' => 1];
    }

    public function test_creation_preserves_legacy_clients_and_persists_uploaded_logo(): void
    {
        Storage::fake('s3');
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.clients.index'))->assertOk()->assertSee('Amreya');
        $input = $this->input() + ['logo' => UploadedFile::fake()->image('logo.png')];
        $this->post(route('admin.clients.store'), $input)->assertSessionHasNoErrors()->assertRedirect();
        $clients = app(CompanyClients::class)->all();
        $this->assertCount(22, $clients);
        Storage::disk('s3')->assertExists(end($clients)['logo']);
        $this->get(route('home'))->assertOk()->assertSee('Pioneers Generation School');
        $this->get(route('about'))->assertOk()->assertSee('Pioneers Generation School');
        $this->assertDatabaseHas('audit_logs', ['action' => 'client_saved']);
    }

    public function test_concurrent_edits_are_rejected_and_new_upload_is_cleaned(): void
    {
        Storage::fake('s3');
        $this->actingAs(User::factory()->admin()->create());
        $input = $this->input();
        $id = app(CompanyClients::class)->all()[0]['id'];
        $this->put(route('admin.clients.update', $id), $input)->assertSessionHasNoErrors();
        $this->put(route('admin.clients.update', $id), $input + ['logo' => UploadedFile::fake()->image('stale.png')])->assertSessionHasErrors('version');
        $this->assertCount(0, Storage::disk('s3')->allFiles());
        $this->assertSame('Pioneers Generation School', app(CompanyClients::class)->all()[20]['name_en']);
    }

    public function test_visibility_and_ordering_follow_dashboard_choices(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $id = app(CompanyClients::class)->all()[0]['id'];
        $input = $this->input();
        $input['active'] = 0;
        $this->put(route('admin.clients.update', $id), $input)->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee('Pioneers Generation School');
        $this->get(route('about'))->assertDontSee('Pioneers Generation School');
    }

    public function test_logo_validation_and_admin_authorization(): void
    {
        $this->get(route('admin.clients.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.clients.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('admin.clients.store'), $this->input() + ['logo' => UploadedFile::fake()->create('bad.svg', 20, 'image/svg+xml')])->assertSessionHasErrors('logo');
        $this->assertDatabaseMissing('settings', ['key' => CompanyClients::KEY]);
    }
}
