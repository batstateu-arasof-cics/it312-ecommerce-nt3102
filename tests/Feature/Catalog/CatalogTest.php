<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_and_customer_cannot_open_catalog_admin_pages(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
    }

    public function test_admin_can_create_edit_upload_deactivate_and_reactivate_product(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@shop.test')->first();
        $category = Category::first();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Ace Test Coffee',
                'slug' => '',
                'description' => 'Test product',
                'price' => 275,
                'stock' => 12,
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('coffee.jpg', 100, 100),
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'ace-test-coffee')->first();
        $this->assertNotNull($product);
        $this->assertSame(12, $product->stock);
        Storage::disk('public')->assertExists($product->image);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Ace Updated Coffee',
                'slug' => 'ace-updated-coffee',
                'description' => 'Updated test product',
                'price' => 300,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(12, $product->fresh()->stock);
        $this->assertSame('ace-updated-coffee', $product->fresh()->slug);

        $this->actingAs($admin)
            ->patch(route('admin.products.toggle', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertFalse((bool) $product->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.products.toggle', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertTrue((bool) $product->fresh()->is_active);
    }

    public function test_product_validation_rejects_invalid_price_and_duplicate_slug(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $category = Category::first();

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Invalid Product',
                'slug' => '',
                'price' => 0,
                'stock' => 5,
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('price');

        $existing = Product::first();
        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Duplicate Slug',
                'slug' => $existing->slug,
                'price' => 100,
                'stock' => 5,
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_can_create_edit_and_delete_categories(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Ace Supplies',
                'slug' => '',
                'parent_id' => null,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'ace-supplies')->first();
        $this->assertNotNull($category);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Ace Goods',
                'slug' => '',
                'parent_id' => null,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('ace-goods', $category->fresh()->slug);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_cannot_be_deleted_when_it_has_products(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $category = Category::first();

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_cannot_be_parented_to_itself(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $category = Category::first();

        $this->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->id,
            ])
            ->assertRedirect(route('admin.categories.edit', $category))
            ->assertSessionHasErrors('parent_id');
    }
}
