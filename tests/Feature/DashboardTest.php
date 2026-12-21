<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_query_count_is_bounded_as_transactions_grow(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create();
        $this->actingAs($admin);
        $counts = [];
        foreach ([1, 10] as $size) {
            for ($i = 0; $i < $size; $i++) {
                $product = Product::factory()->create();
                app(InventoryService::class)->purchase($admin, [
                    'request_key' => (string) Str::uuid(), 'supplier_id' => $supplier->id,
                    'document_date' => today()->toDateString(),
                    'lines' => [['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => '3.25']],
                ]);
            }
            DB::flushQueryLog();
            DB::enableQueryLog();
            $page = $this->get('/dashboard')->assertOk();
            $counts[] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }
        $this->assertLessThanOrEqual($counts[0], $counts[1]);
        $this->assertSame(11, array_sum($page->viewData('charts')[2][2]['Units']));
        $this->assertSame('₹35.75', collect($page->viewData('cards'))->pluck(1, 0)["Today's purchases"]);
    }

    public function test_empty_dashboard_and_invalid_range(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk()->assertSee('No data yet')->assertSee('₹0.00');
        $this->get('/dashboard?days=365')->assertSessionHasErrors('days');
    }

    public function test_document_days_stock_value_trends_and_staff_redaction(): void
    {
        config(['app.timezone' => 'Asia/Kolkata']);
        $this->travelTo(Carbon::parse('2026-12-20 19:00:00', 'UTC'));
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['sale_price' => '5.55', 'reorder_point' => 4]);
        Product::factory()->create();
        Product::factory()->create()->delete();
        $inventory = app(InventoryService::class);
        $inventory->purchase($admin, [
            'request_key' => (string) Str::uuid(), 'supplier_id' => Supplier::factory()->create()->id,
            'document_date' => '2026-12-20', 'lines' => [['product_id' => $product->id, 'quantity' => 6, 'unit_cost' => '3.25']],
        ]);
        foreach (['2026-12-14', '2026-12-20'] as $date) {
            $inventory->sale($admin, ['request_key' => (string) Str::uuid(), 'document_date' => $date,
                'lines' => [['product_id' => $product->id, 'quantity' => 1, 'quoted_price' => '5.55']]]);
        }
        $page = $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('₹22.20')->assertSee('₹19.50');
        $cards = collect($page->viewData('cards'))->pluck(1, 0);
        $this->assertEquals(2, $cards['Active products']);
        $this->assertEquals(2, $cards['Low-stock products']);
        $this->assertEquals(1, $cards['Out of stock']);
        $this->assertSame('₹0.00', $cards["Today's sales"]);
        $this->assertSame('₹0.00', $cards["Today's purchases"]);
        foreach ([7, 30, 90] as $days) {
            $charts = $this->get('/dashboard?days='.$days)->assertOk()->viewData('charts');
            $series = $charts[0][2]['Sales'];
            $this->assertCount($days, $series);
            $this->assertSame('5.55', $series['2026-12-20']);
            $this->assertSame('0.00', $series['2026-12-21']);
            $this->assertEquals($days === 7 ? 1 : 2, array_sum($charts[3][2]['Units']));
        }
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertDontSee('Estimated retail value')->assertDontSee('Active suppliers')->assertDontSee('Purchases vs sales')
            ->assertDontSee('19.50')->assertDontSee('3.25')->assertSee('Sales trend');
    }
}
