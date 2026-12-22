@props(['group'])

<button type="button" class="group-head" :class="{ 'is-open': isOpen('{{ $group['key'] }}') }" :aria-expanded="isOpen('{{ $group['key'] }}')" x-on:click="toggle('{{ $group['key'] }}')">
    <span class="fa-solid fa-chevron-right chevron" aria-hidden="true"></span>
    @if ($group['icon'])
        <span class="fa-solid fa-{{ $group['icon'] }} group-icon" aria-hidden="true"></span>
    @endif
    <span>{{ $group['name'] }}</span>
    <span class="group-count" x-text="groupCount('{{ $group['key'] }}')">{{ count($group['indexes']) }}</span>
</button>
