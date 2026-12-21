<?php

namespace Tests\Feature;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SaleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicDemoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_demo_staff_can_sign_in_and_browse_without_writes(): void
    {
        config(['app.public_demo' => true]);
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['email' => 'staff@example.test']);
        $this->get('/')->assertOk()->assertDontSee('Forgot password');
        foreach ([$admin, User::factory()->create()] as $user) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Read-only demo')->assertDontSee('API tokens');
        $this->get('/sales')->assertOk()->assertDontSee('/sales/create');
        $this->get('/customers')->assertOk()->assertDontSee('/customers/create');
        foreach (['users', 'tokens', 'sales', 'customers', 'forgot-password', 'reset-password'] as $path) {
            $this->post('/'.$path)->assertForbidden();
        }
        $this->get('/tokens')->assertForbidden();
        $this->withToken($staff->createToken('previous')->plainTextToken)->getJson('/api/v1/products')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
    }

    public function test_local_fixtures_keep_original_dates_and_balances_on_replay(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->travelTo(today()->setDate(2030, 1, 1));
        app(DatabaseSeeder::class)->run();
        $this->seed(SaleSeeder::class);
        $this->assertSame(6, InventoryTransaction::whereBetween('document_date', [today()->subDays(5), today()])->count());
        $this->travel(2)->days();
        $this->seed(SaleSeeder::class);
        $this->assertDatabaseCount('inventory_transactions', 6);
        $this->assertEquals(92, Product::sum('stock'));
    }
}
