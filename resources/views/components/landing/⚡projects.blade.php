<?php

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function projects(): Collection
    {
        return Project::published()->ordered()->get();
    }
}; ?>

<div class="carousel" x-data="carousel" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false" x-on:focusin="paused = true" x-on:focusout="paused = false">
    <div class="slides">
        @forelse ($this->projects as $project)
            <div wire:key="project-{{ $project->id }}" @class(['slide', 'is-active' => $loop->first]) :class="classes({{ $loop->index }})">
                @if ($project->image)
                    <img src="{{ $project->imageUrl() }}" class="slide-image" alt="">
                @endif
                <h2 class="slide-title">{{ $project->name }}</h2>
                <p>{{ Str::limit($project->description, 200) }}</p>
                <p><button type="button" class="button is-small" x-on:click="modal = {{ $project->id }}">{{ __('read more') }}</button></p>

                @php($shots = $project->gallery())

                <template x-teleport="body">
                    <div class="modal" x-data="popup" x-cloak x-show="modal === {{ $project->id }}" x-transition.opacity.duration.300ms
                        x-on:click.self="modal = null" x-on:keydown.escape.window="modal === {{ $project->id }} && (zoom === null ? modal = null : zoom = null)"
                        role="dialog" aria-modal="true" aria-label="{{ $project->name }}">
                        <div class="modal-dialog is-wide" x-trap.noscroll="modal === {{ $project->id }} && zoom === null">
                            <button type="button" class="modal-close" x-on:click="modal = null; zoom = null" aria-label="{{ __('Close') }}">&times;</button>
                            <div class="modal-body is-scrolling">
                                <h1>{{ $project->name }}</h1>
                                <p class="pre-line">{{ $project->description }}</p>

                                @if ($shots !== [])
                                    <div class="shots">
                                        @foreach ($shots as $shot)
                                            <button type="button" class="shot" x-on:click="zoom = {{ $loop->index }}" aria-label="{{ __('Enlarge: :caption', ['caption' => $shot['caption'] ?: $project->name.' '.$loop->iteration]) }}">
                                                <img src="{{ $shot['url'] }}" alt="{{ trim($project->name.' '.$shot['caption']) }}" loading="lazy">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($project->url || $project->repo_url)
                                    <p>
                                        @if ($project->url)
                                            <a href="{{ $project->url }}" target="_blank" rel="noopener noreferrer" class="button is-small">{{ __('visit') }}</a>
                                        @endif
                                        @if ($project->repo_url)
                                            <a href="{{ $project->repo_url }}" target="_blank" rel="noopener noreferrer" class="button is-small is-icon" aria-label="{{ __('Source code on GitHub') }}" title="{{ __('Source code on GitHub') }}">
                                                <svg viewBox="0 0 16 16" width="1.4em" height="1.4em" fill="currentColor" aria-hidden="true"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/></svg>
                                            </a>
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </div>

                        @if ($shots !== [])
                            <div class="lightbox is-wide" x-cloak x-show="zoom !== null" x-transition.opacity.duration.300ms x-trap="zoom !== null" x-on:click.self="zoom = null"
                                x-on:keydown.arrow-left.window="zoom !== null && step(-1, {{ count($shots) }})" x-on:keydown.arrow-right.window="zoom !== null && step(1, {{ count($shots) }})"
                                role="dialog" aria-modal="true" aria-label="{{ $project->name }}">
                                <figure>
                                    @foreach ($shots as $shot)
                                        <div x-show="zoom === {{ $loop->index }}">
                                            <img src="{{ $shot['url'] }}" alt="{{ trim($project->name.' '.$shot['caption']) }}" loading="lazy">
                                            <figcaption>
                                                <span>{{ $shot['caption'] }}</span>
                                                <small>{{ __('Image :number of :count', ['number' => $loop->iteration, 'count' => $loop->count]) }}</small>
                                            </figcaption>
                                        </div>
                                    @endforeach

                                    @if (count($shots) > 1)
                                        <button type="button" class="lightbox-arrow is-previous" x-on:click="step(-1, {{ count($shots) }})" aria-label="{{ __('Previous image') }}"></button>
                                        <button type="button" class="lightbox-arrow is-next" x-on:click="step(1, {{ count($shots) }})" aria-label="{{ __('Next image') }}"></button>
                                    @endif
                                    <button type="button" class="lightbox-close" x-on:click="zoom = null" aria-label="{{ __('Close image') }}"></button>
                                </figure>
                            </div>
                        @endif
                    </div>
                </template>
            </div>
        @empty
            <div class="slide is-active">
                <h2 class="slide-title">{{ __('Projects') }}</h2>
                <p>{{ __('Projects are coming soon.') }}</p>
            </div>
        @endforelse
    </div>

    @if ($this->projects->count() > 1)
        <button type="button" class="arrow is-previous" x-on:click="move(-1)" aria-label="{{ __('Previous project') }}"></button>
        <button type="button" class="arrow is-next" x-on:click="move(1)" aria-label="{{ __('Next project') }}"></button>

        <div class="indicators">
            @foreach ($this->projects as $project)
                <button type="button" wire:key="indicator-{{ $project->id }}" @class(['is-active' => $loop->first]) :class="{ 'is-active': current === {{ $loop->index }} }" x-on:click="show({{ $loop->index }})">{{ $project->name }}</button>
            @endforeach
        </div>
    @endif
</div>
