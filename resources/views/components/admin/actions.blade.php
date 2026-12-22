@props(['cancel', 'target' => 'save'])

{{-- Sticky save bar that shows when the form has unsaved changes. --}}
<div class="sticky bottom-4 z-10 flex items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white/90 px-5 py-3 shadow-lg backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
    <div class="flex items-center gap-2 text-sm text-zinc-500">
        <span wire:dirty class="size-2 rounded-full bg-amber-400"></span>
        <span wire:dirty>{{ __('Unsaved changes') }}</span>
        <span wire:dirty.remove>{{ __('No unsaved changes') }}</span>
    </div>
    <div class="flex gap-2">
        <flux:button variant="ghost" :href="$cancel" wire:navigate>{{ __('Cancel') }}</flux:button>
        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="{{ $target }}">{{ __('Save') }}</flux:button>
    </div>
</div>
