{{-- One list row: media, title/meta, badges and hover actions. --}}
<div {{ $attributes->class('group flex items-center gap-4 px-5 py-3.5 transition hover:bg-zinc-50 dark:hover:bg-zinc-800/60') }}>
    <div class="shrink-0">{{ $media }}</div>

    <div class="min-w-0 flex-1">
        <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $title }}</div>
        @isset($meta)
            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $meta }}</div>
        @endisset
    </div>

    @isset($badges)
        <div class="hidden items-center gap-2 sm:flex">{{ $badges }}</div>
    @endisset

    @isset($actions)
        <div class="flex items-center gap-1 opacity-70 transition group-hover:opacity-100">{{ $actions }}</div>
    @endisset
</div>
