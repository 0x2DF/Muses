<?php

use App\Models\Category;
use App\Models\Service;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Category')] class extends Component {
    #[Locked]
    public ?Category $category = null;

    public string $name = '';
    public string $slug = '';
    public string $icon = '';
    public int|string $sort_order = 0;

    public function mount(?Category $category = null): void
    {
        if ($category?->exists) {
            $this->category = $category;
            $this->fill([...$category->only(['name', 'slug', 'sort_order']), 'icon' => (string) $category->icon]);
        }
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug !== '' ? $this->slug : $this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique(Category::class)->ignore($this->category)],
            'icon' => ['nullable', Rule::in(Service::ICONS)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $validated['icon'] = $this->icon ?: null;

        $this->category ? $this->category->update($validated) : Category::create($validated);

        Flux::toast(variant: 'success', text: __('Category saved.'));

        $this->redirectRoute('admin.categories.index', navigate: true);
    }
}; ?>

<x-admin.page :title="$category ? __('Edit category') : __('New category')" :subtitle="$category?->name" :parent="__('Categories')" parent-route="admin.categories.index" width="max-w-3xl">
    <form wire:submit="save" class="space-y-6">
        <x-admin.section :title="__('Category')" :description="__('Services are grouped under it on the landing page.')">
            <flux:input wire:model="name" :label="__('Name')" required autofocus />
            <flux:input wire:model="slug" :label="__('Slug')" :description="__('Leave empty to generate from the name.')" />

            <flux:select wire:model="icon" :label="__('Icon')">
                <flux:select.option value="">{{ __('No icon') }}</flux:select.option>
                @foreach (Service::ICONS as $option)
                    <flux:select.option :value="$option">{{ Str::headline($option) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="sort_order" type="number" min="0" :label="__('Order')" :description="__('Lower numbers come first.')" required />
        </x-admin.section>

        <x-admin.actions :cancel="route('admin.categories.index')" />
    </form>
</x-admin.page>
