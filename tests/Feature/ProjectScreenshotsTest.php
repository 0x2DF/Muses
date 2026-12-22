<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectScreenshotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_popup_shows_a_gallery_and_a_github_icon_only_for_projects_with_a_repo(): void
    {
        Storage::fake('public');

        $this->projectWithFiles(['name' => 'Sample Project', 'repo_url' => 'https://github.com/example/sample']);
        Project::factory()->create(['repo_url' => null]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'aria-label="Source code on GitHub"'));
        $this->assertStringContainsString('https://github.com/example/sample', $html);
        $this->assertStringContainsString('class="shots"', $html);
        $this->assertStringContainsString('alt="Sample Project First shot"', $html);
    }

    public function test_changed_and_deleted_screenshots_are_removed_from_the_disk(): void
    {
        Storage::fake('public');

        $project = $this->projectWithFiles();
        [$first, $second] = $project->screenshots;

        $project->update(['screenshots' => [$first]]);

        Storage::disk('public')->assertExists($first['path']);
        Storage::disk('public')->assertMissing($second['path']);

        $project->delete();

        Storage::disk('public')->assertMissing($first['path']);
        Storage::disk('public')->assertMissing($project->image);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function projectWithFiles(array $attributes = []): Project
    {
        $screenshots = [
            ['path' => 'projects/sample/01.webp', 'caption' => 'First shot'],
            ['path' => 'projects/sample/02.webp', 'caption' => 'Second shot'],
        ];

        foreach (['projects/sample.webp', ...array_column($screenshots, 'path')] as $path) {
            Storage::disk('public')->put($path, 'image');
        }

        return Project::factory()->create($attributes + ['image' => 'projects/sample.webp', 'screenshots' => $screenshots]);
    }
}
