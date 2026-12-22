<?php

use App\Models\User;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Users')] class extends Component {
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        return User::orderBy('name')
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like())
                ->orWhere('email', 'like', $this->like())))
            ->paginate(15);
    }

    /** Escaped LIKE pattern for the current search term. */
    private function like(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    public function delete(int $id): void
    {
        // The signed-in admin can't delete themselves, so at least one admin always remains.
        abort_if($id === Auth::id(), 403);

        User::findOrFail($id)->delete();

        Flux::toast(variant: 'success', text: __('User deleted.'));
    }
}; ?>

<x-admin.page :title="__('Users')" :subtitle="__('People who can sign in.')">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('admin.users.create')" wire:navigate>{{ __('New user') }}</flux:button>
    </x-slot:actions>

    <x-admin.table-card :placeholder="__('Search name or email…')" :count="$this->users->total()">
        @forelse ($this->users as $user)
            <x-admin.row wire:key="user-{{ $user->id }}">
                <x-slot:media><x-admin.avatar :name="$user->name" /></x-slot:media>
                <x-slot:title>{{ $user->name }}</x-slot:title>
                <x-slot:meta>{{ $user->email }}</x-slot:meta>
                <x-slot:badges>
                    <flux:badge size="sm" :color="$user->is_admin ? 'blue' : 'zinc'">{{ $user->is_admin ? __('Admin') : __('User') }}</flux:badge>
                </x-slot:badges>
                <x-slot:actions>
                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('admin.users.edit', $user)" :aria-label="__('Edit')" wire:navigate />
                    @if ($user->id !== auth()->id())
                        <flux:button size="sm" variant="ghost" icon="trash" class="hover:!text-red-500" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Delete this user? This cannot be undone.') }}" :aria-label="__('Delete')" />
                    @endif
                </x-slot:actions>
            </x-admin.row>
        @empty
            <x-admin.empty :text="__('No users yet.')" :search="$search" />
        @endforelse
        <x-slot:footer><flux:pagination :paginator="$this->users" /></x-slot:footer>
    </x-admin.table-card>
</x-admin.page>
