<?php

use App\Models\AllowedDevice;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Device')] class extends Component {
    #[Locked]
    public ?AllowedDevice $device = null;

    public string $name = '';
    public string $address = '';

    public function mount(?AllowedDevice $device = null): void
    {
        if ($device?->exists) {
            abort_if($device->is_protected, 403);

            $this->device = $device;
            $this->fill($device->only(['name', 'address']));
        }
    }

    public function save(): void
    {
        $this->address = trim($this->address);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => [
                'required',
                'string',
                'max:64',
                Rule::unique('allowed_devices', 'address')->ignore($this->device?->id),
                fn (string $attribute, mixed $value, \Closure $fail) => AllowedDevice::isValidAddress((string) $value)
                    || $fail(__('Enter an IP address (192.168.1.20) or a range (192.168.1.0/24).')),
            ],
        ]);

        ($this->device ?? new AllowedDevice)->fill($validated)->save();

        Flux::toast(variant: 'success', text: __('Device saved.'));

        $this->redirectRoute('admin.devices.index', navigate: true);
    }
}; ?>

<x-admin.page :title="$device ? __('Edit device') : __('Allow a device')" :subtitle="$device?->name" :parent="__('Devices')" parent-route="admin.devices.index" width="max-w-3xl">
    <form wire:submit="save" class="space-y-6">
        <x-admin.section :title="__('Device')" :description="__('Give it a name you will recognise, and the address it connects from.')">
            <flux:input wire:model="name" :label="__('Name')" :placeholder="__('Living room laptop')" required autofocus />
            <flux:input wire:model="address" :label="__('Address')" :description="__('An IPv4 or IPv6 address, or a range such as 192.168.1.0/24 for a whole network.')" class="font-mono" required />
        </x-admin.section>

        <x-admin.actions :cancel="route('admin.devices.index')" />
    </form>
</x-admin.page>
