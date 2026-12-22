@props(['title', 'description' => null])

{{-- A form section: label and help on the left, fields on the right. --}}
<flux:card class="grid gap-6 md:grid-cols-3">
    <div>
        <flux:heading size="lg">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text class="mt-1 text-sm">{{ $description }}</flux:text>
        @endif
    </div>
    <div class="space-y-5 md:col-span-2">
        {{ $slot }}
    </div>
</flux:card>
