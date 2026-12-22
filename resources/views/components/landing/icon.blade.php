@props(['service'])

{{-- The service's logo, else its Font Awesome icon, else its first letter. --}}
@if ($service->logo)
    <img {{ $attributes->class('app-logo') }} src="{{ $service->logoUrl() }}" alt="">
@elseif ($service->icon)
    <span {{ $attributes->class(['fa-solid', 'fa-'.$service->icon]) }} aria-hidden="true"></span>
@else
    <span {{ $attributes->class('mono') }} aria-hidden="true">{{ Str::upper(Str::substr($service->name, 0, 1)) }}</span>
@endif
