<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('User')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules;

    #[Locked]
    public ?User $user = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $is_admin = false;

    public function mount(?User $user = null): void
    {
        if ($user?->exists) {
            $this->user = $user;
            $this->fill($user->only(['name', 'email', 'is_admin']));
        }
    }

    public function save(): void
    {
        $this->email = Str::lower($this->email);

        $rules = [...$this->profileRules($this->user?->id), 'is_admin' => ['boolean']];

        if (! $this->user || $this->password !== '') {
            $rules['password'] = $this->passwordRules();
        }

        $validated = $this->validate($rules);

        $user = $this->user ?? new User;
        $user->fill(collect($validated)->except('is_admin')->all());

        // Nobody can change their own role, so the last admin can't be demoted.
        if ($user->id !== Auth::id()) {
            $user->forceFill(['is_admin' => $this->is_admin]);
        }

        // Accounts made by an admin skip email verification.
        if (! $user->exists) {
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('User saved.'));

        $this->redirectRoute('admin.users.index', navigate: true);
    }
}; ?>

<x-admin.page :title="$user ? __('Edit user') : __('New user')" :subtitle="$user?->email" :parent="__('Users')" parent-route="admin.users.index" width="max-w-3xl">
    <form wire:submit="save" class="space-y-6">
        <x-admin.section :title="__('Account')" :description="__('Who they are and how they sign in.')">
            <flux:input wire:model="name" :label="__('Name')" required autofocus />
            <flux:input wire:model="email" type="email" icon="envelope" :label="__('Email')" required />
        </x-admin.section>

        <x-admin.section :title="__('Password')" :description="$user ? __('Leave empty to keep the current password.') : __('Choose a password for the new user.')">
            <flux:input wire:model="password" type="password" :label="__('Password')" :description="$user ? __('Leave empty to keep the current password.') : null" autocomplete="new-password" viewable />
            <flux:input wire:model="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" viewable />
        </x-admin.section>

        <x-admin.section :title="__('Access')" :description="__('Administrators can manage everything here.')">
            <flux:switch wire:model="is_admin" :label="__('Administrator')" :disabled="$user?->id === auth()->id()" />
        </x-admin.section>

        <x-admin.actions :cancel="route('admin.users.index')" />
    </form>
</x-admin.page>
