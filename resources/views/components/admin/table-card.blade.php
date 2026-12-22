@props(['placeholder' => 'Search…', 'count' => null])

{{-- Card with a live search box above a list (wire:model "search" on the component). --}}
<flux:card class="!p-0 overflow-hidden">
    <div class="flex items-center gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
        <div class="min-w-0 flex-1 sm:max-w-md">
            <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass" :placeholder="$placeholder" :aria-label="$placeholder" clearable />
        </div>
        @if ($count !== null)
            <span class="ms-auto text-sm text-zinc-500">{{ trans_choice(':count result|:count results', $count) }}</span>
        @endif
        {{ $toolbar ?? '' }}
    </div>

    <div wire:loading.class="opacity-60" wire:target="search" class="divide-y divide-zinc-100 transition dark:divide-zinc-700/60">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">{{ $footer }}</div>
    @endisset
</flux:card>
