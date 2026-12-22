<?php

use App\Models\Category;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Categories')] class extends Component {
    #[Url(as: 'q', history: true)]
    public string $search = '';

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::withCount('services')->ordered()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like())
                ->orWhere('slug', 'like', $this->like())))
            ->get();
    }

    /** Escaped LIKE pattern for the current search term. */
    private function like(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    public function delete(int $id): void
    {
        Category::findOrFail($id)->delete();

        Flux::toast(variant: 'success', text: __('Category deleted.'));
    }
}; ?>

<x-admin.page :title="__('Categories')" :subtitle="__('Services are grouped by category on the landing page.')">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('admin.categories.create')" wire:navigate>{{ __('New category') }}</flux:button>
    </x-slot:actions>

    <x-admin.table-card :placeholder="__('Search categories…')" :count="$this->categories->count()">
        @forelse ($this->categories as $category)
            <x-admin.row wire:key="category-{{ $category->id }}">
                <x-slot:media><x-admin.avatar :name="$category->name" icon="tag" /></x-slot:media>
                <x-slot:title>{{ $category->name }}</x-slot:title>
                <x-slot:meta>{{ $category->slug }}</x-slot:meta>
                <x-slot:badges>
                    <flux:badge size="sm" color="indigo">{{ trans_choice(':count service|:count services', $category->services_count) }}</flux:badge>
                    <flux:badge size="sm" color="zinc" class="tabular-nums">#{{ $category->sort_order }}</flux:badge>
                </x-slot:badges>
                <x-slot:actions>
                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.categories.edit', $category)" :aria-label="__('Edit')" wire:navigate />
                    <flux:button size="sm" variant="ghost" icon="trash" class="hover:!text-red-500" wire:click="delete({{ $category->id }})" wire:confirm="{{ __('Delete this category? Its services stay, but become uncategorised.') }}" :aria-label="__('Delete')" />
                </x-slot:actions>
            </x-admin.row>
        @empty
            <x-admin.empty :text="__('No categories yet.')" :search="$search" />
        @endforelse
    </x-admin.table-card>
</x-admin.page>
