<?php

namespace Tests\Feature;

use App\Models\Category;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StoreNavigationTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['en'])]
    #[TestWith(['ar'])]
    public function test_both_navigation_menus_include_every_active_category_depth(string $locale): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        $grandchild = Category::factory()->childOf($child)->create();
        $last = Category::factory()->create(['sort_order' => 1000]);
        $hidden = Category::factory()->inactive()->create();
        $hiddenChild = Category::factory()->childOf($hidden)->create();

        $response = $this->withSession(['locale' => $locale])->get(route('home'));

        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        foreach (['store-category-menu', 'store-mobile-navigation'] as $menuId) {
            $links = [];
            foreach ($xpath->query('//*[@id="'.$menuId.'"]//a') as $link) {
                $links[$link->getAttribute('href')] = trim($link->textContent);
            }
            foreach ([$parent, $child, $grandchild, $last] as $category) {
                $this->assertSame($category->trans('name', $locale), $links[route('shop', ['category' => $category->id])]);
            }
            foreach ([$hidden, $hiddenChild] as $category) {
                $this->assertArrayNotHasKey(route('shop', ['category' => $category->id]), $links);
            }
        }
    }
}
