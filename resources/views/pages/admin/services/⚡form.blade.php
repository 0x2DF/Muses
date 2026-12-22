<?php

use App\Models\Category;
use App\Models\Service;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Service')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public ?Service $service = null;

    public string $name = '';
    public string $slug = '';
    public string $description = '';
    public string $url = '';
    public string $icon = '';
    public ?TemporaryUploadedFile $logoUpload = null;
    public bool $removeLogo = false;
    public int|string $category_id = '';
    public string $popup_style = 'text';

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    /** @var array<int, string> Captions of the saved images, by position. */
    public array $captions = [];

    /** @var array<int, int|string> Positions of saved images to remove. */
    public array $removed = [];
    public bool $is_published = false;
    public int|string $sort_order = 0;

    public function mount(?Service $service = null): void
    {
        if ($service?->exists) {
            $this->service = $service;
            $this->fill([
                ...$service->only(['name', 'slug', 'description', 'url', 'popup_style', 'is_published', 'sort_order']),
                'icon' => (string) $service->icon,
                'category_id' => $service->category_id ?? '',
                'captions' => array_map(fn (array $image): string => (string) $image['caption'], $service->images ?? []),
            ]);
        }
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Service::class)->ignore($this->service)],
            'description' => ['required', 'string', 'max:2000'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'icon' => ['nullable', Rule::in(Service::ICONS)],
            'logoUpload' => ['nullable', 'image', 'max:2048'],
            'category_id' => ['nullable', Rule::exists(Category::class, 'id')],
            'popup_style' => ['required', Rule::in(array_keys(Service::POPUP_STYLES))],
            'photos' => ['array', 'max:'.(Service::MAX_IMAGES - count($this->keptImages()))],
            'photos.*' => ['image', 'max:2048'],
            'captions.*' => ['nullable', 'string', 'max:255'],
            'is_published' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        unset($validated['photos'], $validated['captions'], $validated['logoUpload']);
        $validated['icon'] = $this->icon ?: null;
        $validated['category_id'] = $this->category_id ?: null;

        // Paths come from the saved record, never from the browser.
        $images = $this->keptImages();

        foreach ($this->photos as $photo) {
            $images[] = ['path' => (string) $photo->store('services', 'public'), 'caption' => null];
        }

        $validated['images'] = $images ?: null;

        if ($this->logoUpload) {
            $validated['logo'] = (string) $this->logoUpload->store('services/logos', 'public');
        } elseif ($this->removeLogo) {
            $validated['logo'] = null;
        }

        $this->service ? $this->service->update($validated) : Service::create($validated);

        Flux::toast(variant: 'success', text: __('Service saved.'));

        $this->redirectRoute('admin.services.index', navigate: true);
    }

    /**
     * @return list<array{path: string, caption: string|null}>
     */
    private function keptImages(): array
    {
        $kept = [];
        $removed = array_map('intval', $this->removed);

        foreach ($this->service->images ?? [] as $position => $image) {
            if (! in_array($position, $removed, true)) {
                $kept[] = ['path' => $image['path'], 'caption' => ($this->captions[$position] ?? '') ?: null];
            }
        }

        return $kept;
    }
}; ?>

<x-admin.page :title="$service ? __('Edit service') : __('New service')" :subtitle="$service?->name" :parent="__('Services')" parent-route="admin.services.index" width="max-w-4xl">
    <form wire:submit="save" class="space-y-6">
        <x-admin.section :title="__('Details')" :description="__('What this service is and where it lives.')">
            <flux:input wire:model="name" :label="__('Name')" required autofocus />
            <flux:input wire:model="slug" :label="__('Slug')" :description="__('Leave empty to generate from the name.')" />
            <flux:textarea wire:model="description" :label="__('Description')" rows="4" required />
            <flux:input wire:model="url" type="url" icon="globe-alt" :label="__('URL')" required />
        </x-admin.section>

        <x-admin.section :title="__('Appearance')" :description="__('How the service is grouped and shown on the landing page.')">
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:select wire:model="icon" :label="__('Icon')">
                    <flux:select.option value="">{{ __('No icon') }}</flux:select.option>
                    @foreach (Service::ICONS as $option)
                        <flux:select.option :value="$option">{{ Str::headline($option) }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select wire:model="category_id" :label="__('Category')">
                    <flux:select.option value="">{{ __('No category') }}</flux:select.option>
                    @foreach (Category::ordered()->get() as $option)
                        <flux:select.option :value="$option->id">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="space-y-3">
                <flux:input wire:model="logoUpload" type="file" accept="image/*" :label="__('Logo')" :description="__('Shown instead of the icon. A square image, up to 2 MB.')" />
                <flux:error name="logoUpload" />

                @if ($service?->logo)
                    <div class="flex items-center gap-3">
                        <img src="{{ $service->logoUrl() }}" alt="" class="size-12 rounded-md object-cover">
                        <flux:checkbox wire:model="removeLogo" :label="__('Remove logo')" />
                    </div>
                @endif
            </div>

            <flux:select wire:model="popup_style" :label="__('Popup on the landing page')">
                @foreach (Service::POPUP_STYLES as $value => $label)
                    <flux:select.option :value="$value">{{ __($label) }}</flux:select.option>
                @endforeach
            </flux:select>
        </x-admin.section>

        <x-admin.section :title="__('Images')" :description="__('Shown in the popup gallery.')">
            <div class="space-y-3">
                <flux:input wire:model="photos" type="file" multiple accept="image/*" :label="__('Images')" :description="__('Up to :count images, 2 MB each. A text popup shows the first one on top.', ['count' => Service::MAX_IMAGES])" />
                <flux:error name="photos.*" />

                @foreach ($service?->gallery() ?? [] as $position => $image)
                    <div wire:key="image-{{ $image['url'] }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                        <img src="{{ $image['url'] }}" alt="" class="h-16 w-24 rounded-md object-cover">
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

        <x-admin.actions :cancel="route('admin.services.index')" target="save, photos, logoUpload" />
    </form>
</x-admin.page>
