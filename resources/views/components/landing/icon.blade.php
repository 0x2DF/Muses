@props(['service'])

{{-- The service's Font Awesome icon, or its first letter when none is chosen. --}}
@if ($service->icon)
    <span {{ $attributes->class(['fa-solid', 'fa-'.$service->icon]) }} aria-hidden="true"></span>
@else
    <span {{ $attributes->class('mono') }} aria-hidden="true">{{ Str::upper(Str::substr($service->name, 0, 1)) }}</span>
@endif
