<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_products_index_displays_working_sidebar_links_to_categories(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $snacks = Category::where('slug', 'snacks')->firstOrFail();

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('catalog.category', $coffee))
            ->assertSee(route('catalog.category', $snacks));
    }

    public function test_category_page_shows_only_active_products_in_that_category(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();

        $inactive = Product::create([
            'category_id' => $coffee->id,
            'name' => 'Hidden Roast',
            'slug' => 'hidden-roast',
            'price' => 199,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->get(route('catalog.category', $coffee))
            ->assertOk()
            ->assertSee('Coffee')
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Tablea Chocolate 200g')
            ->assertDontSee($inactive->name);
    }

    public function test_category_page_includes_active_products_from_direct_child_categories(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $espresso = Category::create([
            'name' => 'Espresso Blends',
            'slug' => 'espresso-blends',
            'parent_id' => $coffee->id,
        ]);

        $childProduct = Product::create([
            'category_id' => $espresso->id,
            'name' => 'House Espresso 250g',
            'slug' => 'house-espresso-250g',
            'price' => 320,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->get(route('catalog.category', $coffee))
            ->assertOk()
            ->assertSee($childProduct->name);
    }

    public function test_product_detail_page_links_to_its_category_page(): void
    {
        $product = Product::active()->with('category')->firstOrFail();

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee(route('catalog.category', $product->category));
    }
}
