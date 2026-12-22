<?php

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function services(): Collection
    {
        // Grouped by category, in the order the categories are set; uncategorised services come last.
        return Service::published()->with('category')->get()
            ->sortBy(fn (Service $service): array => [
                $service->category?->sort_order ?? PHP_INT_MAX,
                $service->category_id ?? PHP_INT_MAX,
                $service->sort_order,
                $service->name,
            ])
            ->values();
    }

    /**
     * The categories that have services, each with the positions of its services in `services`.
     *
     * @return list<array{key: string, name: string, icon: string|null, indexes: list<int>}>
     */
    #[Computed]
    public function groups(): array
    {
        $groups = [];

        foreach ($this->services as $index => $service) {
            $key = $service->category?->slug ?? 'other';

            $groups[$key] ??= [
                'key' => $key,
                'name' => $service->category?->name ?? __('Other'),
                'icon' => $service->category ? $service->category->icon : 'ellipsis',
                'indexes' => [],
            ];
            $groups[$key]['indexes'][] = $index;
        }

        return array_values($groups);
    }

    /**
     * What the search box looks through.
     *
     * @return list<array{id: int, name: string, description: string, group: string}>
     */
    #[Computed]
    public function searchable(): array
    {
        return $this->services->map(fn (Service $service): array => [
            'id' => $service->id,
            'name' => $service->name,
            'description' => $service->description,
            'group' => $service->category?->slug ?? 'other',
        ])->all();
    }

    /**
     * Where each service sits in the web view, as percentages of its box: every category takes a
     * stretch of the ring, with a gap before the next, and a label at the middle of its stretch.
     *
     * @return array{points: list<array{x: float, y: float}>, labels: array<string, array{x: float, y: float, side: string}>}
     */
    #[Computed]
    public function layout(): array
    {
        $count = $this->services->count();
        $gap = 1.0;
        $slots = $count + count($this->groups) * $gap;
        // Beyond ten services every second one steps outward so neighbours keep their space.
        $staggered = $count > 10;
        $points = [];
        $labels = [];
        $cursor = 0.0;

        foreach ($this->groups as $group) {
            $cursor += $gap / 2;
            $first = $cursor;

            foreach ($group['indexes'] as $position => $index) {
                $angle = ($cursor + 0.5) / $slots * 2 * M_PI - M_PI / 2;
                $outward = $staggered && $position % 2 === 1;

                $points[$index] = [
                    'x' => round(50 + cos($angle) * ($outward ? 41 : ($staggered ? 28 : 31)), 2),
                    'y' => round(50 + sin($angle) * ($outward ? 39 : ($staggered ? 26 : 29)), 2),
                ];
                $cursor += 1;
            }

            $middle = ($first + $cursor) / 2 / $slots * 2 * M_PI - M_PI / 2;
            $x = round(50 + cos($middle) * ($staggered ? 46 : 37), 2);

            // A label on the left ends at its spot and one on the right starts there, so it never runs into the nodes.
            $labels[$group['key']] = [
                'x' => $x,
                'y' => round(50 + sin($middle) * ($staggered ? 45 : 36), 2),
                'side' => $x < 40 ? 'is-left' : ($x > 60 ? 'is-right' : 'is-center'),
            ];
            $cursor += $gap / 2;
        }

        ksort($points);

        return ['points' => array_values($points), 'labels' => $labels];
    }

    /**
     * @return list<array{x: float, y: float}>
     */
    #[Computed]
    public function points(): array
    {
        return $this->layout['points'];
    }

    /**
     * The address of the machine serving this page, shown only to visitors on a private network.
     */
    #[Computed]
    public function serverAddress(): ?string
    {
        $visitor = (string) request()->ip();

        if (filter_var($visitor, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            return null;
        }

        $address = (string) request()->server('SERVER_ADDR');

        if (in_array($address, ['', '127.0.0.1', '::1'], true)) {
            // Asking the system which interface would reach another network names the LAN address; nothing is sent.
            $socket = @stream_socket_client('udp://192.0.2.1:9', $errorCode, $errorMessage, 1);
            $address = $socket === false ? '' : (string) strstr((string) stream_socket_get_name($socket, false), ':', true);
        }

        return filter_var($address, FILTER_VALIDATE_IP) === false ? null : $address;
    }

    /**
     * The faint lines that tie the services of one category together in the web view.
     *
     * @return list<array{from: int, to: int}>
     */
    #[Computed]
    public function links(): array
    {
        $links = [];

        foreach ($this->groups as $group) {
            $indexes = $group['indexes'];
            $total = count($indexes);

            for ($position = 0; $position < $total - 1; $position++) {
                $links[] = ['from' => $indexes[$position], 'to' => $indexes[$position + 1]];
            }

            if ($total >= 3) {
                $links[] = ['from' => $indexes[$total - 1], 'to' => $indexes[0]];
            }
        }

        return $links;
    }
}; ?>

