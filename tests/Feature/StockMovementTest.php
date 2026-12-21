<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use DatabaseTransactions;

    private function receive(): InventoryTransaction
    {
        $product = Product::factory()->create(['name' => 'Graph pad', 'sku' => 'PAD-101', 'sale_price' => '32.00', 'reorder_point' => 10]);

        return app(InventoryService::class)->purchase(User::factory()->admin()->create(), [
            'request_key' => (string) Str::uuid(), 'document_date' => '2025-01-01',
            'supplier_id' => Supplier::factory()->create(['name' => 'Private supplier'])->id,
            'notes' => 'Confidential note',
            'lines' => [['product_id' => $product->id, 'quantity' => 30, 'unit_cost' => '19.37']],
        ]);
    }

    private function sell(User $actor, Product $product): InventoryTransaction
    {
        return app(InventoryService::class)->sale($actor, [
            'request_key' => (string) Str::uuid(), 'document_date' => '2025-01-02',
            'lines' => [['product_id' => $product->id, 'quantity' => 1, 'quoted_price' => '32.00']],
        ]);
    }

    public function test_history_excludes_costs_and_links_only_authorized_receipts(): void
    {
        $purchase = $this->receive();
        $product = Product::sole();
        $staff = User::factory()->create();
        $sale = $this->sell($staff, $product);
        $this->actingAs($staff);
        $page = $this->get('/stock-movements')->assertOk()->assertSee($purchase->reference())
            ->assertSee(route('sales.show', $sale))->assertDontSee(route('purchases.show', $purchase))
            ->assertSee('+30')->assertSee('-1')->assertDontSee('19.37')->assertDontSee('581.10')->assertDontSee('Private supplier');
        $data = $page->viewData('movements')->toJson();
        foreach (['unit_price', 'supplier_id', 'Confidential note', '19.37', '581.10'] as $private) {
            $this->assertStringNotContainsString($private, $data);
        }
        $this->assertDatabaseHas('stock_movements', ['quantity_delta' => 30, 'balance_before' => 0, 'balance_after' => 30]);
        $this->assertDatabaseHas('stock_movements', ['quantity_delta' => -1, 'balance_before' => 30, 'balance_after' => 29]);
        $this->get("/products/$product->id")->assertOk()->assertSee('Total purchased</dt><dd>30', false)
            ->assertSee('Total sold</dt><dd>1', false)->assertSee('In stock')->assertDontSee('19.37')
            ->assertSee(route('stock-movements.index', ['product_id' => $product->id]))->assertDontSee(route('purchases.show', $purchase));
        $this->actingAs($purchase->user)->get('/stock-movements')->assertSee(route('purchases.show', $purchase));
    }

    public function test_history_filters_search_and_read_only_routes(): void
    {
        $purchase = $this->receive();
        $product = Product::sole();
        $sale = $this->sell($purchase->user, $product);
        $this->actingAs($purchase->user);
        foreach (['search=Graph', 'search=PAD-101', 'product_id='.$product->id] as $filter) {
            $this->get('/stock-movements?'.$filter)->assertOk()->assertSee($purchase->reference())->assertSee($sale->reference());
        }
        foreach (['search=nothing', 'product_id='.($product->id + 1)] as $filter) {
            $this->get('/stock-movements?'.$filter)->assertSee('No stock movements found.');
        }
        foreach (['type=sale', 'search='.$sale->reference(), 'from=2025-01-02&to=2025-01-02'] as $filter) {
            $this->get('/stock-movements?'.$filter)->assertSee($sale->reference())->assertDontSee($purchase->reference());
        }
        $this->post('/stock-movements')->assertStatus(405);
        $id = $purchase->movements->sole()->id;
        $this->get("/stock-movements/$id")->assertNotFound();
        $this->put("/stock-movements/$id")->assertNotFound();
        $this->delete("/stock-movements/$id")->assertNotFound();
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_recent_movements_are_bounded_and_history_is_paginated(): void
    {
        $purchase = $this->receive();
        $product = Product::sole();
        $this->actingAs($purchase->user);
        for ($i = 0; $i < 25; $i++) {
            $this->sell($purchase->user, $product);
        }
        $this->get('/stock-movements?page=2')->assertOk()->assertSee($purchase->reference());
        $this->get("/products/$product->id")->assertSee('Low stock')->assertDontSee($purchase->reference())
            ->assertViewHas('recent', fn ($recent): bool => $recent->count() === 5);
    }
}
