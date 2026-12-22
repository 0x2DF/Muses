<?php

use App\Models\AllowedDevice;
use App\Models\Category;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Admin')] class extends Component {
    /**
     * @return list<array{label: string, total: int, detail: string, route: string}>
     */
    #[Computed]
    public function stats(): array
    {
        return [
            [
                'label' => 'Projects',
                'total' => Project::count(),
                'detail' => Project::published()->count().' published',
                'route' => 'admin.projects.index',
            ],
            [
                'label' => 'Services',
                'total' => Service::count(),
                'detail' => Service::published()->count().' published',
                'route' => 'admin.services.index',
            ],
            [
                'label' => 'Categories',
                'total' => Category::count(),
                'detail' => Service::whereNull('category_id')->count().' services uncategorised',
                'route' => 'admin.categories.index',
            ],
            [
                'label' => 'Users',
                'total' => User::count(),
                'detail' => User::where('is_admin', true)->count().' admin',
                'route' => 'admin.users.index',
            ],
            [
                'label' => 'Devices',
                'total' => AllowedDevice::count(),
                'detail' => AllowedDevice::where('is_protected', true)->count().' built in',
                'route' => 'admin.devices.index',
            ],
        ];
    }

    /**
     * Publishing split across projects and services.
     *
     * @return array{published: int, draft: int}
     */
    #[Computed]
    public function publishing(): array
    {
        $published = Project::published()->count() + Service::published()->count();

        return ['published' => $published, 'draft' => Project::count() + Service::count() - $published];
    }

    /**
     * The latest edited projects and services, newest first.
     *
     * @return Collection<int, array{name: string, type: string, image: ?string, icon: string, published: bool, route: string, at: ?Carbon}>
     */
    #[Computed]
    public function recent(): Collection
    {
        $projects = Project::latest('updated_at')->take(5)->get()->map(fn (Project $p) => [
            'name' => $p->name, 'type' => 'Project', 'image' => $p->imageUrl(), 'icon' => 'folder',
            'published' => (bool) $p->is_published, 'route' => route('admin.projects.edit', $p), 'at' => $p->updated_at,
        ]);

        $services = Service::latest('updated_at')->take(5)->get()->map(fn (Service $s) => [
            'name' => $s->name, 'type' => 'Service', 'image' => null, 'icon' => 'squares-2x2',
            'published' => (bool) $s->is_published, 'route' => route('admin.services.edit', $s), 'at' => $s->updated_at,
        ]);

        return $projects->concat($services)->sortByDesc('at')->take(6)->values();
    }
}; ?>

<x-admin.page :title="__('Good evening, :name', ['name' => Str::before(auth()->user()->name, ' ')])" :subtitle="now()->format('l, F j').' · '.__('Here is how your site is doing.')">
    <x-slot:actions>
        <flux:button icon="globe-alt" :href="route('home')">{{ __('View site') }}</flux:button>
        <flux:button variant="primary" icon="plus" :href="route('admin.projects.create')" wire:navigate>{{ __('New project') }}</flux:button>
    </x-slot:actions>

    @php
        $tiles = [
            'Projects' => ['folder', 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400'],
            'Services' => ['squares-2x2', 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'],
            'Categories' => ['tag', 'bg-amber-500/10 text-amber-600 dark:text-amber-400'],
            'Users' => ['users', 'bg-rose-500/10 text-rose-600 dark:text-rose-400'],
            'Devices' => ['shield-check', 'bg-sky-500/10 text-sky-600 dark:text-sky-400'],
        ];
        $total = max($this->publishing['published'] + $this->publishing['draft'], 1);
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($this->stats as $stat)
            <a href="{{ route($stat['route']) }}" wire:navigate wire:key="{{ $stat['label'] }}" class="group">
                <flux:card class="h-full transition group-hover:-translate-y-0.5 group-hover:border-zinc-300 group-hover:shadow-lg dark:group-hover:border-zinc-600">
                    <div class="flex size-10 items-center justify-center rounded-xl {{ $tiles[$stat['label']][1] ?? '' }}">
                        <flux:icon :name="$tiles[$stat['label']][0] ?? 'folder'" class="size-5" />
                    </div>
                    <div class="mt-4 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-white" data-test="count-{{ Str::lower($stat['label']) }}">{{ $stat['total'] }}</div>
                    <flux:text class="text-sm">{{ $stat['label'] }}</flux:text>
                    <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">{{ $stat['detail'] }}</div>
                </flux:card>
            </a>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <flux:card class="!p-0 overflow-hidden lg:col-span-2">
            <div class="border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
                <flux:heading size="lg">{{ __('Recently updated') }}</flux:heading>
                <flux:text class="text-sm">{{ __('Latest edits to your projects and services') }}</flux:text>
            </div>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-700/60">
                @forelse ($this->recent as $item)
                    <a href="{{ $item['route'] }}" wire:navigate wire:key="recent-{{ $loop->index }}">
                        <x-admin.row>
                            <x-slot:media><x-admin.avatar :name="$item['name']" :image="$item['image']" /></x-slot:media>
                            <x-slot:title>{{ $item['name'] }}</x-slot:title>
                            <x-slot:meta>{{ $item['type'] }} · {{ $item['at']?->diffForHumans() }}</x-slot:meta>
                            <x-slot:badges>
                                <flux:badge size="sm" :color="$item['published'] ? 'green' : 'zinc'">{{ $item['published'] ? __('Published') : __('Draft') }}</flux:badge>
                            </x-slot:badges>
                            <x-slot:actions><flux:icon name="chevron-right" class="size-4 text-zinc-400" /></x-slot:actions>
                        </x-admin.row>
                    </a>
                @empty
                    <x-admin.empty :text="__('Nothing here yet.')" />
                @endforelse
            </div>
        </flux:card>

        <div class="flex flex-col gap-6">
            <flux:card>
                <flux:heading size="lg">{{ __('Publishing') }}</flux:heading>
                <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="bg-emerald-500" style="width: {{ $this->publishing['published'] / $total * 100 }}%"></div>
                    <div class="bg-amber-400" style="width: {{ $this->publishing['draft'] / $total * 100 }}%"></div>
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><span class="size-2 rounded-full bg-emerald-500"></span>{{ __('Published') }}</dt><dd class="font-medium text-zinc-900 dark:text-white">{{ $this->publishing['published'] }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><span class="size-2 rounded-full bg-amber-400"></span>{{ __('Drafts') }}</dt><dd class="font-medium text-zinc-900 dark:text-white">{{ $this->publishing['draft'] }}</dd></div>
                </dl>
            </flux:card>

            <flux:card>
                <flux:heading size="lg">{{ __('Quick add') }}</flux:heading>
                <div class="mt-4 flex flex-wrap gap-2">
                    <flux:button size="sm" icon="plus" :href="route('admin.projects.create')" wire:navigate>{{ __('Project') }}</flux:button>
                    <flux:button size="sm" icon="plus" :href="route('admin.services.create')" wire:navigate>{{ __('Service') }}</flux:button>
                    <flux:button size="sm" icon="plus" :href="route('admin.users.create')" wire:navigate>{{ __('User') }}</flux:button>
                </div>
            </flux:card>
        </div>
    </div>
</x-admin.page>
