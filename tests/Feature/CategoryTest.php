<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_manages_and_archives_category(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/categories/create')->assertOk();
        $data = ['name' => 'Nova'];
        $this->post('/categories', $data)->assertRedirectToRoute('categories.index');
        $record = Category::whereName('Nova')->sole();
        $this->get("/categories/$record->id")->assertOk()->assertSee('Nova');
        $this->get("/categories/$record->id/edit")->assertOk();
        $data['name'] = 'Changed';
        $this->put("/categories/$record->id", $data)->assertRedirectToRoute('categories.index');
        $this->assertSame('Changed', $record->fresh()->name);
        $this->get('/categories?search=Chang')->assertOk()->assertSee('Changed');
        $this->get('/categories?search=Absent')->assertOk()->assertDontSee('Changed');
        $this->delete("/categories/$record->id")->assertRedirectToRoute('categories.index');
        $this->assertTrue($record->fresh()->trashed());
        $this->get('/categories')->assertDontSee('Changed');
        $this->get('/categories?status=archived')->assertSee('Changed');
        $this->get("/categories/$record->id")->assertOk()->assertSee('Archived');
        $this->put("/categories/$record->id", $data)->assertNotFound();
    }

    public function test_required_fields_and_pagination(): void
    {
        $this->get('/categories')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->admin()->create())->post('/categories', [])->assertSessionHasErrors(['name']);
        Category::factory()->count(26)->create();
        $this->get('/categories?page=2')->assertOk()->assertViewHas('records', fn ($records): bool => $records->count() === 1);
    }

    public function test_names_are_reserved_and_staff_have_read_access_only(): void
    {
        $category = Category::factory()->create(['name' => 'Paper']);
        $this->actingAs(User::factory()->admin()->create())->post('/categories', ['name' => 'paper'])->assertSessionHasErrors('name');
        $this->actingAs(User::factory()->create())->get('/categories')->assertOk()->assertSee('Paper');
        $this->post('/categories')->assertForbidden();
        $this->put("/categories/$category->id")->assertForbidden();
        $this->delete("/categories/$category->id")->assertForbidden();
    }
}
