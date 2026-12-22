<?php

use App\Models\Service;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Services')] class extends Component {
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function services(): LengthAwarePaginator
    {
        return Service::ordered()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like())
                ->orWhere('slug', 'like', $this->like())
                ->orWhere('description', 'like', $this->like())
                ->orWhere('url', 'like', $this->like())))
            ->paginate(15);
    }

    /** Escaped LIKE pattern for the current search term. */
    private function like(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    public function delete(int $id): void
    {
        Service::findOrFail($id)->delete();

        Flux::toast(variant: 'success', text: __('Service deleted.'));
    }
}; ?>

<x-admin.page :title="__('Services')" :subtitle="__('Services listed on your landing page.')">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('admin.services.create')" wire:navigate>{{ __('New service') }}</flux:button>
    </x-slot:actions>

    <x-admin.table-card :placeholder="__('Search services…')" :count="$this->services->total()">
        @forelse ($this->services as $service)
            <x-admin.row wire:key="service-{{ $service->id }}">
                <x-slot:media><x-admin.avatar :name="$service->name" :image="$service->logoUrl()" :fa-icon="$service->icon" icon="squares-2x2" /></x-slot:media>
                <x-slot:title>{{ $service->name }}</x-slot:title>
                <x-slot:meta>{{ $service->url }}</x-slot:meta>
                <x-slot:badges>
                <flux:badge size="sm" :color="$service->is_published ? 'green' : 'zinc'">{{ $service->is_published ? __('Published') : __('Draft') }}</flux:badge>
                <flux:badge size="sm" color="zinc" class="tabular-nums">#{{ $service->sort_order }}</flux:badge>
                </x-slot:badges>
                <x-slot:actions>
                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.services.edit', $service)" :aria-label="__('Edit')" wire:navigate />
                    <flux:button size="sm" variant="ghost" icon="trash" class="hover:!text-red-500" wire:click="delete({{ $service->id }})" wire:confirm="{{ __('Delete this service? This cannot be undone.') }}" :aria-label="__('Delete')" />
                </x-slot:actions>
            </x-admin.row>
        @empty
            <x-admin.empty :text="__('No services yet.')" :search="$search" />
        @endforelse
        <x-slot:footer><flux:pagination :paginator="$this->services" /></x-slot:footer>
    </x-admin.table-card>
</x-admin.page>
