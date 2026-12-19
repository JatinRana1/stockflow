<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_manages_and_archives_supplier(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/suppliers/create')->assertOk();
        $data = ['name' => 'Nova', 'email' => 'nova@example.test', 'phone' => '123456'];
        $this->post('/suppliers', $data)->assertRedirectToRoute('suppliers.index');
        $record = Supplier::whereName('Nova')->sole();
        $this->get("/suppliers/$record->id")->assertOk()->assertSee('Nova');
        $this->get("/suppliers/$record->id/edit")->assertOk();
        $data['name'] = 'Changed';
        $this->put("/suppliers/$record->id", $data)->assertRedirectToRoute('suppliers.index');
        $this->assertSame('Changed', $record->fresh()->name);
        $this->get('/suppliers?search=Chang')->assertOk()->assertSee('Changed');
        $this->get('/suppliers?search=Absent')->assertOk()->assertDontSee('Changed');
        $this->delete("/suppliers/$record->id")->assertRedirectToRoute('suppliers.index');
        $this->assertTrue($record->fresh()->trashed());
        $this->get('/suppliers')->assertDontSee('Changed');
        $this->get('/suppliers?status=archived')->assertSee('Changed');
        $this->get("/suppliers/$record->id")->assertOk()->assertSee('Archived');
        $this->put("/suppliers/$record->id", $data)->assertNotFound();
    }

    public function test_required_fields_and_pagination(): void
    {
        $this->get('/suppliers')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->admin()->create())->post('/suppliers', [])->assertSessionHasErrors(['name']);
        Supplier::factory()->count(26)->create();
        $this->get('/suppliers?page=2')->assertOk()->assertViewHas('records', fn ($records): bool => $records->count() === 1);
    }

    public function test_email_validation_and_contact_search(): void
    {
        Supplier::factory()->create(['name' => 'Northlake', 'email' => 'north@example.test', 'phone' => '123456789']);
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/suppliers', ['name' => 'Test', 'email' => 'bad'])->assertSessionHasErrors('email');
        $this->get('/suppliers?search=north%40example')->assertSee('Northlake');
        $this->get('/suppliers?search=45678')->assertSee('Northlake');
    }

    public function test_staff_cannot_access_any_supplier_route(): void
    {
        $record = Supplier::factory()->create();
        $this->actingAs(User::factory()->create());
        foreach (['/suppliers', '/suppliers/create', "/suppliers/$record->id", "/suppliers/$record->id/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/suppliers')->assertForbidden();
        $this->patch("/suppliers/$record->id")->assertForbidden();
        $this->delete("/suppliers/$record->id")->assertForbidden();
    }
}
