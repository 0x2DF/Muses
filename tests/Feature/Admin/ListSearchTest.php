<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ListSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(['name' => 'Ada Admin', 'email' => 'ada@example.com']));
    }

    public function test_projects_can_be_searched_by_name(): void
    {
        Project::factory()->create(['name' => 'Lantern', 'slug' => 'lantern']);
        Project::factory()->create(['name' => 'Harbour', 'slug' => 'harbour']);

        Livewire::test('pages::admin.projects.index')
            ->set('search', 'lant')
            ->assertSee('Lantern')->assertDontSee('Harbour')
            ->set('search', 'zzz')
            ->assertSee('Nothing matches your search');
    }

    public function test_users_can_be_searched_by_email(): void
    {
        User::factory()->create(['name' => 'Bob Builder', 'email' => 'bob@example.com']);

        Livewire::test('pages::admin.users.index')
            ->set('search', 'bob@')
            ->assertSee('Bob Builder')->assertDontSee('Ada Admin');
    }

    public function test_categories_and_devices_can_be_searched(): void
    {
        Category::factory()->create(['name' => 'Tools', 'slug' => 'tools']);
        Category::factory()->create(['name' => 'Games', 'slug' => 'games']);

        Livewire::test('pages::admin.categories.index')
            ->set('search', 'tool')
            ->assertSee('Tools')->assertDontSee('Games');

        Livewire::test('pages::admin.devices.index')
            ->set('search', 'ipv6')
            ->assertSee('Localhost (IPv6)')->assertDontSee('Localhost (IPv4)');
    }

    public function test_search_treats_percent_literally(): void
    {
        Project::factory()->create(['name' => 'Lantern', 'slug' => 'lantern']);

        Livewire::test('pages::admin.projects.index')
            ->set('search', '%')
            ->assertDontSee('Lantern');
    }
}
