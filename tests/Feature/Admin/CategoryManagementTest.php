<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_can_create_edit_and_delete_a_category(): void
    {
        Livewire::test('pages::admin.categories.form')
            ->set('name', 'Media Lab')
            ->set('icon', 'film')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'media-lab')->sole();

        Livewire::test('pages::admin.categories.form', ['category' => $category])
            ->set('name', 'Media')
            ->set('slug', 'media')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Media', $category->refresh()->name);

        $service = Service::factory()->create(['category_id' => $category->id]);

        Livewire::test('pages::admin.categories.index')->call('delete', $category->id);

        $this->assertModelMissing($category);
        $this->assertNull($service->refresh()->category_id);
    }

    public function test_category_needs_a_unique_slug_and_a_known_icon(): void
    {
        Category::factory()->create(['slug' => 'home']);

        Livewire::test('pages::admin.categories.form')
            ->set('name', 'Home')
            ->call('save')
            ->assertHasErrors(['slug']);

        Livewire::test('pages::admin.categories.form')
            ->set('name', 'Other')
            ->set('icon', 'not-an-icon')
            ->call('save')
            ->assertHasErrors(['icon']);
    }

    public function test_a_service_can_be_filed_under_a_category(): void
    {
        $category = Category::factory()->create();
        $service = Service::factory()->create();

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('category_id', $category->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($category->id, $service->refresh()->category_id);

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('category_id', 9999)
            ->call('save')
            ->assertHasErrors(['category_id']);
    }
}
