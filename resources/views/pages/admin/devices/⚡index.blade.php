<?php

use App\Models\AllowedDevice;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Devices')] class extends Component {
    #[Url(as: 'q', history: true)]
    public string $search = '';

    /**
     * @return Collection<int, AllowedDevice>
     */
    #[Computed]
    public function devices(): Collection
    {
        return AllowedDevice::orderByDesc('is_protected')->orderBy('name')
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like())
                ->orWhere('address', 'like', $this->like())))
            ->get();
    }

    /** Escaped LIKE pattern for the current search term. */
    private function like(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    public function delete(int $id): void
    {
        $device = AllowedDevice::findOrFail($id);

        abort_if($device->is_protected, 403);

        // Removing the entry that lets this very device in would lock the admin out.
        if ($device->covers(request()->ip())) {
            Flux::toast(variant: 'danger', text: __('This entry lets the device you are using in, so it cannot be removed from here.'));

            return;
        }

        $device->delete();

        Flux::toast(variant: 'success', text: __('Device removed.'));
    }
}; ?>

<x-admin.page :title="__('Devices')" :subtitle="__('Only these devices can open this site. Everything else is refused.')">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('admin.devices.create')" wire:navigate>{{ __('Allow a device') }}</flux:button>
    </x-slot:actions>

    <x-admin.table-card :placeholder="__('Search name or address…')" :count="$this->devices->count()">
        @forelse ($this->devices as $device)
            <x-admin.row wire:key="device-{{ $device->id }}">
                <x-slot:media><x-admin.avatar :name="$device->name" icon="shield-check" /></x-slot:media>
                <x-slot:title>{{ $device->name }}</x-slot:title>
                <x-slot:meta><span class="font-mono">{{ $device->address }}</span></x-slot:meta>
                <x-slot:badges>
                    @if ($device->is_protected)
                        <flux:badge size="sm" color="zinc">{{ __('Built in') }}</flux:badge>
                    @endif
                    @if ($device->covers(request()->ip()))
                        <flux:badge size="sm" color="green">{{ __('This device') }}</flux:badge>
                    @endif
                </x-slot:badges>
                <x-slot:actions>
                    @unless ($device->is_protected)
                        <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.devices.edit', $device)" :aria-label="__('Edit')" wire:navigate />
                        <flux:button size="sm" variant="ghost" icon="trash" class="hover:!text-red-500" wire:click="delete({{ $device->id }})" wire:confirm="{{ __('Stop allowing this device?') }}" :aria-label="__('Delete')" />
                    @endunless
                </x-slot:actions>
            </x-admin.row>
        @empty
            <x-admin.empty :text="__('No devices yet.')" :search="$search" />
        @endforelse
    </x-admin.table-card>
</x-admin.page>
