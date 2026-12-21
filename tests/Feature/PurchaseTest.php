<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Database\Factories\InventoryTransactionFactory;
use Database\Factories\StockMovementFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $actor = User::factory()->admin()->create();
        $this->actingAs($actor);

        return $actor;
    }

    private function receipt(): array
    {
        return InventoryTransactionFactory::new()->raw([
            'lines' => [StockMovementFactory::new()->raw(['quantity' => 3, 'unit_cost' => '0.10'])],
        ]);
    }

    public function test_admin_posts_a_receipt_with_exact_amounts_and_product_history(): void
    {
        $actor = $this->admin();
        $data = $this->receipt();
        $product = Product::findOrFail($data['lines'][0]['product_id']);
        $product->update(['name' => 'Blue pencil']);
        $this->get('/purchases/create')->assertOk()->assertSee('Blue pencil')->assertSee('Add product');
        $this->post('/purchases', $data + ['ignored' => 'xyz'])->assertSessionHasNoErrors();
        $purchase = InventoryTransaction::sole();
        $this->assertSame($actor->id, $purchase->user_id);
        $this->assertSame('0.30', $purchase->total);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_transaction_id' => $purchase->id, 'product_id' => $product->id,
            'quantity_delta' => 3, 'unit_price' => '0.10', 'balance_before' => 0, 'balance_after' => 3,
        ]);
        $product->update(['name' => 'Red pencil']);
        $purchase->supplier->delete();
        $this->get("/purchases/$purchase->id")->assertOk()->assertSee('Blue pencil')->assertSee('₹0.30')->assertSee($purchase->reference());
        $this->get("/products/$product->id")->assertSee('Red pencil')->assertSee('>3<', false);
    }

    public function test_multi_product_posting_and_canonical_replay(): void
    {
        $this->admin();
        $data = $this->receipt();
        $data['lines'][] = StockMovementFactory::new()->raw(['quantity' => 7, 'unit_cost' => '12.35']);
        $this->post('/purchases', $data)->assertSessionHasNoErrors();
        $purchase = InventoryTransaction::sole();
        $this->assertSame('86.75', $purchase->total);
        $data['lines'][0]['unit_cost'] = '0.1';
        $data['lines'] = array_reverse($data['lines']);
        $purchase->supplier->delete();
        $this->post('/purchases', $data)->assertRedirectToRoute('purchases.show', $purchase);
        $this->assertDatabaseCount('inventory_transactions', 1);
        $this->assertDatabaseCount('stock_movements', 2);
        foreach ($data['lines'] as $line) {
            $this->assertDatabaseHas('products', ['id' => $line['product_id'], 'stock' => $line['quantity']]);
        }
        $data['lines'][0]['quantity'] = 8;
        $this->post('/purchases', $data)->assertConflict();
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_new_keys_allow_repeat_receipts_and_free_samples(): void
    {
        $this->admin();
        $data = $this->receipt();
        $data['lines'][0]['unit_cost'] = '0';
        $this->post('/purchases', $data)->assertSessionHasNoErrors();
        $data['request_key'] = (string) Str::uuid();
        $this->post('/purchases', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inventory_transactions', 2);
        $this->assertDatabaseHas('inventory_transactions', ['total' => '0.00']);
        $this->assertDatabaseHas('stock_movements', ['balance_before' => 3, 'balance_after' => 6]);
    }

    public function test_invalid_or_archived_parties_and_products_are_rejected(): void
    {
        $this->admin();
        $data = $this->receipt();
        $this->post('/purchases', ['supplier_id' => 99999999] + $data)->assertSessionHasErrors('supplier_id');
        Supplier::findOrFail($data['supplier_id'])->delete();
        $this->post('/purchases', $data)->assertSessionHasErrors('supplier_id');
        $data['supplier_id'] = Supplier::factory()->create()->id;
        Product::findOrFail($data['lines'][0]['product_id'])->delete();
        $this->post('/purchases', $data)->assertSessionHasErrors('lines');
        $this->assertDatabaseCount('inventory_transactions', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_quantities_costs_and_request_fields_are_validated(): void
    {
        $this->admin();
        $data = $this->receipt();
        foreach (['quantity' => [0, -1, '2.5', 1000001], 'unit_cost' => ['-1', '1.001', '1e3', '10000000000', 'abc']] as $field => $values) {
            foreach ($values as $value) {
                $invalid = $data;
                $invalid['lines'][0][$field] = $value;
                $this->post('/purchases', $invalid)->assertSessionHasErrors("lines.0.$field");
            }
        }
        $this->post('/purchases', ['request_key' => 'bad', 'lines' => []] + $data)->assertSessionHasErrors(['request_key', 'lines']);
        $this->post('/purchases', $data + ['total' => 1, 'user_id' => 1])->assertSessionHasErrors(['total', 'user_id']);
        $data['lines'][] = $data['lines'][0];
        $this->post('/purchases', $data)->assertSessionHasErrors('lines.0.product_id');
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_validation_returns_the_same_key_notes_and_line_values(): void
    {
        $this->admin();
        $data = $this->receipt();
        $data['notes'] = 'Office delivery';
        $data['lines'][0]['quantity'] = 0;
        $this->from('/purchases/create')->post('/purchases', $data)
            ->assertRedirect('/purchases/create')->assertSessionHasInput('lines', $data['lines']);
        $this->get('/purchases/create')->assertOk()->assertSee($data['request_key'])->assertSee('Office delivery');
    }

    public function test_total_overflow_is_rejected_without_writes(): void
    {
        $this->admin();
        $data = $this->receipt();
        $data['lines'][0]['quantity'] = 1000000;
        $data['lines'][0]['unit_cost'] = '9999999999.99';
        $this->post('/purchases', $data)->assertSessionHasErrors('lines.0.unit_cost');
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_large_exact_amounts_and_combined_overflow(): void
    {
        $this->admin();
        $data = $this->receipt();
        $data['lines'][0]['unit_cost'] = '9999999999.99';
        $data['lines'][0]['quantity'] = 9999;
        $this->post('/purchases', $data)->assertSessionHasNoErrors();
        $this->assertSame('99989999999900.01', InventoryTransaction::sole()->total);
        $this->assertSame('99989999999900.01', StockMovement::sole()->lineTotal());

        $data['request_key'] = (string) Str::uuid();
        $data['lines'][] = StockMovementFactory::new()->raw(['quantity' => 2, 'unit_cost' => '9999999999.99']);
        $this->post('/purchases', $data)->assertSessionHasErrors('lines.1.unit_cost');
        $this->assertDatabaseCount('inventory_transactions', 1);
    }

    public function test_receipt_list_paginates_in_stable_order(): void
    {
        $actor = $this->admin();
        $data = $this->receipt();
        $service = app(InventoryService::class);
        $first = $service->purchase($actor, $data);
        for ($i = 0; $i < 25; $i++) {
            $service->purchase($actor, ['request_key' => (string) Str::uuid()] + $data);
        }
        $this->get('/purchases')->assertOk()->assertDontSee($first->reference());
        $this->get('/purchases?page=2')->assertOk()->assertSee($first->reference());
        $this->assertSame(78, Product::findOrFail($data['lines'][0]['product_id'])->stock);
    }

    public function test_stock_overflow_on_second_line_rolls_back_the_first_write(): void
    {
        $this->admin();
        $data = $this->receipt();
        $full = Product::factory()->create(['stock' => 4294967295]);
        $data['lines'][] = ['product_id' => $full->id, 'quantity' => 1, 'unit_cost' => '1.00'];
        $this->post('/purchases', $data)->assertSessionHasErrors('lines');
        $this->assertDatabaseHas('products', ['id' => $data['lines'][0]['product_id'], 'stock' => 0]);
        $this->assertSame(4294967295, $full->fresh()->stock);
        $this->assertDatabaseCount('inventory_transactions', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_guests_and_staff_cannot_access_receipts_or_purchase_costs(): void
    {
        $data = $this->receipt();
        $data['lines'][0]['unit_cost'] = '8257.45';
        $purchase = app(InventoryService::class)->purchase(User::factory()->admin()->create(), $data);
        foreach (['/purchases', '/purchases/create', "/purchases/$purchase->id"] as $path) {
            $this->get($path)->assertRedirectToRoute('login');
        }
        $this->post('/purchases', $data)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create());
        foreach (['/purchases', '/purchases/create', "/purchases/$purchase->id"] as $path) {
            $this->get($path)->assertForbidden()->assertDontSee('8257.45');
        }
        $this->post('/purchases', $data)->assertForbidden();
        $this->get('/products')->assertOk()->assertDontSee('8257.45')->assertDontSee('Purchases');
        $this->get('/products/'.$data['lines'][0]['product_id'])->assertDontSee('8257.45');
        $this->assertDatabaseCount('inventory_transactions', 1);
    }

    public function test_posted_records_cannot_be_edited_or_deleted(): void
    {
        $purchase = app(InventoryService::class)->purchase($this->admin(), $this->receipt());
        $this->put("/purchases/$purchase->id", ['total' => '0'])->assertStatus(405);
        $this->delete("/purchases/$purchase->id")->assertStatus(405);
        $movement = StockMovement::sole();
        foreach ([$purchase, $movement] as $record) {
            $record->forceFill([$record instanceof StockMovement ? 'quantity_delta' : 'total' => 99]);
            $this->assertFalse($record->save());
            $this->assertFalse($record->delete());
        }
        $this->assertSame('0.30', $purchase->fresh()->total);
        $this->assertSame(3, $movement->fresh()->quantity_delta);
    }

    public function test_purchase_filters_limit_the_result_set(): void
    {
        $admin = $this->admin();
        $inventory = app(InventoryService::class);
        $first = $inventory->purchase($admin, ['document_date' => '2025-02-01'] + $this->receipt());
        $second = $inventory->purchase($admin, ['document_date' => '2025-02-02'] + $this->receipt());
        foreach (['search='.$first->reference(), 'supplier_id='.$first->supplier_id, 'from=2025-02-01&to=2025-02-01'] as $filter) {
            $this->get('/purchases?'.$filter)->assertOk()->assertSee($first->reference())->assertDontSee($second->reference());
        }
    }

    public function test_contending_mysql_submission_times_out_safely_and_can_retry(): void
    {
        $actor = $this->admin();
        $data = $this->receipt();
        $inventory = app(InventoryService::class);
        $purchase = $inventory->purchase($actor, $data);
        $default = DB::getDefaultConnection();
        $this->assertSame('mysql', DB::connection()->getDriverName());
        config(['database.connections.contender' => config("database.connections.$default")]);
        DB::setDefaultConnection('contender');
        try {
            DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
            $inventory->purchase($actor, $data);
            $this->fail('Expected a lock timeout while the first transaction remains open.');
        } catch (ValidationException $error) {
            $this->assertStringContainsString('busy', $error->getMessage());
        } finally {
            DB::setDefaultConnection($default);
            DB::purge('contender');
        }
        $this->assertTrue($purchase->is($inventory->purchase($actor, $data)));
        $this->assertDatabaseCount('stock_movements', 1);
    }
}
