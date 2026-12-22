@props(['title', 'subtitle' => null, 'parent' => null, 'parentRoute' => null, 'width' => 'max-w-6xl'])

{{-- Studio page shell: optional breadcrumb, title, subtitle and an actions slot. --}}
<section {{ $attributes->class(['mx-auto w-full space-y-6', $width]) }}>
    @if ($parent)
        <flux:breadcrumbs>
            <flux:breadcrumbs.item :href="route($parentRoute)" wire:navigate>{{ $parent }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $title }}</flux:heading>
            @if ($subtitle)
                <flux:text class="mt-1">{{ $subtitle }}</flux:text>
            @endif
        </div>

        @isset($actions)
            <div class="flex items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    {{ $slot }}
</section>
