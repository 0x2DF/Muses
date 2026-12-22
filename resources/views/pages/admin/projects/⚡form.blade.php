<?php

use App\Models\Project;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Project')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public ?Project $project = null;

    public string $name = '';
    public string $slug = '';
    public string $description = '';
    public string $url = '';
    public string $repo_url = '';
    public ?TemporaryUploadedFile $photo = null;
    public bool $remove_image = false;

    /** @var array<int, TemporaryUploadedFile> */
    public array $shots = [];

    /** @var array<int, string> Captions of the saved screenshots, by position. */
    public array $captions = [];

    /** @var array<int, int|string> Positions of saved screenshots to remove. */
    public array $removed = [];
    public bool $is_published = false;
    public int|string $sort_order = 0;

    public function mount(?Project $project = null): void
    {
        if ($project?->exists) {
            $this->project = $project;
            $this->fill([
                ...$project->only(['name', 'slug', 'description', 'is_published', 'sort_order']),
                'url' => (string) $project->url,
                'repo_url' => (string) $project->repo_url,
                'captions' => array_map(fn (array $shot): string => (string) ($shot['caption'] ?? ''), $project->screenshots ?? []),
            ]);
        }
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Project::class)->ignore($this->project)],
            'description' => ['required', 'string', 'max:2000'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'repo_url' => ['nullable', 'url:http,https', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'shots' => ['array', 'max:'.(Project::MAX_SCREENSHOTS - count($this->keptScreenshots()))],
            'shots.*' => ['image', 'max:4096'],
            'captions.*' => ['nullable', 'string', 'max:255'],
            'is_published' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        unset($validated['photo'], $validated['shots'], $validated['captions']);
        $validated['url'] = $this->url ?: null;
        $validated['repo_url'] = $this->repo_url ?: null;

        if ($this->photo) {
            $validated['image'] = $this->photo->store('projects', 'public');
        } elseif ($this->remove_image) {
            $validated['image'] = null;
        }

        // Paths come from the saved record, never from the browser.
        $screenshots = $this->keptScreenshots();

        foreach ($this->shots as $shot) {
            $screenshots[] = ['path' => (string) $shot->store('projects', 'public'), 'caption' => null];
        }

        $validated['screenshots'] = $screenshots ?: null;

        $this->project ? $this->project->update($validated) : Project::create($validated);

        Flux::toast(variant: 'success', text: __('Project saved.'));

        $this->redirectRoute('admin.projects.index', navigate: true);
    }

    /**
     * @return list<array{path: string, caption: string|null}>
     */
    private function keptScreenshots(): array
    {
        $kept = [];
        $removed = array_map('intval', $this->removed);

        foreach ($this->project->screenshots ?? [] as $position => $shot) {
            if (! in_array($position, $removed, true)) {
                $kept[] = ['path' => $shot['path'], 'caption' => ($this->captions[$position] ?? '') ?: null];
            }
        }

        return $kept;
    }
}; ?>

<x-admin.page :title="$project ? __('Edit project') : __('New project')" :subtitle="$project?->name" :parent="__('Projects')" parent-route="admin.projects.index" width="max-w-4xl">
    <form wire:submit="save" class="space-y-6">
        <x-admin.section :title="__('Details')" :description="__('What this project is called and what it does.')">
            <flux:input wire:model="name" :label="__('Name')" required autofocus />
            <flux:input wire:model="slug" :label="__('Slug')" :description="__('Leave empty to generate from the name.')" />
            <flux:textarea wire:model="description" :label="__('Description')" rows="4" required />
        </x-admin.section>

        <x-admin.section :title="__('Links')" :description="__('Where visitors can see the live site and the code.')">
            <flux:input wire:model="url" type="url" icon="globe-alt" :label="__('URL')" />
            <flux:input wire:model="repo_url" type="url" icon="code-bracket" :label="__('Repository URL')" />
        </x-admin.section>

        <x-admin.section :title="__('Media')" :description="__('Cover image and gallery screenshots.')">
            <div class="space-y-3">
                <flux:input wire:model="photo" type="file" accept="image/*" :label="__('Image')" :description="__('Up to 2 MB.')" />

                @if ($project?->image)
                    <img src="{{ $project->imageUrl() }}" alt="" class="h-32 rounded-lg object-cover">
                    <flux:checkbox wire:model="remove_image" :label="__('Remove current image')" />
                @endif
            </div>

            <div class="space-y-3">
                <flux:input wire:model="shots" type="file" multiple accept="image/*" :label="__('Screenshots')" :description="__('Up to :count screenshots, 4 MB each. Shown as a gallery in the read-more popup.', ['count' => Project::MAX_SCREENSHOTS])" />
                <flux:error name="shots.*" />

                @foreach ($project?->gallery() ?? [] as $position => $shot)
                    <div wire:key="shot-{{ $shot['url'] }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                        <img src="{{ $shot['url'] }}" alt="" class="h-16 w-24 rounded-md object-cover">
                        <flux:input wire:model="captions.{{ $position }}" :placeholder="__('Caption (optional)')" :aria-label="__('Caption')" />
                        <flux:checkbox wire:model="removed" value="{{ $position }}" :label="__('Remove')" />
                    </div>
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Publishing')" :description="__('Control visibility and order on the landing page.')">
            <flux:input wire:model="sort_order" type="number" min="0" :label="__('Sort order')" />
            <flux:switch wire:model="is_published" :label="__('Published')" />
        </x-admin.section>

        <x-admin.actions :cancel="route('admin.projects.index')" target="save, photo, shots" />
    </form>
</x-admin.page>