<div class="services" x-data="services(@js($this->searchable), @js(route('services.status')))">
    @if ($this->services->isEmpty())
        <p>{{ __('Services are coming soon.') }}</p>
    @else
        <div class="toolbar">
            <div class="summary" role="group" aria-label="{{ __('Filter by status') }}">
                <button type="button" :class="{ 'is-active': only === 'on' }" x-on:click="only = only === 'on' ? null : 'on'">
                    <span class="dot is-online"></span><span x-text="count('on') + ' {{ __('online') }}'">{{ __('online') }}</span>
                </button>
                <button type="button" :class="{ 'is-active': only === 'off' }" x-on:click="only = only === 'off' ? null : 'off'">
                    <span class="dot is-offline"></span><span x-text="count('off') + ' {{ __('offline') }}'">{{ __('offline') }}</span>
                </button>
            </div>

            <label class="search">
                <span class="fa-solid fa-magnifying-glass" aria-hidden="true"></span>
                <input type="search" x-model="query" placeholder="{{ __('Search services') }}" aria-label="{{ __('Search services') }}">
            </label>

            <div class="views" role="group" aria-label="{{ __('View') }}">
                @foreach (['list' => ['list', __('List')], 'web' => ['diagram-project', __('Web')], 'board' => ['table-cells-large', __('Board')]] as $name => [$icon, $label])
                    <button type="button" :class="{ 'is-active': view === '{{ $name }}' }" :aria-pressed="view === '{{ $name }}'" x-on:click="view = '{{ $name }}'" title="{{ $label }}">
                        <span class="fa-solid fa-{{ $icon }}" aria-hidden="true"></span><span class="views-label">{{ $label }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- The same height for every view, so the heading and toolbar stay put when switching --}}
        <div class="stage">
        <p class="empty" x-cloak x-show="visibleIds().length === 0">{{ __('No services match.') }}</p>

        {{-- List --}}
        <div class="list-view" x-show="view === 'list' && visibleIds().length > 0">
            <div class="list" x-ref="list" tabindex="0" x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)">
                @foreach ($this->groups as $group)
                    <div wire:key="list-group-{{ $group['key'] }}" class="group" x-show="groupCount('{{ $group['key'] }}') > 0">
                        @include('components.landing.group-head', ['group' => $group])

                        <div class="group-body" x-show="isOpen('{{ $group['key'] }}')">
                            @foreach ($group['indexes'] as $index)
                                @php
                                    $service = $this->services[$index];
                                @endphp
                                <button type="button" wire:key="row-{{ $service->id }}" data-id="{{ $service->id }}" class="row" x-show="visible({{ $service->id }})"
                                    :class="{ 'is-selected': selected === {{ $service->id }} }" x-on:click="selected = {{ $service->id }}">
                                    <x-landing.icon :service="$service" class="row-icon" />
                                    <span class="row-text"><b>{{ $service->name }}</b><small>{{ $service->address() }}</small></span>
                                    <span class="dot" :class="dot({{ $service->id }})"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="panels">
                @foreach ($this->services as $service)
                    @php
                        $images = $service->gallery();
                        // Without images there is nothing to slide through, so the popup is text only.
                        $style = $images === [] ? 'text' : $service->popup_style;
                        $key = "'service-{$service->id}'";
                    @endphp

                    <div wire:key="panel-{{ $service->id }}" @class(['panel', 'is-active' => $loop->first]) :class="{ 'is-active': selected === {{ $service->id }} }">
                        <x-landing.icon :service="$service" class="panel-icon" />

                        <h4>{{ $service->name }}</h4>
                        <span class="pill"><span class="dot" :class="dot({{ $service->id }})"></span><span x-text="label({{ $service->id }})">{{ __('Checking…') }}</span></span>
                        <p class="address">{{ $service->address() }}</p>
                        <p>{{ Str::limit($service->description, 300) }}</p>

                        <div class="panel-actions">
                            @if ($images !== [])
                                <button type="button" class="feature" x-on:click="modal = {{ $key }}">
                                    <span class="feature-image"><img src="{{ $images[0]['url'] }}" alt="" loading="lazy"></span>
                                    <span class="feature-caption">
                                        <strong>{{ __(['text' => 'Read more', 'carousel' => 'Image carousel', 'gallery' => 'Gallery'][$style]) }}</strong>
                                        <span>{{ trans_choice(':count image|:count images', count($images)) }}</span>
                                    </span>
                                </button>
                            @else
                                <button type="button" class="button is-small" x-on:click="modal = {{ $key }}">{{ __('read more') }}</button>
                            @endif

                            <a href="{{ $service->url }}" target="_blank" rel="noopener noreferrer" class="button is-small">{{ __('visit') }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Web: the server in the middle, every service around it --}}
        <div class="web" x-cloak x-show="view === 'web'" x-on:click.outside="hovered = null">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                @foreach ($this->links as $link)
                    <line class="link" x1="{{ $this->points[$link['from']]['x'] }}" y1="{{ $this->points[$link['from']]['y'] }}" x2="{{ $this->points[$link['to']]['x'] }}" y2="{{ $this->points[$link['to']]['y'] }}" />
                @endforeach
                @foreach ($this->services as $service)
                    <line class="spoke" :class="dot({{ $service->id }})" x1="50" y1="50" x2="{{ $this->points[$loop->index]['x'] }}" y2="{{ $this->points[$loop->index]['y'] }}" />
                @endforeach
            </svg>

            @foreach ($this->groups as $group)
                <span wire:key="web-group-{{ $group['key'] }}" class="web-group {{ $this->layout['labels'][$group['key']]['side'] }}" :class="{ 'is-muted': groupCount('{{ $group['key'] }}') === 0 }"
                    style="left: {{ $this->layout['labels'][$group['key']]['x'] }}%; top: {{ $this->layout['labels'][$group['key']]['y'] }}%">
                    @if ($group['icon'])
                        <span class="fa-solid fa-{{ $group['icon'] }}" aria-hidden="true"></span>
                    @endif
                    {{ $group['name'] }}
                </span>
            @endforeach

            <div class="hub-node" x-on:mouseenter="show('server')" x-on:mouseleave="hide()" x-on:focusin="show('server')" x-on:focusout="hide()">
                <button type="button" class="hub" :class="hubState()" aria-label="{{ __('Server') }}" x-on:click="show('server')">
                    <span class="fa-solid fa-server" aria-hidden="true"></span>
                    <small>{{ __('Server') }}</small>
                    @if ($this->serverAddress)
                        <small class="hub-count">{{ $this->serverAddress }}</small>
                    @else
                        <small class="hub-count" x-text="count('on') + ' / ' + items.length"></small>
                    @endif
                </button>

                <div class="web-card is-below is-center" x-cloak x-show="hovered === 'server'">
                    <h2>{{ __('Server') }}</h2>
                    <span class="pill"><span class="dot" :class="hubState()"></span><span x-text="hubLabel()">{{ __('Checking…') }}</span></span>
                    @if ($this->serverAddress)
                        <p class="card-line">{{ __('Address') }}: {{ $this->serverAddress }}</p>
                    @endif
                    <p class="card-line">{{ trans_choice('Runs :count service.|Runs :count services.', $this->services->count()) }}</p>
                    <p class="card-meta" x-text="checkedLabel()"></p>
                </div>
            </div>

            @foreach ($this->services as $service)
                @php
                    $point = $this->points[$loop->index];
                    $side = $point['x'] < 35 ? 'is-start' : ($point['x'] > 65 ? 'is-end' : 'is-center');
                    $edge = $point['y'] > 62 ? 'is-above' : 'is-below';
                @endphp

                <div wire:key="node-{{ $service->id }}" class="node" style="left: {{ $point['x'] }}%; top: {{ $point['y'] }}%; animation-delay: -{{ $loop->index * 1.3 }}s" :class="node({{ $service->id }})"
                    x-on:mouseenter="show({{ $service->id }})" x-on:mouseleave="hide()" x-on:focusin="show({{ $service->id }})" x-on:focusout="hide()">
                    <button type="button" class="node-button" x-on:click="show({{ $service->id }})">
                        <span class="orb"><x-landing.icon :service="$service" /></span>
                        <span class="node-label">{{ $service->name }}</span>
                    </button>

                    <div class="web-card {{ $edge }} {{ $side }}" x-cloak x-show="hovered === {{ $service->id }}">
                        <h2>{{ $service->name }}</h2>
                        <span class="pill"><span class="dot" :class="dot({{ $service->id }})"></span><span x-text="label({{ $service->id }})">{{ __('Checking…') }}</span></span>
                        <p class="card-line address">{{ $service->address() }}</p>
                        <p>{{ Str::limit($service->description, 120) }}</p>
                        <button type="button" class="button is-small" x-on:click="modal = 'service-{{ $service->id }}'">{{ __('read more') }}</button>
                        <a href="{{ $service->url }}" target="_blank" rel="noopener noreferrer" class="button is-small">{{ __('visit') }}</a>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Board --}}
        <div class="board" x-cloak x-show="view === 'board' && visibleIds().length > 0">
            @foreach ($this->groups as $group)
                <div wire:key="board-group-{{ $group['key'] }}" class="group" x-show="groupCount('{{ $group['key'] }}') > 0">
                    @include('components.landing.group-head', ['group' => $group])

                    <div class="tiles" x-show="isOpen('{{ $group['key'] }}')">
                        @foreach ($group['indexes'] as $index)
                            @php
                                $service = $this->services[$index];
                            @endphp
                            <button type="button" wire:key="tile-{{ $service->id }}" class="tile" x-show="visible({{ $service->id }})" :class="dot({{ $service->id }})" x-on:click="modal = 'service-{{ $service->id }}'">
                                <span class="tile-top">
                                    <x-landing.icon :service="$service" />
                                    <small x-text="short({{ $service->id }})"></small>
                                </span>
                                <b>{{ $service->name }}</b>
                                <em>{{ $service->address() }}</em>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        </div>

        {{-- One popup per service, opened from any view --}}
        @foreach ($this->services as $service)
            @php
                $images = $service->gallery();
                $style = $images === [] ? 'text' : $service->popup_style;
                $key = "'service-{$service->id}'";
            @endphp

            <template x-teleport="body">
                <div class="modal" x-data="popup" x-cloak x-show="modal === {{ $key }}" x-transition.opacity.duration.300ms x-trap.noscroll="modal === {{ $key }}"
                    x-on:click.self="modal = null" x-on:keydown.escape.window="modal === {{ $key }} && (zoom === null ? modal = null : zoom = null)"
                    role="dialog" aria-modal="true" aria-label="{{ $service->name }}">
                    <div @class(['modal-dialog', 'is-wide' => $style === 'gallery'])>
                        <button type="button" class="modal-close" x-on:click="modal = null; zoom = null" aria-label="{{ __('Close') }}">&times;</button>

                        <div class="modal-body">
                            @if ($style === 'text' && $images !== [])
                                <img src="{{ $images[0]['url'] }}" class="full-image" alt="" loading="lazy">
                            @endif

                            <h1>{{ $service->name }}</h1>
                            <p class="pre-line">{{ $service->description }}</p>

                            @if ($style === 'carousel')
                                <div class="slideshow" x-data="slideshow({{ $key }}, {{ count($images) }})" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false">
                                    <div class="slideshow-frame">
                                        @foreach ($images as $image)
                                            <figure @class(['is-active' => $loop->first]) :class="{ 'is-active': current === {{ $loop->index }} }">
                                                <img src="{{ $image['url'] }}" alt="{{ $image['caption'] }}" loading="lazy">
                                                @if ($image['caption'])
                                                    <figcaption>{{ $image['caption'] }}</figcaption>
                                                @endif
                                            </figure>
                                        @endforeach
                                    </div>

                                    @if (count($images) > 1)
                                        <div class="dots">
                                            @foreach ($images as $image)
                                                <button type="button" :class="{ 'is-active': current === {{ $loop->index }} }" x-on:click="current = {{ $loop->index }}" aria-label="{{ __('Image :number', ['number' => $loop->iteration]) }}"></button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($style === 'gallery')
                                <div class="strip" x-ref="strip">
                                    @foreach ($images as $image)
                                        <button type="button" class="thumb" x-on:click="zoom = {{ $loop->index }}" aria-label="{{ $image['caption'] ?: __('Image :number', ['number' => $loop->iteration]) }}">
                                            <img src="{{ $image['url'] }}" alt="" loading="lazy">
                                        </button>
                                    @endforeach
                                </div>

                                <div class="strip-controls">
                                    <button type="button" class="button is-small" x-on:click="$refs.strip.scrollBy({ left: -$refs.strip.clientWidth, behavior: 'smooth' })">{{ __('prev') }}</button>
                                    <button type="button" class="button is-small" x-on:click="$refs.strip.scrollBy({ left: $refs.strip.clientWidth, behavior: 'smooth' })">{{ __('next') }}</button>
                                </div>
                            @endif

                            <p><a href="{{ $service->url }}" target="_blank" rel="noopener noreferrer" class="button is-small">{{ __('visit') }}</a></p>
                        </div>
                    </div>

                    @if ($style === 'gallery')
                        <div class="lightbox" x-show="zoom !== null" x-transition.opacity.duration.600ms x-on:click.self="zoom = null"
                            x-on:keydown.arrow-left.window="zoom !== null && step(-1, {{ count($images) }})" x-on:keydown.arrow-right.window="zoom !== null && step(1, {{ count($images) }})">
                            <figure>
                                @foreach ($images as $image)
                                    <div x-show="zoom === {{ $loop->index }}">
                                        <img src="{{ $image['url'] }}" alt="{{ $image['caption'] }}" loading="lazy">
                                        <figcaption>
                                            <span>{{ $image['caption'] }}</span>
                                            <small>{{ __('Image :number of :count', ['number' => $loop->iteration, 'count' => $loop->count]) }}</small>
                                        </figcaption>
                                    </div>
                                @endforeach

                                <button type="button" class="lightbox-arrow is-previous" x-on:click="step(-1, {{ count($images) }})" aria-label="{{ __('Previous image') }}"></button>
                                <button type="button" class="lightbox-arrow is-next" x-on:click="step(1, {{ count($images) }})" aria-label="{{ __('Next image') }}"></button>
                                <button type="button" class="lightbox-close" x-on:click="zoom = null" aria-label="{{ __('Close image') }}"></button>
                            </figure>
                        </div>
                    @endif
                </div>
            </template>
        @endforeach
    @endif
</div>
