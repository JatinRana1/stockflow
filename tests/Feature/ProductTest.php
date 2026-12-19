<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_manages_and_archives_product(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/products/create')->assertOk();
        $data = ['name' => 'Nova', 'sku' => 'TEST-1', 'category_id' => Category::factory()->create()->id, 'sale_price' => '12.35', 'reorder_point' => 5];
        $this->post('/products', $data)->assertRedirectToRoute('products.index');
        $record = Product::whereName('Nova')->sole();
        $this->get("/products/$record->id")->assertOk()->assertSee('Nova');
        $this->get("/products/$record->id/edit")->assertOk();
        $data['name'] = 'Changed';
        $this->put("/products/$record->id", $data)->assertRedirectToRoute('products.index');
        $this->assertSame('Changed', $record->fresh()->name);
        $this->get('/products?search=Chang')->assertOk()->assertSee('Changed');
        $this->get('/products?search=Absent')->assertOk()->assertDontSee('Changed');
        $this->delete("/products/$record->id")->assertRedirectToRoute('products.index');
        $this->assertTrue($record->fresh()->trashed());
        $this->get('/products')->assertDontSee('Changed');
        $this->get('/products?status=archived')->assertSee('Changed');
        $this->get("/products/$record->id")->assertOk()->assertSee('Archived');
        $this->put("/products/$record->id", $data)->assertNotFound();
    }

    public function test_reassignment_allows_archival_but_preserves_reserved_skus(): void
    {
        $product = Product::factory()->create(['sku' => '001']);
        $original = $product->category;
        $data = [
            'name' => 'Ruler', 'category_id' => Category::factory()->create()->id,
            'sku' => '001', 'sale_price' => '29.99', 'reorder_point' => 2,
        ];
        $this->actingAs(User::factory()->admin()->create());
        $this->put("/products/$product->id", $data)->assertSessionHasNoErrors();
        $this->delete("/categories/$original->id")->assertSessionHasNoErrors();
        $this->assertTrue($original->fresh()->trashed());
        $this->put("/products/$product->id", ['category_id' => $original->id] + $data)->assertSessionHasErrors('category_id');
        $this->delete("/products/$product->id")->assertSessionHasNoErrors();
        $this->post('/products', $data)->assertSessionHasErrors('sku');
    }

    public function test_staff_can_find_a_product_and_register_a_customer(): void
    {
        Product::factory()->create(['sku' => 'PEN-3', 'name' => 'Blue pen']);
        $this->actingAs(User::factory()->create());
        $this->get('/products?search=PEN-3')->assertSee('Blue pen')->assertDontSee('Suppliers');
        $this->post('/customers', ['name' => 'Test buyer'])->assertRedirectToRoute('customers.index');
        $this->get('/customers')->assertSee('Test buyer');
        $this->get('/suppliers')->assertForbidden();
    }

    public function test_required_fields_and_pagination(): void
    {
        $this->get('/products')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->admin()->create())->post('/products', [])->assertSessionHasErrors(['name', 'category_id', 'sku', 'sale_price', 'reorder_point']);
        Product::factory()->count(26)->create();
        $this->get('/products?page=2')->assertOk()->assertViewHas('records', fn ($records): bool => $records->count() === 1);
    }

    public function test_product_fields_and_stock_are_protected(): void
    {
        $product = Product::factory()->create(['sku' => 'ABC-123']);
        $data = ['name' => 'Desk', 'category_id' => $product->category_id, 'sku' => ' abc-123 ', 'sale_price' => '25.50', 'reorder_point' => 0];
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/products', $data)->assertSessionHasErrors('sku');
        $data['sku'] = ' new-01 ';
        foreach (['0', '-1', '2.555', '10000000000', '1e2'] as $price) {
            $this->post('/products', ['sale_price' => $price] + $data)->assertSessionHasErrors('sale_price');
        }
        $this->post('/products', $data + ['stock' => 1, 'purchase_cost' => 9])->assertSessionHasErrors(['stock', 'purchase_cost']);
        $this->assertDatabaseMissing('products', ['sku' => 'NEW-01']);
        $this->post('/products', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['sku' => 'NEW-01', 'stock' => 0]);
        $this->put("/products/$product->id", $data + ['stock' => 10])->assertSessionHasErrors(['sku', 'stock']);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_archiving_respects_stock_and_category_membership(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        $this->actingAs(User::factory()->admin()->create());
        $this->delete("/products/$product->id")->assertSessionHasErrors('stock');
        $this->delete("/categories/$product->category_id")->assertSessionHasErrors('category');
        $this->assertFalse($product->fresh()->trashed());
        $this->assertFalse($product->category->trashed());
    }

    public function test_staff_can_filter_but_cannot_write_products_or_see_costs(): void
    {
        $product = Product::factory()->create(['sku' => 'ITEM-1', 'name' => 'Pencil']);
        Product::factory()->create(['name' => 'Other', 'stock' => 10, 'sku' => 'ITEM-2']);
        $this->actingAs(User::factory()->create());
        $this->get("/products?category_id=$product->category_id")->assertSee('Pencil')->assertDontSee('Other');
        $this->get('/products?stock_status=low')->assertSee('Pencil')->assertDontSee('Other');
        $this->get('/products?stock_status=available')->assertSee('Other')->assertDontSee('Pencil');
        $this->get('/products?search=ITEM-1')->assertSee('Pencil')->assertDontSee('Other')->assertDontSee('purchase_cost')->assertDontSee('Create product');
        $this->get("/products/$product->id")->assertOk()->assertDontSee('purchase_cost')->assertDontSee('Purchase cost');
        $this->get('/products/create')->assertForbidden();
        $this->post('/products')->assertForbidden();
        $this->put("/products/$product->id")->assertForbidden();
        $this->delete("/products/$product->id")->assertForbidden();
    }
}
