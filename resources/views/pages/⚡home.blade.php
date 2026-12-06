<?php

use App\Models\Category;
use App\Models\Item;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.public')] #[Title('FindIt — Public Lost and Found Management System for Sri Lanka')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $location = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedLocation(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'type', 'category', 'location']);
        $this->resetPage();
    }

    public function with(): array
    {
        $items = Item::query()
            ->with(['category', 'user'])
            ->publiclyVisible()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('location', 'like', $term);

                    if (auth()->check()) {
                        $sub->orWhere('description', 'like', $term);
                    }
                });
            })
            ->when($this->type !== '', fn ($query) => $query->where('type', $this->type))
            ->when($this->category !== '', fn ($query) => $query->where('category_id', $this->category))
            ->when($this->location !== '', fn ($query) => $query->where('location', 'like', '%'.$this->location.'%'))
            ->latest('date_occurred')
            ->paginate(9);

        return [
            'items' => $items,
            'latestItems' => Item::query()
                ->with('category')
                ->publiclyVisible()
                ->latest('date_occurred')
                ->latest('id')
                ->limit(7)
                ->get(),
            'categories' => \Illuminate\Support\Facades\Cache::remember('findit.categories.map', 300, fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all()),
            'stats' => \Illuminate\Support\Facades\Cache::remember('findit.home_stats', 60, function (): array {
                $agg = Item::query()
                    ->selectRaw("
                        SUM(CASE WHEN status IN ('published', 'claim_pending', 'recovered') AND type = 'lost' THEN 1 ELSE 0 END) as lost_count,
                        SUM(CASE WHEN status IN ('published', 'claim_pending', 'recovered') AND type = 'found' THEN 1 ELSE 0 END) as found_count,
                        SUM(CASE WHEN status = 'recovered' THEN 1 ELSE 0 END) as recovered_count
                    ")
                    ->first();

                return [
                    'lost_count' => (int) ($agg->lost_count ?? 0),
                    'found_count' => (int) ($agg->found_count ?? 0),
                    'recovered_count' => (int) ($agg->recovered_count ?? 0),
                ];
            }),
        ];
    }
};
?>

