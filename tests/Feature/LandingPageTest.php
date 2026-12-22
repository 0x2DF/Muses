<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_only_published_content_in_sort_order(): void
    {
        Project::factory()->create(['name' => 'Second Project', 'sort_order' => 2]);
        Project::factory()->create(['name' => 'First Project', 'sort_order' => 1]);
        Project::factory()->unpublished()->create(['name' => 'Draft Project']);
        Service::factory()->create(['name' => 'Live Service', 'url' => 'https://service.example.com']);
        Service::factory()->unpublished()->create(['name' => 'Draft Service']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['First Project', 'Second Project', 'Live Service'])
            ->assertSee('https://service.example.com')
            ->assertDontSee('Draft Project')
            ->assertDontSee('Draft Service');
    }

    public function test_services_come_with_search_and_a_list_web_and_board_view(): void
    {
        Service::factory()->create(['name' => 'Plain Service', 'icon' => null]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Search services')
            ->assertSee('class="list-view"', false)
            ->assertSee('class="web"', false)
            ->assertSee('class="board"', false)
            ->assertSee('fa-server', false)
            ->assertSee('class="mono"', false);
    }

    public function test_services_are_grouped_by_category_in_category_order(): void
    {
        $later = Category::factory()->create(['name' => 'Zeta Group', 'sort_order' => 2]);
        $first = Category::factory()->create(['name' => 'Alpha Group', 'sort_order' => 1]);

        Service::factory()->create(['name' => 'Loose Service', 'category_id' => null]);
        Service::factory()->create(['name' => 'Zeta Service', 'category_id' => $later->id]);
        Service::factory()->create(['name' => 'Alpha Service', 'category_id' => $first->id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Group', 'Alpha Service', 'Zeta Group', 'Zeta Service', 'Other', 'Loose Service']);
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Sign up');
    }
}
