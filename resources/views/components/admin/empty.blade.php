@props(['text', 'search' => ''])

<div class="flex flex-col items-center gap-2 py-10 text-center">
    <flux:icon name="{{ filled($search) ? 'magnifying-glass' : 'inbox' }}" class="size-8 text-zinc-400" />
    <flux:heading>{{ filled($search) ? __('Nothing matches your search') : $text }}</flux:heading>
    @if (filled($search))
        <flux:button size="sm" wire:click="$set('search', '')">{{ __('Clear search') }}</flux:button>
    @endif
</div>
