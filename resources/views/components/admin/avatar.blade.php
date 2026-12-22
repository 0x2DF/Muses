@props(['name', 'image' => null, 'icon' => null, 'faIcon' => null, 'size' => 'size-11'])

{{-- Thumbnail if there is an image, otherwise a gradient tile whose colour is derived from the name. --}}
@php
    $hue = crc32($name) % 360;
    $gradient = sprintf('linear-gradient(135deg, hsl(%d 80%% 62%%), hsl(%d 75%% 48%%))', $hue, ($hue + 50) % 360);
@endphp

<div {{ $attributes->class(['flex shrink-0 items-center justify-center overflow-hidden rounded-xl text-sm font-semibold text-white shadow-sm ring-1 ring-black/5', $size]) }}
     @if (! $image) style="background: {{ $gradient }}" @endif>
    @if ($image)
        <img src="{{ $image }}" alt="" class="size-full object-cover">
    @elseif ($faIcon)
        <span class="fa-solid fa-{{ $faIcon }} text-lg" aria-hidden="true"></span>
    @elseif ($icon)
        <flux:icon :name="$icon" class="size-5" />
    @else
        {{ Str::of($name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('') }}
    @endif
</div>
