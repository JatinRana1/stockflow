<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use DatabaseTransactions;

    private function token(User $user, array $abilities): string
    {
        return $user->createToken('Example', $abilities)->plainTextToken;
    }

    public function test_bearer_authentication_and_input_validation(): void
    {
        $this->get('/api/v1/products')->assertUnauthorized()->assertJsonPath('message', 'Unauthorized');
        $this->withToken('fictional')->getJson('/api/v1/products')->assertUnauthorized();
        $user = User::factory()->create();
        $this->withToken($this->token($user, ['catalog:read']))->getJson('/api/v1/products?per_page=101')
            ->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/v1/products/99999999')->assertNotFound();
        $this->postJson('/api/v1/products')->assertStatus(405);
        $this->getJson('/api/v1/sales')->assertForbidden();
    }

    public function test_session_alone_and_expired_tokens_cannot_access_api(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/categories')->assertUnauthorized();
        auth()->forgetGuards();
        $expired = $user->createToken('Old integration', ['catalog:read'], now()->subDay());
        $this->withToken($expired->plainTextToken)->getJson('/api/v1/categories')->assertUnauthorized();
    }

    public function test_product_and_category_lists_are_paginated_and_filtered(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['sku' => 'FILTER-ONE', 'sale_price' => '5.10']);
        Product::factory()->count(2)->create();
        $archived = Product::factory()->create();
        $archived->delete();
        $this->withToken($this->token($user, ['catalog:read']));
        $this->getJson('/api/v1/products?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/products?search=FILTER-ONE&stock_status=out&category_id='.$product->category_id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sku', 'FILTER-ONE');
        $this->getJson("/api/v1/products/$product->id")->assertOk()->assertJsonPath('data.sale_price', '5.10')
            ->assertJsonMissingPath('data.purchase_cost');
        $this->getJson("/api/v1/products/$archived->id")->assertNotFound();
        $this->getJson('/api/v1/categories?search='.urlencode($product->category->name))->assertOk()->assertJsonPath('data.0.id', $product->category_id);
    }

    public function test_tokens_are_owner_scoped_and_revocation_takes_effect(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/tokens')->assertOk()->assertDontSee('purchases:read');
        $data = ['name' => 'Desktop', 'password' => 'password', 'abilities' => ['catalog:read']];
        $this->post('/tokens', ['password' => 'incorrect'] + $data)->assertSessionHasErrors('password');
        $this->post('/tokens', ['abilities' => ['purchases:read']] + $data)->assertSessionHasErrors('abilities.0');
        $response = $this->post('/tokens', $data)->assertOk();
        $token = $response->viewData('secret');
        $model = $user->tokens()->sole();
        $this->assertNotSame($token, $model->token);
        $this->get('/tokens')->assertDontSee($token);
        $this->actingAs(User::factory()->admin()->create())->delete('/tokens/'.$model->id)->assertNotFound();
        $this->actingAs($user)->delete('/tokens/'.$model->id)->assertRedirectToRoute('tokens.index');
        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_token_abilities_never_override_staff_purchase_restrictions(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['sale_price' => '20.00']);
        $inventory = app(InventoryService::class);
        $purchase = $inventory->purchase($admin, ['supplier_id' => Supplier::factory()->create()->id,
            'request_key' => (string) Str::uuid(), 'document_date' => '2025-01-01', 'notes' => 'Private delivery',
            'lines' => [['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => '18.19']]]);
        $inventory->sale($admin, ['request_key' => (string) Str::uuid(), 'document_date' => '2025-01-02',
            'lines' => [['product_id' => $product->id, 'quantity' => 1, 'quoted_price' => '20.00']]]);
        $this->withToken($this->token(User::factory()->create(), ['*']));
        $this->getJson('/api/v1/purchases')->assertForbidden()->assertExactJson(['message' => 'Forbidden']);
        $this->getJson('/api/v1/stock-movements?type=purchase&product_id='.$product->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.quantity_delta', 3)
            ->assertDontSee('18.19')->assertDontSee('54.57')->assertDontSee('supplier')->assertDontSee('Private delivery');
        $this->getJson('/api/v1/sales')->assertOk()->assertJsonPath('data.0.total', '20.00')->assertJsonMissingPath('data.0.supplier_id');
        auth()->forgetGuards();
        $this->withToken($this->token($admin, ['purchases:read']))->getJson('/api/v1/purchases?search='.$purchase->reference())
            ->assertOk()->assertJsonPath('data.0.total', '54.57');
    }

    public function test_deactivation_revokes_keys_and_inactive_tokens_are_denied(): void
    {
        $user = User::factory()->create();
        $this->token($user, ['catalog:read']);
        $this->actingAs(User::factory()->admin()->create())->patch("/users/$user->id/status", ['is_active' => false])->assertRedirect();
        $this->assertSame(0, $user->tokens()->count());
        auth()->forgetGuards();
        $this->withToken($this->token($user, ['catalog:read']))->getJson('/api/v1/products')->assertForbidden();
    }

    public function test_password_reset_invalidates_keys(): void
    {
        $user = User::factory()->create();
        $this->token($user, ['catalog:read']);
        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'replacement-password', 'password_confirmation' => 'replacement-password',
        ])->assertRedirectToRoute('login');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_authenticated_rate_limit_is_shared_across_endpoints(): void
    {
        $this->withToken($this->token(User::factory()->create(), ['catalog:read']));
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/categories')->assertOk();
        }
        $this->getJson('/api/v1/products')->assertStatus(429)->assertHeader('Retry-After');
    }
}
