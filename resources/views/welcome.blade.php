<x-layouts::public>
    <div x-data="landing" x-on:scroll.window.passive="onScroll" x-on:wheel.window.passive="interrupt" x-on:touchstart.window.passive="interrupt">
        @foreach (['intro' => 'bg5', 'projects' => 'bg6', 'services' => 'bg2'] as $section => $image)
            <div @class(['backdrop', 'is-current' => $loop->first]) :class="{ 'is-current': background === '{{ $section }}' }" style="background-image: url('{{ asset("images/landing/{$image}.jpg") }}')" aria-hidden="true"></div>
        @endforeach
        <div class="backdrop-overlay" aria-hidden="true"></div>

        <div class="page" :class="{ 'is-dimmed': modal !== null }">
            <header class="sidebar">
                <div class="logo">
                    <a href="#intro" x-on:click.prevent="go('intro')">{{ config('app.name') }}</a>
                </div>

                <button type="button" class="menu-toggle" :class="{ 'is-open': menuOpen }" x-on:click="menuOpen = ! menuOpen" :aria-expanded="menuOpen" aria-label="{{ __('Menu') }}">
                    <span class="fa-solid fa-table-cells-large" aria-hidden="true"></span>
                </button>

                <nav>
                    <ul class="menu" :class="{ 'is-open': menuOpen }">
                        @foreach (['projects' => __('Projects'), 'services' => __('Services')] as $section => $label)
                            <li :class="{ 'is-active': active === '{{ $section }}' }">
                                <a href="#{{ $section }}" x-on:click.prevent="go('{{ $section }}')">{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </header>

            <main class="main">
                <section id="intro" class="section">
                    <div class="content drop-in">
                        <div class="column intro">
                            <h1>{{ __('Hello.') }}</h1>
                            <p>{{ __('A home for my projects, services and apps.') }}</p>
                            <p><a href="#projects" class="button is-large" x-on:click.prevent="go('projects')">{{ __('view more') }}</a></p>
                        </div>
                    </div>
                </section>

                <section id="projects" class="section is-tall">
                    <div class="content has-carousel">
                        <livewire:landing.projects />
                    </div>
                </section>

                <section id="services" class="section">
                    <div class="content is-middle" x-data="pinned" :class="{ 'is-flowing': flowing }">
                        <div class="column is-wide is-centered">
                            <h1 class="section-title">{{ __('Services') }}</h1>
                            <livewire:landing.services />
                        </div>
                    </div>
                </section>
            </main>

            <footer class="footer">
                <button type="button" class="to-top" :class="{ 'is-visible': showTop }" x-on:click="go('intro')" aria-label="{{ __('Back to top') }}">
                    <span class="fa-solid fa-chevron-up" aria-hidden="true"></span>
                </button>
            </footer>
        </div>
    </div>
</x-layouts::public>
