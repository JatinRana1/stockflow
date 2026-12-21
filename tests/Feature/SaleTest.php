<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use DatabaseTransactions;

    private function received(int $quantity = 10): Product
    {
        $product = Product::factory()->create(['sale_price' => '7.50']);
        app(InventoryService::class)->purchase(User::factory()->admin()->create(), [
            'request_key' => (string) Str::uuid(), 'supplier_id' => Supplier::factory()->create()->id,
            'document_date' => today()->toDateString(),
            'lines' => [['product_id' => $product->id, 'quantity' => $quantity, 'unit_cost' => '4.25']],
        ]);

        return $product->refresh();
    }

    private function order(Product $product, int $quantity = 3): array
    {
        return [
            'request_key' => (string) Str::uuid(), 'document_date' => today()->toDateString(),
            'notes' => 'Office order',
            'lines' => [['product_id' => $product->id, 'quantity' => $quantity, 'quoted_price' => $product->sale_price]],
        ];
    }

    public function test_staff_sale_exact_amounts_and_idempotency(): void
    {
        $product = $this->received();
        $data = $this->order($product);
        $actor = User::factory()->create();
        $this->actingAs($actor)->get('/sales/create')->assertOk()->assertSee('Walk-in customer')->assertDontSee('unit_cost')->assertDontSee('4.25');
        $this->post('/sales', $data)->assertSessionHasNoErrors();
        $sale = InventoryTransaction::whereType('sale')->sole();
        $this->assertSame('22.50', $sale->total);
        $this->assertSame($actor->id, $sale->user_id);
        $this->assertNull($sale->customer_id);
        $this->get("/sales/$sale->id")->assertOk()->assertSee('Walk-in')->assertSee('₹22.50')->assertSee('-3')->assertSee('Office order');
        $this->assertDatabaseHas('stock_movements', ['inventory_transaction_id' => $sale->id, 'quantity_delta' => -3, 'unit_price' => '7.50', 'balance_before' => 10, 'balance_after' => 7]);
        $product->update(['sale_price' => '8.50']);
        $this->post('/sales', $data)->assertRedirectToRoute('sales.show', $sale);
        $data['lines'][0]['quantity'] = 4;
        $this->post('/sales', $data)->assertConflict();
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_admin_can_sell_multiple_products_to_a_customer_and_deplete_stock(): void
    {
        $first = $this->received(3);
        $second = $this->received();
        $second->update(['sale_price' => '0.10']);
        $customer = Customer::factory()->create();
        $data = $this->order($first);
        $data['customer_id'] = $customer->id;
        $data['lines'][] = $this->order($second)['lines'][0];
        $this->actingAs(User::factory()->admin()->create())->post('/sales', $data)->assertSessionHasNoErrors();
        $sale = InventoryTransaction::whereType('sale')->sole();
        $this->assertSame('22.80', $sale->total);
        $this->assertSame(0, $first->fresh()->stock);
        $this->assertSame(7, $second->fresh()->stock);
        $this->assertCount(2, $sale->movements);
        $customer->delete();
        $this->get("/sales/$sale->id")->assertOk()->assertSee($customer->name);
        $this->put("/sales/$sale->id")->assertStatus(405);
        $this->delete("/sales/$sale->id")->assertStatus(405);
        $this->assertFalse($sale->delete());
        $sale->total = '1.00';
        $this->assertFalse($sale->save());
    }

    public function test_insufficient_second_line_rolls_back_first_deduction_and_header(): void
    {
        $first = $this->received();
        $second = $this->received(2);
        $data = $this->order($first);
        array_unshift($data['lines'], $this->order($second)['lines'][0]);
        $this->actingAs(User::factory()->create())->from('/sales/create')->post('/sales', $data)
            ->assertSessionHasErrors('lines')->assertSessionHasInput('lines', $data['lines']);
        $this->get('/sales/create')->assertSee('Insufficient stock')->assertSee($data['request_key'])->assertSee('Office order');
        $this->assertSame(10, $first->fresh()->stock);
        $this->assertSame(2, $second->fresh()->stock);
        $this->assertDatabaseCount('inventory_transactions', 2);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_invalid_quantity_duplicate_and_price_manipulation_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $product = $this->received();
        $data = $this->order($product);
        foreach ([0, -1, 1.5, 1000001] as $qty) {
            $invalid = $data;
            $invalid['lines'][0]['quantity'] = $qty;
            $this->post('/sales', $invalid)->assertSessionHasErrors('lines.0.quantity');
        }
        $invalid = $data;
        $invalid['lines'][] = $data['lines'][0];
        $this->post('/sales', $invalid)->assertSessionHasErrors('lines.0.product_id');
        $invalid = $data;
        $invalid['lines'][0]['unit_price'] = '0.01';
        $this->post('/sales', $invalid)->assertSessionHasErrors('lines.0');
        $this->post('/sales', $data + ['total' => '0.01', 'user_id' => 4, 'stock' => 999])->assertSessionHasErrors(['total', 'user_id', 'stock']);
        $data['lines'][0]['quoted_price'] = '0.01';
        $this->post('/sales', $data)->assertSessionHasErrors('lines');
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseMissing('inventory_transactions', ['type' => 'sale']);
    }

    public function test_archived_products_and_missing_or_archived_customers_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $product = $this->received();
        $data = $this->order($product);
        $customer = Customer::factory()->create();
        $customer->delete();
        foreach ([$customer->id, $customer->id + 1] as $id) {
            $this->post('/sales', $data + ['customer_id' => $id])->assertSessionHasErrors('customer_id');
        }
        $archived = Product::factory()->create();
        $archived->delete();
        $this->post('/sales', $this->order($archived))->assertSessionHasErrors('lines');
        $this->assertDatabaseMissing('inventory_transactions', ['type' => 'sale']);
    }

    public function test_guest_and_cross_document_access_are_rejected(): void
    {
        $product = $this->received();
        $purchase = InventoryTransaction::sole();
        $data = $this->order($product);
        foreach (['/sales', '/sales/create', "/sales/$purchase->id", '/stock-movements'] as $path) {
            $this->get($path)->assertRedirectToRoute('login');
        }
        $this->post('/sales', $data)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->get("/sales/$purchase->id")->assertForbidden();
        $this->post('/purchases', $data)->assertForbidden();
        $this->get("/purchases/$purchase->id")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get("/sales/$purchase->id")->assertForbidden();
    }

    public function test_sale_filters_and_pagination(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);
        $product = $this->received(30);
        $customer = Customer::factory()->create();
        $inventory = app(InventoryService::class);
        $first = $inventory->sale($actor, ['document_date' => '2025-01-02', 'customer_id' => $customer->id] + $this->order($product, 1));
        for ($i = 0; $i < 25; $i++) {
            $last = $inventory->sale($actor, $this->order($product, 1));
        }
        foreach (['search='.$first->reference(), 'customer_id='.$customer->id, 'from=2025-01-02&to=2025-01-02', 'page=2'] as $filter) {
            $this->get('/sales?'.$filter)->assertOk()->assertSee($first->reference())->assertDontSee($last->reference());
        }
    }
}
