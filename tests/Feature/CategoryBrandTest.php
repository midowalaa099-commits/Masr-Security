<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CategoryBrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_brand_appears_immediately_and_filters_only_its_products(): void
    {
        $this->get(route('shop'))->assertDontSee('Sony');
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.brands.store'), ['name' => 'Sony'])->assertRedirect();
        $brand = ProductBrand::query()->where('name', 'Sony')->firstOrFail();
        $key = 'brand-'.$brand->id;
        $this->get(route('shop'))->assertSee('Sony')->assertSee('section='.$key);
        $this->get(route('shop', ['section' => $key]))->assertViewHas('section', $key)->assertSee(__('store.no_products'));
        $product = Product::factory()->create(['brand' => ' SONY ']);
        Product::factory()->create(['brand' => 'Hikvision']);

        $response = $this->get(route('shop', ['section' => $key]));

        $this->assertSame([$product->id], $response->viewData('products')->modelKeys());
    }

    public function test_deleting_an_unused_brand_removes_its_tab_immediately(): void
    {
        $brand = ProductBrand::create(['name' => 'Sony']);
        $this->get(route('shop'))->assertSee('Sony');

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.brands.destroy', $brand))->assertRedirect();

        $this->get(route('shop'))->assertDontSee('Sony');
        $this->get(route('shop', ['section' => 'brand-'.$brand->id]))->assertViewHas('section', 'all');
    }

    public function test_custom_brand_names_are_escaped_and_cannot_replace_all_products(): void
    {
        $all = ProductBrand::create(['name' => 'All']);
        $unsafe = ProductBrand::create(['name' => '<script>alert(1)</script>']);

        $response = $this->get(route('shop'));

        $response->assertSee('All Products')->assertSee('section=brand-'.$all->id)
            ->assertSee($unsafe->name)->assertDontSee($unsafe->name, false);
    }

    public function test_category_create_and_edit_forms_offer_multiple_brand_checkboxes(): void
    {
        $brand = ProductBrand::create(['name' => 'Sony']);
        $category = Category::factory()->create();
        $category->brands()->attach($brand);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.categories.create'))->assertSee('name="brand_ids[]"', false)->assertSee('Sony');
        $this->get(route('admin.categories.edit', $category))->assertSee('Sony')
            ->assertViewHas('category', fn (Category $value): bool => $value->brands->modelKeys() === [$brand->id]);
        $this->withSession(['locale' => 'ar'])->get(route('admin.categories.create'))->assertSee(__('admin.category_brands_hint', [], 'ar'));
    }

    public function test_admin_can_create_a_category_for_multiple_brands_and_audit_the_assignments(): void
    {
        $brands = ProductBrand::query()->orderBy('id')->limit(2)->pluck('id')->all();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.categories.store'), $this->payload(['brand_ids' => $brands]))->assertRedirect();

        $category = Category::query()->where('slug', 'shared-cameras')->firstOrFail();
        $this->assertSame($brands, $category->brands()->orderBy('product_brands.id')->pluck('product_brands.id')->all());
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $category->id, 'action' => 'category_updated']);
    }

    public function test_admin_can_replace_and_clear_category_brand_assignments(): void
    {
        $category = Category::factory()->create();
        $first = ProductBrand::query()->orderBy('id')->firstOrFail();
        $second = ProductBrand::query()->whereKeyNot($first->id)->firstOrFail();
        $category->brands()->attach($first);
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.categories.update', $category), $this->payload(['brand_ids' => [$second->id]]))->assertRedirect();
        $this->assertSame([$second->id], $category->brands()->pluck('product_brands.id')->all());
        $this->put(route('admin.categories.update', $category), $this->payload(['brand_ids' => '']))->assertRedirect();
        $this->assertSame([], $category->brands()->pluck('product_brands.id')->all());
    }

    public function test_existing_updates_without_a_brand_field_preserve_assignments(): void
    {
        $category = Category::factory()->create();
        $brand = ProductBrand::query()->firstOrFail();
        $category->brands()->attach($brand);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), $this->payload())->assertRedirect();

        $this->assertSame([$brand->id], $category->brands()->pluck('product_brands.id')->all());
    }

    #[TestWith([[999999], 'brand_ids'])]
    #[TestWith([[1, 1], 'brand_ids.0'])]
    #[TestWith(['invalid', 'brand_ids'])]
    public function test_invalid_assignments_do_not_create_a_category(mixed $ids, string $error): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.categories.store'), $this->payload(['brand_ids' => $ids]))->assertSessionHasErrors($error);

        $this->assertDatabaseMissing('categories', ['slug' => 'shared-cameras']);
        $this->get(route('admin.categories.create'))->assertSee(__('admin.category_brands_hint'));
    }

    public function test_customers_cannot_change_category_brand_assignments(): void
    {
        $category = Category::factory()->create();
        $brand = ProductBrand::query()->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->put(route('admin.categories.update', $category), $this->payload(['brand_ids' => [$brand->id]]))->assertForbidden();

        $this->assertSame([], $category->brands()->pluck('product_brands.id')->all());
    }

    public function test_shared_empty_categories_and_active_descendants_appear_in_each_assigned_brand(): void
    {
        $brands = ProductBrand::query()->orderBy('id')->limit(2)->get();
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        Category::factory()->inactive()->childOf($parent)->create();
        $other = Category::factory()->create();
        $parent->brands()->sync($brands->modelKeys());

        foreach (['hikvision', 'hilook'] as $section) {
            $response = $this->get(route('shop', ['section' => $section]));
            $this->assertSame([$parent->id], $response->viewData('categories')->modelKeys());
            $this->assertSame([$child->id], $response->viewData('categoryGroups')->get($parent->id)->modelKeys());
            $response->assertDontSee('value="'.$other->id.'"', false);
        }
    }

    public function test_changed_assignments_are_visible_on_the_next_shop_request(): void
    {
        $category = Category::factory()->create();
        $hikvision = ProductBrand::query()->where('name', 'Hikvision')->firstOrFail();
        $hilook = ProductBrand::query()->where('name', 'HiLook')->firstOrFail();
        $category->brands()->attach($hikvision);
        $this->get(route('shop', ['section' => 'hikvision']))->assertViewHas('categories', fn ($categories): bool => $categories->modelKeys() === [$category->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.categories.update', $category), $this->payload(['brand_ids' => [$hilook->id]]))->assertRedirect();

        $this->get(route('shop', ['section' => 'hikvision']))->assertViewHas('categories', fn ($categories): bool => $categories->isEmpty());
        $this->get(route('shop', ['section' => 'hilook']))->assertViewHas('categories', fn ($categories): bool => $categories->modelKeys() === [$category->id]);
    }

    public function test_a_brand_assigned_to_a_category_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $brand = ProductBrand::query()->firstOrFail();
        $category->brands()->attach($brand);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.brands.destroy', $brand))->assertSessionHas('error');

        $this->assertModelExists($brand);
        $this->assertDatabaseHas('category_product_brand', ['category_id' => $category->id, 'product_brand_id' => $brand->id]);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_replace(['name_en' => 'Shared cameras', 'name_ar' => 'كاميرات مشتركة', 'slug' => 'shared-cameras', 'is_active' => 1, 'sort_order' => 1], $overrides);
    }
}
