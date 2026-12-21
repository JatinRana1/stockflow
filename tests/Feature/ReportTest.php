<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_staff_and_guests_cannot_view_or_export(): void
    {
        $this->get('/reports')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create());
        foreach (['sales', 'purchases', 'inventory', 'low-stock', 'movements'] as $report) {
            $this->get('/reports/'.$report)->assertForbidden();
            $this->get('/reports/'.$report.'/csv')->assertForbidden();
        }
    }

    public function test_multi_line_totals_filtered_report_and_export_agree(): void
    {
        $admin = User::factory()->admin()->create();
        $first = Product::factory()->create(['name' => 'Paper', 'sale_price' => '11.25']);
        $second = Product::factory()->create(['name' => 'Ink']);
        $supplier = Supplier::factory()->create();
        $customer = Customer::factory()->create();
        $inventory = app(InventoryService::class);
        $purchase = $inventory->purchase($admin, [
            'request_key' => (string) Str::uuid(), 'supplier_id' => $supplier->id, 'document_date' => '2025-01-01',
            'lines' => [['product_id' => $first->id, 'quantity' => 4, 'unit_cost' => '3.50'], ['product_id' => $second->id, 'quantity' => 2, 'unit_cost' => '1.25']],
        ]);
        $inventory->sale($admin, ['request_key' => (string) Str::uuid(), 'customer_id' => $customer->id, 'document_date' => '2025-01-02',
            'lines' => [['product_id' => $first->id, 'quantity' => 2, 'quoted_price' => '11.25']]]);
        $this->actingAs($admin);
        $this->get('/reports')->assertOk()->assertSee('₹22.50');
        $this->get('/reports/purchases?supplier_id='.$supplier->id)->assertOk()->assertSee('₹16.50')
            ->assertViewHas('daily', fn ($days): bool => $days->first()->amount === '16.50' && $days->first()->documents === 1);
        $this->get('/reports/purchases?product_id='.$first->id)->assertOk()->assertSee('₹14.00')->assertDontSee('16.50');
        $this->get('/reports/sales?customer_id='.$customer->id)->assertOk()->assertSee('₹22.50');
        $this->get('/reports/movements?type=sale')->assertOk()->assertDontSee($purchase->reference());
        $this->get('/reports/movements?from=2025-01-03')->assertSee('No matching records.');
        $csv = $this->get('/reports/purchases/csv?search=Paper')->assertOk()->streamedContent();
        $this->assertStringContainsString('Reference,Date,Supplier,Units,"Amount (INR)"', $csv);
        $this->assertStringContainsString(',4,14.00', $csv);
        $this->assertStringNotContainsString('16.50', $csv);
    }

    public function test_inventory_pagination_and_csv_injection_defense(): void
    {
        $admin = User::factory()->admin()->create();
        Product::factory()->count(25)->create();
        $product = Product::factory()->create(['name' => " \t=SUM(1,2)", 'sku' => 'FILTERED', 'sale_price' => '0.10']);
        $this->actingAs($admin)->get('/reports/inventory?page=2')->assertOk()->assertViewHas('rows', fn ($rows): bool => $rows->count() === 1);
        $this->get('/reports/low-stock?stock_status=out&search=FILTERED')->assertSee('FILTERED');
        $csv = $this->get('/reports/inventory/csv?category_id='.$product->category_id)->assertOk()->streamedContent();
        $this->assertStringContainsString("' \t=SUM(1,2)", $csv);
        $this->assertStringContainsString('0.10,0.00', $csv);
        $this->assertCount(2, explode("\n", trim($csv)));
    }
}
