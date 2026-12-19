<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_manages_and_archives_customer(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/customers/create')->assertOk();
        $data = ['name' => 'Nova', 'email' => 'nova@example.test', 'phone' => '123456'];
        $this->post('/customers', $data)->assertRedirectToRoute('customers.index');
        $record = Customer::whereName('Nova')->sole();
        $this->get("/customers/$record->id")->assertOk()->assertSee('Nova');
        $this->get("/customers/$record->id/edit")->assertOk();
        $data['name'] = 'Changed';
        $this->put("/customers/$record->id", $data)->assertRedirectToRoute('customers.index');
        $this->assertSame('Changed', $record->fresh()->name);
        $this->get('/customers?search=Chang')->assertOk()->assertSee('Changed');
        $this->get('/customers?search=Absent')->assertOk()->assertDontSee('Changed');
        $this->delete("/customers/$record->id")->assertRedirectToRoute('customers.index');
        $this->assertTrue($record->fresh()->trashed());
        $this->get('/customers')->assertDontSee('Changed');
        $this->get('/customers?status=archived')->assertSee('Changed');
        $this->get("/customers/$record->id")->assertOk()->assertSee('Archived');
        $this->put("/customers/$record->id", $data)->assertNotFound();
    }

    public function test_required_fields_and_pagination(): void
    {
        $this->get('/customers')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->admin()->create())->post('/customers', [])->assertSessionHasErrors(['name']);
        Customer::factory()->count(26)->create();
        $this->get('/customers?page=2')->assertOk()->assertViewHas('records', fn ($records): bool => $records->count() === 1);
    }

    public function test_email_validation_and_contact_search(): void
    {
        Customer::factory()->create(['name' => 'Northlake', 'email' => 'north@example.test', 'phone' => '123456789']);
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/customers', ['name' => 'Test', 'email' => 'bad'])->assertSessionHasErrors('email');
        $this->get('/customers?search=north%40example')->assertSee('Northlake');
        $this->get('/customers?search=45678')->assertSee('Northlake');
    }

    public function test_staff_can_create_and_update_customers_but_not_archive(): void
    {
        $this->actingAs(User::factory()->create())->get('/customers/create')->assertOk();
        $this->post('/customers', ['name' => 'Lotus'])->assertRedirectToRoute('customers.index');
        $customer = Customer::whereName('Lotus')->sole();
        $this->get("/customers/$customer->id")->assertSee('Lotus')->assertDontSee('>Archive<', false);
        $this->patch("/customers/$customer->id", ['name' => 'Lotus Ltd', 'archived_at' => now()])->assertRedirectToRoute('customers.index');
        $this->delete("/customers/$customer->id")->assertForbidden();
        $this->assertDatabaseHas('customers', ['name' => 'Lotus Ltd', 'archived_at' => null]);
    }
}
