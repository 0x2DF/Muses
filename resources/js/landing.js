// Behaviour of the public landing page. Alpine itself is provided by Livewire.
const SCROLL_DURATION = 1500;
const SLIDE_INTERVAL = 6000;
const STATUS_INTERVAL = 30000;

const easeInOutCubic = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);

document.addEventListener('alpine:init', () => {
    window.Alpine.data('landing', () => ({
        active: 'intro',
        background: 'intro',
        menuOpen: false,
        showTop: false,
        modal: null,
        scrolling: false,
        frame: null,
        settle: null,

        init() {
            this.update();
        },

        onScroll() {
            this.showTop = window.scrollY >= window.innerHeight;
            clearTimeout(this.settle);
            this.settle = setTimeout(() => this.scrolling || this.update(), 200);
        },

        // The section covering the upper quarter of the screen is the current one.
        update() {
            const line = window.scrollY + window.innerHeight * 0.25;
            const current = [...this.$root.querySelectorAll('.section')].findLast((section) => section.offsetTop < line);

            this.activate(current?.id ?? 'intro');
        },

        activate(id) {
            this.active = id;

            // Touch devices keep the first background, as the original theme did.
            if (!window.matchMedia('(hover: none)').matches) {
                this.background = id;
            }
        },

        go(id) {
            this.menuOpen = false;
            const target = id === 'intro' ? 0 : document.getElementById(id).offsetTop;

            this.scrollTo(target, () => this.activate(id));
        },

        scrollTo(target, done) {
            cancelAnimationFrame(this.frame);
            const from = window.scrollY;
            const to = Math.min(target, document.documentElement.scrollHeight - window.innerHeight);
            const start = performance.now();
            this.scrolling = true;

            const step = (now) => {
                const progress = Math.min(1, Math.max(0, (now - start) / SCROLL_DURATION));
                window.scrollTo(0, from + (to - from) * easeInOutCubic(progress));

                if (progress < 1) {
                    this.frame = requestAnimationFrame(step);
                } else {
                    this.scrolling = false;
                    done?.();
                }
            };

            this.frame = requestAnimationFrame(step);
        },

        // The visitor taking over cancels an animated scroll.
        interrupt() {
            if (this.scrolling) {
                cancelAnimationFrame(this.frame);
                this.scrolling = false;
            }
        },
    }));

    // The services section: three views of one list, with search, status filter and live status.
    window.Alpine.data('services', (items, statusUrl) => ({
        items,
        view: 'list',
        query: '',
        only: null,
        // Categories the visitor has opened; they all start closed.
        open: {},
        selected: items[0]?.id ?? null,
        hovered: null,
        status: {},
        checkedAt: null,
        timer: null,

        init() {
            try {
                const saved = localStorage.getItem('muses.services.view');
                this.view = ['list', 'web', 'board'].includes(saved) ? saved : this.view;
                this.$watch('view', (view) => localStorage.setItem('muses.services.view', view));
            } catch {
                // Private browsing may refuse storage; the view simply is not remembered.
            }

            ['query', 'only', 'status'].forEach((property) => this.$watch(property, () => this.settle()));
            this.refresh();
            this.timer = setInterval(() => document.hidden || this.refresh(), STATUS_INTERVAL);
        },

        destroy() {
            clearInterval(this.timer);
        },

        async refresh() {
            try {
                const response = await fetch(statusUrl, { headers: { Accept: 'application/json' } });

                if (response.ok) {
                    this.status = await response.json();
                    this.checkedAt = new Date();
                }
            } catch {
                // Offline or interrupted: keep showing the last known status.
            }
        },

        visible(id) {
            const item = this.items.find((candidate) => candidate.id === id);
            const query = this.query.trim().toLowerCase();
            const online = this.status[id]?.online;

            return (
                (query === '' || `${item.name} ${item.description}`.toLowerCase().includes(query)) &&
                (this.only === null || (this.only === 'on' ? online === true : online === false))
            );
        },

        visibleIds() {
            return this.items.filter((item) => this.visible(item.id)).map((item) => item.id);
        },

        searching() {
            return this.query.trim() !== '' || this.only !== null;
        },

        // While searching or filtering, every category with a match stays open so nothing is hidden away.
        isOpen(group) {
            return this.searching() || this.open[group] === true;
        },

        toggle(group) {
            this.open[group] = ! this.open[group];
        },

        // How many of a category's services match the search and filter.
        groupCount(group) {
            return this.items.filter((item) => item.group === group && this.visible(item.id)).length;
        },

        count(kind) {
            return this.items.filter((item) => this.status[item.id]?.online === (kind === 'on') && this.status[item.id] !== undefined).length;
        },

        dot(id) {
            const status = this.status[id];

            return status === undefined ? '' : status.online ? 'is-online' : 'is-offline';
        },

        // The web view's cards belong to their node, so they show and hide with the pointer, without delay.
        show(id) {
            this.hovered = id;
        },

        hide() {
            this.hovered = null;
        },

        // How the server in the middle is doing, going by the services it runs.
        hubState() {
            const online = this.count('on');
            const known = online + this.count('off');

            if (known === 0) {
                return '';
            }

            return online === this.items.length ? 'is-online' : online === 0 ? 'is-offline' : 'is-partial';
        },

        hubLabel() {
            const online = this.count('on');

            return this.checkedAt === null ? 'Checking…' : `${online} of ${this.items.length} online`;
        },

        checkedLabel() {
            return this.checkedAt === null ? '' : `Checked ${this.checkedAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`;
        },

        // Classes of a node in the web view.
        node(id) {
            return [this.dot(id), this.hovered === id ? 'is-selected' : '', this.visible(id) ? '' : 'is-muted'].join(' ');
        },

        label(id) {
            const status = this.status[id];

            return status === undefined ? 'Checking…' : status.online ? `Online · ${status.ms} ms` : 'Offline';
        },

        short(id) {
            const status = this.status[id];

            return status === undefined ? '' : status.online ? `${status.ms} ms` : 'down';
        },

        // Keeps the selected service among those shown.
        settle() {
            const ids = this.visibleIds();

            if (! ids.includes(this.selected)) {
                this.selected = ids[0] ?? null;
            }
        },

        move(by) {
            const ids = this.visibleIds().filter((id) => this.isOpen(this.items.find((item) => item.id === id).group));
            const next = ids[Math.min(ids.length - 1, Math.max(0, ids.indexOf(this.selected) + by))];

            this.selected = next;
            this.$refs.list.querySelector(`[data-id="${next}"]`)?.scrollIntoView({ block: 'nearest' });
        },
    }));

    // A service popup; `zoom` is the gallery image shown enlarged, if any.
    window.Alpine.data('popup', () => ({
        zoom: null,

        step(by, count) {
            this.zoom = (this.zoom + by + count) % count;
        },
    }));

    window.Alpine.data('slideshow', (key, count) => ({
        current: 0,
        paused: false,
        timer: null,

        init() {
            this.timer = setInterval(() => {
                if (this.modal === key && ! this.paused) {
                    this.current = (this.current + 1) % count;
                }
            }, 3000);
        },

        destroy() {
            clearInterval(this.timer);
        },
    }));

    window.Alpine.data('carousel', () => ({
        current: 0,
        previous: null,
        direction: null,
        paused: false,
        timer: null,

        init() {
            this.timer = setInterval(() => this.paused || this.modal !== null || this.move(1), SLIDE_INTERVAL);
        },

        destroy() {
            clearInterval(this.timer);
        },

        move(step) {
            const count = this.$root.querySelectorAll('.slide').length;

            this.show((this.current + step + count) % count, step > 0 ? 'from-right' : 'from-left');
        },

        show(index, direction = index > this.current ? 'from-right' : 'from-left') {
            if (index === this.current) {
                return;
            }

            this.previous = this.current;
            this.current = index;
            this.direction = direction;
        },

        classes(index) {
            return {
                'is-active': index === this.current,
                'is-leaving': index === this.previous,
                [this.direction]: this.direction && (index === this.current || index === this.previous),
            };
        },
    }));

    // Pins a section's content near the bottom only when it fits on the screen.
    window.Alpine.data('pinned', () => ({
        flowing: false,
        observer: null,

        init() {
            const measure = () => (this.flowing = this.$root.offsetHeight > window.innerHeight * 0.8);
            this.observer = new ResizeObserver(measure);
            this.observer.observe(this.$root);
        },

        destroy() {
            this.observer.disconnect();
        },
    }));
});
