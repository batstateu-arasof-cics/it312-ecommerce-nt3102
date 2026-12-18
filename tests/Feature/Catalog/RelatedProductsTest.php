<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedProductsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_product_page_shows_active_related_products_from_same_category(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $product = Product::where('slug', 'kapeng-barako-250g')->firstOrFail();

        $inactive = Product::create([
            'category_id' => $coffee->id,
            'name' => 'Inactive Coffee Roast',
            'slug' => 'inactive-coffee-roast',
            'price' => 250,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Related products')
            ->assertSee('Benguet Arabica 250g')
            ->assertSee('Sagada Coffee 500g')
            ->assertDontSee('Tablea Chocolate 200g')
            ->assertDontSee($inactive->name);
    }

    public function test_related_products_excludes_current_product_and_caps_at_four(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $product = Product::where('slug', 'kapeng-barako-250g')->firstOrFail();

        foreach (range(1, 4) as $i) {
            Product::create([
                'category_id' => $coffee->id,
                'name' => "Extra Coffee {$i}",
                'slug' => "extra-coffee-{$i}",
                'price' => 200 + $i,
                'stock' => 10,
                'is_active' => true,
            ]);
        }

        $response = $this->get(route('catalog.show', $product))->assertOk();

        $related = $response->viewData('relatedProducts');
        $this->assertCount(4, $related);
        $this->assertFalse($related->contains('id', $product->id));
        $this->assertTrue($related->every(fn (Product $item) => $item->category_id === $coffee->id));
    }

    public function test_related_products_section_is_hidden_when_no_other_active_products_exist(): void
    {
        $soloCategory = Category::create([
            'name' => 'Gift Sets',
            'slug' => 'gift-sets',
        ]);

        $soloProduct = Product::create([
            'category_id' => $soloCategory->id,
            'name' => 'Solo Gift Box',
            'slug' => 'solo-gift-box',
            'price' => 750,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->get(route('catalog.show', $soloProduct))
            ->assertOk()
            ->assertDontSee('Related products');
    }
}
