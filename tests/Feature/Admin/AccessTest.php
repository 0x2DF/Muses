<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function adminRoutes(): array
    {
        $routes = [
            'admin.dashboard',
            'admin.projects.index', 'admin.projects.create', 'admin.projects.edit',
            'admin.services.index', 'admin.services.create', 'admin.services.edit',
            'admin.users.index', 'admin.users.create', 'admin.users.edit',
        ];

        return array_combine($routes, array_map(fn (string $route): array => [$route], $routes));
    }

    #[DataProvider('adminRoutes')]
    public function test_only_admins_can_open_admin_pages(string $route): void
    {
        $parameters = match ($route) {
            'admin.projects.edit' => [Project::factory()->create()],
            'admin.services.edit' => [Service::factory()->create()],
            'admin.users.edit' => [User::factory()->create()],
            default => [],
        };
        $url = route($route, $parameters);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    }

    public function test_dashboard_sends_admins_to_the_admin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