<div class="relative min-h-screen flex flex-col bg-slate-50 text-slate-900 overflow-x-clip">

    {{-- Top Public Navigation (Pinned Glass Blurred Bar) --}}
    <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/75 backdrop-blur-xl shadow-2xs">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center" wire:navigate>
                <img
                    src="{{ asset(\App\Models\SystemSetting::getValue('logo_wide_path', 'images/logo-wide.png')) }}"
                    alt="{{ \App\Models\SystemSetting::getValue('system_name', 'FindIt') }}"
                    class="h-11 w-auto object-contain"
                />
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600 dark:text-zinc-300">
                <a href="#browse-items" class="hover:text-[#020F22] dark:hover:text-white transition">Browse Listings</a>
                <a href="#how-it-works" class="hover:text-[#020F22] dark:hover:text-white transition">How It Works</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            class="global-button inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold sm:text-sm"
                        >
                            <span>Admin Panel</span>
                        </a>
                    @else
                        <a
                            href="{{ route('portal.dashboard') }}"
                            wire:navigate
                            class="global-button inline-flex h-[42px] items-center gap-1.5 px-2.5 text-xs font-semibold sm:px-4 sm:text-sm"
                        >
                            <span>Dashboard</span>
                        </a>

                        @php $homeUnread = \App\Services\NotificationService::summaryFor(auth()->user())['unread_count']; @endphp
                        <flux:dropdown position="bottom" align="end">
                            <button
                                type="button"
                                class="flex h-[42px] items-center gap-2 rounded-lg border border-zinc-200/80 bg-white px-2 py-1 text-left shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80"
                            >
                                <flux:avatar
                                    :src="auth()->user()->avatarUrl()"
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                    size="sm"
                                />
                                <div class="hidden min-w-0 flex-col sm:flex">
                                    <span class="max-w-[120px] truncate text-xs font-bold text-zinc-900">{{ auth()->user()->name }}</span>
                                    <span class="text-[10px] font-medium text-[#047857]">Member Account</span>
                                </div>
                                <flux:icon.chevron-down class="size-3.5 text-zinc-400" />
                            </button>

                            <flux:menu>
                                <flux:menu.item :href="route('portal.dashboard')" icon="home" wire:navigate>Dashboard</flux:menu.item>
                                <flux:menu.item :href="route('portal.reports')" icon="archive-box" wire:navigate>My Reports</flux:menu.item>
                                <flux:menu.item :href="route('portal.claims')" icon="document-check" wire:navigate>My Claims</flux:menu.item>
                                <flux:menu.item :href="route('portal.notifications')" icon="bell" wire:navigate>
                                    Notifications @if($homeUnread > 0) ({{ $homeUnread }}) @endif
                                </flux:menu.item>
                                <flux:menu.item :href="route('portal.profile')" icon="user" wire:navigate>Profile</flux:menu.item>
                                <flux:menu.item :href="route('portal.security')" icon="shield-check" wire:navigate>Security</flux:menu.item>
                                <flux:menu.separator />
                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <flux:menu.item as="button" type="submit" variant="danger" icon="arrow-right-start-on-rectangle" class="menu-item-danger w-full cursor-pointer">
                                        {{ __('Log out') }}
                                    </flux:menu.item>
                                </form>
                            </flux:menu>
                        </flux:dropdown>
                    @endif
                @else
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 shadow-2xs transition hover:bg-slate-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800 sm:text-sm"
                        >
                            Log in
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="global-button inline-flex items-center px-4 py-2 text-xs font-semibold sm:text-sm"
                        >
                            Register
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="relative z-10 overflow-hidden border-b border-slate-200/70 bg-white/65 backdrop-blur-xs">
        <div
            class="pointer-events-none absolute inset-0 opacity-40 dark:opacity-20"
            style="background-image: radial-gradient(rgba(148, 163, 184, 0.25) 1px, transparent 1px); background-size: 24px 24px;"
        ></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-teal-500/20 bg-teal-500/10 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300">
                        <span class="size-2 rounded-full bg-teal-500"></span>
                        Centralized Lost &amp; Found Platform for Sri Lanka
                    </div>

                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl dark:text-white leading-tight">
                        Lost Something Valuable?
                        <span class="block text-teal-600 dark:text-teal-400">Find &amp; Recover It Safely.</span>
                    </h1>

                    <p class="max-w-2xl text-sm sm:text-base text-slate-600 dark:text-zinc-400 leading-relaxed">
                        Browse verified lost and found reports across Sri Lanka. Visitors can preview listings safely with
                        blurred thumbnails, while registered users can view full photographs, submit reports, and file ownership claims.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a
                            href="#browse-items"
                            class="global-button inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold"
                        >
                            Browse Published Items
                        </a>
                        @guest
                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    class="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-2xs transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800"
                                >
                                    Create Free Account
                                </a>
                            @endif
                        @endguest
                    </div>
                </div>

                {{-- Hero Stats Cards with Three.js 3D Animated Backdrop --}}
                <div class="lg:col-span-5 relative rounded-2xl border border-emerald-200/70 bg-gradient-to-br from-slate-900/[0.03] via-white/80 to-teal-50/80 p-4 sm:p-5 shadow-sm overflow-hidden">
                    {{-- Three.js Animated WebGL Canvas --}}
                    <div
                        id="findit-stats-three-container"
                        wire:ignore
                        data-lost="{{ $stats['lost_count'] }}"
                        data-found="{{ $stats['found_count'] }}"
                        data-recovered="{{ $stats['recovered_count'] }}"
                        class="pointer-events-none absolute inset-0 z-0"
                    ></div>

                    <div class="relative z-10 space-y-3">
                        <div class="flex items-center justify-between px-1">
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                <span class="size-2 rounded-full bg-emerald-500 animate-ping"></span>
                                Live System Pulse
                            </span>
                            <span class="rounded-full bg-white/75 px-2 py-0.5 text-[10px] font-semibold text-slate-600 backdrop-blur-md border border-slate-200/70">
                                3D Interactive
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                            <div class="relative overflow-hidden rounded-xl border border-rose-200/70 bg-rose-50/45 px-4 py-3 backdrop-blur-md shadow-2xs transition hover:bg-rose-50/60">
                                <div class="text-xs font-bold text-rose-950">Published Lost Reports</div>
                                <div class="mt-0.5 text-[11px] font-medium text-rose-800/80">Active lost belongings reported by owners</div>
                                <span class="card-value mt-1.5 block text-2xl font-extrabold text-rose-950" data-count-target="{{ $stats['lost_count'] }}">{{ $stats['lost_count'] }}</span>
                            </div>
                            <div class="relative overflow-hidden rounded-xl border border-emerald-200/70 bg-emerald-50/45 px-4 py-3 backdrop-blur-md shadow-2xs transition hover:bg-emerald-50/60">
                                <div class="text-xs font-bold text-emerald-950">Published Found Reports</div>
                                <div class="mt-0.5 text-[11px] font-medium text-emerald-800/80">Approved found items awaiting their owners</div>
                                <span class="card-value mt-1.5 block text-2xl font-extrabold text-emerald-950" data-count-target="{{ $stats['found_count'] }}">{{ $stats['found_count'] }}</span>
                            </div>
                            <div class="relative overflow-hidden rounded-xl border border-sky-200/70 bg-sky-50/45 px-4 py-3 backdrop-blur-md shadow-2xs transition hover:bg-sky-50/60">
                                <div class="text-xs font-bold text-sky-950">Items Recovered</div>
                                <div class="mt-0.5 text-[11px] font-medium text-sky-800/80">Successfully verified &amp; returned</div>
                                <span class="card-value mt-1.5 block text-2xl font-extrabold text-sky-950" data-count-target="{{ $stats['recovered_count'] }}">{{ $stats['recovered_count'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Search, Filter & Published Listings --}}
    <main id="browse-items" class="relative z-10 mx-auto w-full max-w-7xl flex-1 px-4 py-10 sm:px-6 lg:px-8 space-y-6">
        {{-- Latest 7 Reports Auto-Marquee Carousel --}}
        @if ($latestItems->isNotEmpty() && $search === '' && $type === '' && $category === '' && $location === '')
            <section class="rounded-2xl border border-slate-200/80 bg-white/85 p-4 shadow-sm backdrop-blur-md">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#0d9488] opacity-75"></span>
                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-[#047857]"></span>
                        </span>
                        <h3 class="text-sm font-bold tracking-tight text-slate-900">Latest 7 Lost &amp; Found Reports</h3>
                    </div>
                    <span class="text-[11px] font-medium text-slate-500">Auto-scrolling showcase &middot; Hover to pause</span>
                </div>

                @if ($latestItems->count() >= 4)
                    <div class="home-marquee-wrapper py-1">
                        <div class="home-marquee-track">
                            @foreach ([$latestItems, $latestItems] as $loopPass)
                                @foreach ($loopPass as $latest)
                                    <a
                                        href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('items.show', $latest) : route('portal.items.show', $latest)) : route('login') }}"
                                        wire:navigate
                                        class="group flex w-[260px] shrink-0 flex-col overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md"
                                    >
                                        <div class="relative h-32 w-full overflow-hidden bg-gradient-to-br from-slate-100 via-emerald-50 to-teal-100">
                                            @if ($latest->image_path && auth()->check())
                                                <img
                                                    src="{{ route('items.image', $latest) }}"
                                                    alt="{{ $latest->title }}"
                                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                                />
                                            @else
                                                <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-slate-400 {{ auth()->guest() ? 'blur-xs opacity-75' : '' }}">
                                                    <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                                    </svg>
                                                    <span class="text-[11px] font-medium">{{ $latest->category?->name ?? 'Item' }}</span>
                                                </div>
                                            @endif

                                            <span class="absolute top-2 left-2 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide shadow-xs {{ $latest->type === 'lost' ? 'bg-rose-600 text-white' : 'bg-[#047857] text-white' }}">
                                                {{ ucfirst($latest->type) }}
                                            </span>
                                        </div>

                                        <div class="flex flex-1 flex-col justify-between p-3">
                                            <div>
                                                <p class="truncate text-xs font-bold text-slate-900 group-hover:text-[#047857]">{{ $latest->title }}</p>
                                                <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $latest->category?->name ?? 'General' }} &bull; {{ $latest->location }}</p>
                                            </div>
                                            <p class="mt-2 text-[10px] font-semibold text-teal-700">{{ $latest->date_occurred?->format('M d, Y') }}</p>
                                        </div>
                                    </a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="flex flex-wrap gap-4 py-1">
                        @foreach ($latestItems as $latest)
                            <a
                                href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('items.show', $latest) : route('portal.items.show', $latest)) : route('login') }}"
                                wire:navigate
                                class="group flex w-[260px] shrink-0 flex-col overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md"
                            >
                                <div class="relative h-32 w-full overflow-hidden bg-gradient-to-br from-slate-100 via-emerald-50 to-teal-100">
                                    @if ($latest->image_path && auth()->check())
                                        <img
                                            src="{{ route('items.image', $latest) }}"
                                            alt="{{ $latest->title }}"
                                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                        />
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-slate-400 {{ auth()->guest() ? 'blur-xs opacity-75' : '' }}">
                                            <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                            </svg>
                                            <span class="text-[11px] font-medium">{{ $latest->category?->name ?? 'Item' }}</span>
                                        </div>
                                    @endif

                                    <span class="absolute top-2 left-2 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide shadow-xs {{ $latest->type === 'lost' ? 'bg-rose-600 text-white' : 'bg-[#047857] text-white' }}">
                                        {{ ucfirst($latest->type) }}
                                    </span>
                                </div>

                                <div class="flex flex-1 flex-col justify-between p-3">
                                    <div>
                                        <p class="truncate text-xs font-bold text-slate-900 group-hover:text-[#047857]">{{ $latest->title }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $latest->category?->name ?? 'General' }} &bull; {{ $latest->location }}</p>
                                    </div>
                                    <p class="mt-2 text-[10px] font-semibold text-teal-700">{{ $latest->date_occurred?->format('M d, Y') }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                    Published Lost &amp; Found Listings
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-zinc-400">
                    @guest
                        Visitor preview mode: thumbnails are blurred and sensitive details are protected. Log in to view full details.
                    @else
                        Signed-in view: full descriptions and listing details are unlocked for your account.
                    @endguest
                </p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="space-y-3">
                <div class="w-full">
                    <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-zinc-400">Keyword</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by Title or Location..."
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                    />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-zinc-400">Report Type</label>
                        <select
                            wire:model.live="type"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                        >
                            <option value="">All Types</option>
                            <option value="lost">Lost Items</option>
                            <option value="found">Found Items</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-zinc-400">Category</label>
                        <select
                            wire:model.live="category"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                        >
                            <option value="">All Categories</option>
                            @foreach ($categories as $catId => $catName)
                                <option value="{{ $catId }}">{{ $catName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="mb-1 block text-xs font-semibold text-slate-600 dark:text-zinc-400">Location</label>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="location"
                                placeholder="Enter Location"
                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                            />
                        </div>
                        @if ($search !== '' || $type !== '' || $category !== '' || $location !== '')
                            <button
                                type="button"
                                wire:click="resetFilters"
                                class="rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                            >
                                Reset
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Item Cards Grid --}}
        @if ($items->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-semibold text-slate-700 dark:text-zinc-300">No published items match your current filters.</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Try clearing your search or selecting a different category.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <a
                        wire:key="public-item-{{ $item->id }}"
                        href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('items.show', $item) : route('portal.items.show', $item)) : route('login') }}"
                        wire:navigate
                        class="group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        {{-- Thumbnail Area (Blurred for Guests) --}}
                        <div class="relative h-44 w-full overflow-hidden bg-gradient-to-br from-slate-200 via-slate-100 to-teal-100">
                            @if ($item->image_path && auth()->check())
                                <img
                                    src="{{ route('items.image', $item) }}"
                                    alt="{{ $item->title }}"
                                    class="h-full w-full object-cover"
                                />
                            @else
                                <div class="absolute inset-0 flex items-center justify-center {{ auth()->guest() ? 'blur-md scale-110 opacity-75' : '' }}">
                                    <div class="flex flex-col items-center gap-2 text-slate-500">
                                        <svg class="size-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                        </svg>
                                        <span class="text-xs font-medium">{{ $item->category?->name ?? 'Item' }} Photo</span>
                                    </div>
                                </div>
                            @endif

                            {{-- Type & Status Badges --}}
                            <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide shadow-xs {{ $item->type === 'lost' ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' }}">
                                    {{ ucfirst($item->type) }}
                                </span>
                                <span class="rounded-full bg-white/90 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800 shadow-xs dark:bg-zinc-950/90 dark:text-zinc-200">
                                    {{ $item->statusLabel() }}
                                </span>
                            </div>

                            @guest
                                <div class="absolute inset-0 flex flex-col items-center justify-center bg-slate-950/35 px-4 text-center backdrop-blur-[2px]">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-slate-900 shadow">
                                        <svg class="size-3.5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                        </svg>
                                        Log in to view full photo
                                    </span>
                                </div>
                            @endguest
                        </div>

                        {{-- Card Body --}}
                        <div class="flex flex-1 flex-col justify-between p-4 space-y-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-zinc-400">
                                    <span class="font-semibold text-teal-700 dark:text-teal-400">{{ $item->category?->name ?? 'General' }}</span>
                                    <span>{{ $item->date_occurred->format('M d, Y') }}</span>
                                </div>

                                <h3 class="text-base font-bold text-slate-900 dark:text-white line-clamp-1">
                                    {{ $item->title }}
                                </h3>

                                <p class="text-xs font-medium text-slate-600 dark:text-zinc-300 flex items-center gap-1">
                                    <svg class="size-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                    </svg>
                                    {{ $item->location }}
                                </p>

                                @auth
                                    <p class="pt-1 text-xs text-slate-600 dark:text-zinc-400 line-clamp-2">
                                        {{ $item->description }}
                                    </p>
                                @else
                                    <p class="pt-1 text-xs italic text-slate-400 dark:text-zinc-500">
                                        Full description and identifying details are hidden for visitor privacy.
                                    </p>
                                @endauth
                            </div>

                            <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between">
                                @auth
                                    <span class="text-[11px] text-slate-500 dark:text-zinc-400">
                                        Reported by {{ $item->user?->name ?? 'Member' }}
                                    </span>
                                    <span class="text-xs font-semibold text-[#020F22] group-hover:text-[#047857] group-hover:underline dark:text-teal-400">
                                        View Full Details →
                                    </span>
                                @else
                                    <span class="w-full text-center rounded-md bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-800 transition group-hover:bg-slate-200 dark:bg-zinc-800 dark:text-zinc-100 dark:group-hover:bg-zinc-700">
                                        Log in to View Full Details
                                    </span>
                                @endauth
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $items->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </main>

    {{-- How It Works Section --}}
    <section id="how-it-works" class="relative z-10 border-t border-slate-200 bg-white/75 py-12 backdrop-blur-md">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 text-center">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">How FindIt Works</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-zinc-400">
                    Structured reporting, privacy-first browsing, and admin-verified claims.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#020F22] text-xs font-bold text-white dark:bg-teal-500 dark:text-zinc-950">1</span>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 dark:text-white">Browse &amp; Search Safely</h3>
                    <p class="mt-1 text-xs text-slate-600 dark:text-zinc-400">
                        Visitors can search published items by keyword, category, and Sri Lankan location with blurred thumbnails protecting sensitive clues.
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#020F22] text-xs font-bold text-white dark:bg-teal-500 dark:text-zinc-950">2</span>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 dark:text-white">Report Lost or Found Items</h3>
                    <p class="mt-1 text-xs text-slate-600 dark:text-zinc-400">
                        Registered users submit structured lost or found reports. Found-item reports undergo admin approval before public listing.
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#020F22] text-xs font-bold text-white dark:bg-teal-500 dark:text-zinc-950">3</span>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 dark:text-white">Verify &amp; Recover</h3>
                    <p class="mt-1 text-xs text-slate-600 dark:text-zinc-400">
                        Owners submit ownership claims with a unique reference number. Admins review evidence and update status to Recovered.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Pinned Glass Blurred Bottom Footer --}}
    <footer class="sticky bottom-0 z-40 border-t border-slate-200/70 bg-white/80 py-1.5 backdrop-blur-xl shadow-[0_-2px_10px_rgba(0,0,0,0.04)]">
        <div class="mx-auto flex max-w-7xl items-center justify-center px-4 text-[11px] text-slate-600 sm:px-6 lg:px-8">
            <span class="font-medium text-center">
                &copy; {{ date('Y') }} <strong class="text-slate-800">{{ \App\Models\SystemSetting::getValue('system_name', 'FindIt') }}</strong> — {{ \App\Models\SystemSetting::getValue('footer_text', 'Public Lost and Found Management System for Sri Lanka.') }}
            </span>
        </div>
    </footer>
