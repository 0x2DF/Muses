<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_project_can_be_created_with_an_image_and_generated_slug(): void
    {
        Livewire::test('pages::admin.projects.form')
            ->set('name', 'My Great Project')
            ->set('description', 'About it.')
            ->set('photo', UploadedFile::fake()->create('cover.png', 100, 'image/png'))
            ->set('is_published', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.projects.index'));

        $project = Project::sole();
        $this->assertSame('my-great-project', $project->slug);
        $this->assertNull($project->url);
        $this->assertTrue($project->is_published);
        Storage::disk('public')->assertExists($project->image);
    }

    public function test_project_rejects_invalid_input(): void
    {
        Project::factory()->create(['slug' => 'taken']);

        Livewire::test('pages::admin.projects.form')
            ->set('slug', 'taken')
            ->set('url', 'javascript:alert(1)')
            ->set('photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['name', 'slug', 'description', 'url', 'photo']);

        $this->assertSame(1, Project::count());
    }

    public function test_replacing_and_deleting_a_project_removes_old_files(): void
    {
        Storage::disk('public')->put('projects/old.png', 'x');
        $project = Project::factory()->create(['image' => 'projects/old.png']);

        Livewire::test('pages::admin.projects.form', ['project' => $project])
            ->assertSet('name', $project->name)
            ->set('photo', UploadedFile::fake()->create('new.png', 10, 'image/png'))
            ->call('save')
            ->assertHasNoErrors();

        Storage::disk('public')->assertMissing('projects/old.png');
        $image = $project->refresh()->image;
        Storage::disk('public')->assertExists($image);

        Livewire::test('pages::admin.projects.index')->call('delete', $project->id);

        $this->assertModelMissing($project);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_a_service_logo_is_replaced_removed_and_deleted_with_the_service(): void
    {
        $service = Service::factory()->create();

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('logoUpload', UploadedFile::fake()->create('first.png', 10, 'image/png'))
            ->call('save')
            ->assertHasNoErrors();

        $first = $service->refresh()->logo;
        Storage::disk('public')->assertExists($first);
        $this->get(route('home'))->assertSee($service->logoUrl());

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('logoUpload', UploadedFile::fake()->create('second.png', 10, 'image/png'))
            ->call('save');

        $second = $service->refresh()->logo;
        Storage::disk('public')->assertMissing($first);

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('removeLogo', true)
            ->call('save');

        $this->assertNull($service->refresh()->logo);
        Storage::disk('public')->assertMissing($second);

        Storage::disk('public')->put('services/logos/kept.png', 'x');
        $service->update(['logo' => 'services/logos/kept.png']);
        $service->delete();

        Storage::disk('public')->assertMissing('services/logos/kept.png');
    }

    public function test_the_service_list_shows_each_logo_or_icon(): void
    {
        $withLogo = Service::factory()->create(['logo' => 'services/logos/a.png', 'icon' => 'bolt']);
        Service::factory()->create(['icon' => 'rocket']);

        Livewire::test('pages::admin.services.index')
            ->assertSeeHtml($withLogo->logoUrl())
            ->assertSeeHtml('fa-rocket')
            ->assertDontSeeHtml('fa-bolt');
    }

    public function test_service_can_be_created_edited_and_deleted(): void
    {
        Livewire::test('pages::admin.services.form')
            ->set('name', 'Status Page')
            ->set('description', 'Shows status.')
            ->set('url', 'https://status.example.com')
            ->set('icon', 'bolt')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.services.index'));

        $service = Service::sole();

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('name', 'Status')
            ->set('icon', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Status', $service->refresh()->name);
        $this->assertSame('status-page', $service->slug);
        $this->assertNull($service->icon);

        Livewire::test('pages::admin.services.index')->call('delete', $service->id);

        $this->assertModelMissing($service);
    }

    public function test_service_requires_a_web_url_and_a_known_icon(): void
    {
        Livewire::test('pages::admin.services.form')
            ->set('name', 'Bad')
            ->set('description', 'Bad.')
            ->set('icon', 'not-an-icon')
            ->call('save')
            ->assertHasErrors(['url', 'icon']);

        $this->assertSame(0, Service::count());
    }

    public function test_service_images_are_saved_captioned_and_cleaned_up(): void
    {
        Livewire::test('pages::admin.services.form')
            ->set('name', 'Shots')
            ->set('description', 'With pictures.')
            ->set('url', 'https://shots.example.com')
            ->set('popup_style', 'gallery')
            ->set('photos', [
                UploadedFile::fake()->create('one.png', 10, 'image/png'),
                UploadedFile::fake()->create('two.png', 10, 'image/png'),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $service = Service::sole();
        [$first, $second] = array_column($service->images, 'path');

        Livewire::test('pages::admin.services.form', ['service' => $service])
            ->set('captions.1', 'Kept one')
            ->set('removed', ['0'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([['path' => $second, 'caption' => 'Kept one']], $service->refresh()->images);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $service->delete();

        Storage::disk('public')->assertMissing($second);
    }

    public function test_service_rejects_unknown_popup_styles_and_non_images(): void
    {
        Livewire::test('pages::admin.services.form')
            ->set('popup_style', 'video')
            ->set('photos', [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->call('save')
            ->assertHasErrors(['popup_style', 'photos.0']);
    }

    public function test_landing_page_shows_the_popup_chosen_for_each_service(): void
    {
        $images = [['path' => 'services/a.png', 'caption' => 'A caption']];
        Service::factory()->create(['popup_style' => 'carousel', 'images' => $images]);

        $this->get(route('home'))
            ->assertSee('class="slideshow"', false)
            ->assertSee('A caption')
            ->assertDontSee('class="strip"', false);

        Service::query()->sole()->update(['popup_style' => 'gallery']);

        $this->get(route('home'))
            ->assertSee('class="strip"', false)
            ->assertDontSee('class="slideshow"', false);
    }

    public function test_every_offered_icon_renders_on_the_landing_page(): void
    {
        foreach (Service::ICONS as $icon) {
            Service::factory()->create(['icon' => $icon]);
        }

        $this->get(route('home'))->assertOk();
    }
}
