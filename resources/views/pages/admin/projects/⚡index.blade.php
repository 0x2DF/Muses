<?php

use App\Models\Project;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Projects')] class extends Component {
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function projects(): LengthAwarePaginator
    {
        return Project::ordered()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like())
                ->orWhere('slug', 'like', $this->like())
                ->orWhere('description', 'like', $this->like())))
            ->paginate(15);
    }

    /** Escaped LIKE pattern for the current search term. */
    private function like(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    public function delete(int $id): void
    {
        Project::findOrFail($id)->delete();

        Flux::toast(variant: 'success', text: __('Project deleted.'));
    }
}; ?>

<x-admin.page :title="__('Projects')" :subtitle="__('Work shown on your landing page.')">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('admin.projects.create')" wire:navigate>{{ __('New project') }}</flux:button>
    </x-slot:actions>

    <x-admin.table-card :placeholder="__('Search projects…')" :count="$this->projects->total()">
        @forelse ($this->projects as $project)
            <x-admin.row wire:key="project-{{ $project->id }}">
                <x-slot:media><x-admin.avatar :name="$project->name" :image="$project->image ? $project->imageUrl() : null" icon="folder" /></x-slot:media>
                <x-slot:title>{{ $project->name }}</x-slot:title>
                <x-slot:meta>{{ $project->slug }}@if ($project->url) · {{ $project->url }}@endif</x-slot:meta>
                <x-slot:badges>
                <flux:badge size="sm" :color="$project->is_published ? 'green' : 'zinc'">{{ $project->is_published ? __('Published') : __('Draft') }}</flux:badge>
                <flux:badge size="sm" color="zinc" class="tabular-nums">#{{ $project->sort_order }}</flux:badge>
                </x-slot:badges>
                <x-slot:actions>
                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.projects.edit', $project)" :aria-label="__('Edit')" wire:navigate />
                    <flux:button size="sm" variant="ghost" icon="trash" class="hover:!text-red-500" wire:click="delete({{ $project->id }})" wire:confirm="{{ __('Delete this project? This cannot be undone.') }}" :aria-label="__('Delete')" />
                </x-slot:actions>
            </x-admin.row>
        @empty
            <x-admin.empty :text="__('No projects yet.')" :search="$search" />
        @endforelse
        <x-slot:footer><flux:pagination :paginator="$this->projects" /></x-slot:footer>
    </x-admin.table-card>
</x-admin.page>