</div>

<script type="module">
    function initFindItThreeStats() {
        const container = document.getElementById('findit-stats-three-container');
        if (!container || container.dataset.threeInitialized === '1') {
            return;
        }
        container.dataset.threeInitialized = '1';

        // Smooth count-up animation for stat values
        document.querySelectorAll('[data-count-target]').forEach((el) => {
            const target = parseInt(el.getAttribute('data-count-target') || '0', 10);
            if (isNaN(target) || target <= 0) return;
            const duration = 900;
            const start = performance.now();
            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.round(eased * target).toString();
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });

        import('https://unpkg.com/three@0.160.0/build/three.module.js')
            .then((THREE) => {
                if (!document.body.contains(container)) return;

                const width = container.clientWidth || 420;
                const height = container.clientHeight || 360;

                let renderer;
                try {
                    renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
                } catch (e) {
                    return;
                }

                renderer.setSize(width, height);
                renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
                container.innerHTML = '';
                container.appendChild(renderer.domElement);

                const scene = new THREE.Scene();
                const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 100);
                camera.position.set(0, 0.4, 7.5);

                const ambientLight = new THREE.AmbientLight(0xffffff, 1.1);
                scene.add(ambientLight);

                const dirLight = new THREE.DirectionalLight(0xffffff, 1.4);
                dirLight.position.set(5, 6, 5);
                scene.add(dirLight);

                // 3D floating geometric nodes representing Lost (rose), Found (emerald), Recovered (blue)
                const group = new THREE.Group();
                scene.add(group);

                const shapes = [
                    { geo: new THREE.IcosahedronGeometry(0.85, 0), color: 0xf43f5e, pos: [-2.1, 1.2, -0.5] },
                    { geo: new THREE.OctahedronGeometry(0.9, 0), color: 0x10b981, pos: [2.2, 0.1, -0.3] },
                    { geo: new THREE.TorusKnotGeometry(0.65, 0.2, 64, 12), color: 0x3b82f6, pos: [-1.5, -1.3, 0.2] },
                    { geo: new THREE.DodecahedronGeometry(0.55, 0), color: 0x14b8a6, pos: [1.8, 1.4, -1.2] },
                ];

                const meshes = shapes.map((cfg, idx) => {
                    const mat = new THREE.MeshStandardMaterial({
                        color: cfg.color,
                        roughness: 0.25,
                        metalness: 0.15,
                        transparent: true,
                        opacity: 0.55,
                        wireframe: idx % 2 === 1,
                    });
                    const mesh = new THREE.Mesh(cfg.geo, mat);
                    mesh.position.set(...cfg.pos);
                    mesh.userData = { baseY: cfg.pos[1], speed: 0.6 + idx * 0.2, offset: idx * 1.4 };
                    group.add(mesh);
                    return mesh;
                });

                // Particle field
                const particleCount = 70;
                const positions = new Float32Array(particleCount * 3);
                for (let i = 0; i < particleCount; i++) {
                    positions[i * 3] = (Math.random() - 0.5) * 10;
                    positions[i * 3 + 1] = (Math.random() - 0.5) * 7;
                    positions[i * 3 + 2] = (Math.random() - 0.5) * 4 - 1;
                }
                const particleGeo = new THREE.BufferGeometry();
                particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                const particleMat = new THREE.PointsMaterial({
                    color: 0x0f766e,
                    size: 0.08,
                    transparent: true,
                    opacity: 0.7,
                });
                const particles = new THREE.Points(particleGeo, particleMat);
                scene.add(particles);

                let mouseX = 0;
                let mouseY = 0;
                const parentCard = container.parentElement;
                const onMouseMove = (e) => {
                    const rect = parentCard.getBoundingClientRect();
                    mouseX = ((e.clientX - rect.left) / rect.width - 0.5) * 0.8;
                    mouseY = ((e.clientY - rect.top) / rect.height - 0.5) * 0.5;
                };
                parentCard?.addEventListener('mousemove', onMouseMove);

                const onResize = () => {
                    if (!document.body.contains(container)) return;
                    const w = container.clientWidth || 420;
                    const h = container.clientHeight || 360;
                    camera.aspect = w / h;
                    camera.updateProjectionMatrix();
                    renderer.setSize(w, h);
                };
                window.addEventListener('resize', onResize);

                const clock = new THREE.Clock();
                let animId;
                const animate = () => {
                    if (!document.body.contains(container)) {
                        cancelAnimationFrame(animId);
                        renderer.dispose();
                        window.removeEventListener('resize', onResize);
                        parentCard?.removeEventListener('mousemove', onMouseMove);
                        return;
                    }
                    animId = requestAnimationFrame(animate);
                    const t = clock.getElapsedTime();

                    meshes.forEach((m) => {
                        m.rotation.x += 0.005;
                        m.rotation.y += 0.008;
                        m.position.y = m.userData.baseY + Math.sin(t * m.userData.speed + m.userData.offset) * 0.22;
                    });

                    particles.rotation.y = t * 0.04;
                    group.rotation.y += (mouseX - group.rotation.y) * 0.05;
                    group.rotation.x += (mouseY - group.rotation.x) * 0.05;

                    renderer.render(scene, camera);
                };
                animate();
            })
            .catch(() => {});
    }

    document.addEventListener('DOMContentLoaded', initFindItThreeStats);
    document.addEventListener('livewire:navigated', initFindItThreeStats);
</script>
