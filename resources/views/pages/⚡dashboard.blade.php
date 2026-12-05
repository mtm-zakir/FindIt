<?php

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] #[Title('Dashboard')] class extends Component
{
    public string $itemFilter = 'all';

    public string $itemSearch = '';

    public function approveItem(int $itemId): void
    {
        $this->authorize('Items-Approve');

        $item = Item::query()->findOrFail($itemId);
        $item->update([
            'status' => 'published',
            'approved_at' => now(),
        ]);

        $this->dispatch('swal:success', [
            'title' => 'Approved!',
            'text' => 'Found-item report is now published.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        $totalItems = Item::query()->count();
        $lostCount = Item::query()->where('type', 'lost')->count();
        $foundCount = Item::query()->where('type', 'found')->count();
        $pendingApprovals = Item::query()->where('status', 'pending_approval')->count();
        $pendingClaims = Claim::query()->where('status', 'pending')->count();
        $recoveredCount = Item::query()->where('status', 'recovered')->count();

        $recoveryRate = $totalItems > 0 ? (int) round(($recoveredCount / $totalItems) * 100) : 0;
        $lostRate = $totalItems > 0 ? (int) round(($lostCount / $totalItems) * 100) : 0;
        $foundRate = $totalItems > 0 ? (int) round(($foundCount / $totalItems) * 100) : 0;

        $recentItems = Item::query()
            ->with(['category', 'user'])
            ->when($this->itemFilter === 'lost', fn ($q) => $q->where('type', 'lost'))
            ->when($this->itemFilter === 'found', fn ($q) => $q->where('type', 'found'))
            ->when($this->itemFilter === 'pending_approval', fn ($q) => $q->where('status', 'pending_approval'))
            ->when($this->itemSearch !== '', function ($q): void {
                $term = '%'.$this->itemSearch.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('location', 'like', $term));
            })
            ->latest()
            ->limit(6)
            ->get();

        $recentClaims = Claim::query()
            ->with(['item', 'user'])
            ->latest()
            ->limit(5)
            ->get();

        return [
            'metrics' => [
                'total_items' => $totalItems,
                'lost_count' => $lostCount,
                'found_count' => $foundCount,
                'pending_approvals' => $pendingApprovals,
                'pending_claims' => $pendingClaims,
                'recovered_count' => $recoveredCount,
                'recovery_rate' => $recoveryRate,
                'lost_rate' => $lostRate,
                'found_rate' => $foundRate,
                'total_users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'total_roles' => Role::query()->count(),
                'total_categories' => Category::query()->count(),
            ],
            'recentItems' => $recentItems,
            'recentClaims' => $recentClaims,
        ];
    }
};
?>

<div class="flex flex-1 flex-col gap-4 p-3">
    {{-- Top Welcome Banner & Quick Action Header (Template Style) --}}
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/80 bg-gradient-to-br from-white via-white to-teal-500/5 p-6 shadow-xs dark:border-zinc-700/80 dark:from-zinc-900 dark:via-zinc-900 dark:to-teal-500/10 sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 rounded-full border border-teal-500/20 bg-teal-500/10 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300">
                    <flux:icon.sparkles class="size-3.5" />
                    <span>FindIt Workspace Pulse</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white sm:text-3xl">
                    Welcome back, {{ auth()->user()->name }}
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Here's a live overview of lost &amp; found reports, pending approvals, claims, and system access.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-zinc-600 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300">
                    <flux:icon.calendar class="size-3.5 text-teal-600 dark:text-teal-400" />
                    <span>{{ now()->format('l, M d, Y') }}</span>
                </div>

                @can('Items-Report-Lost')
                    <a
                        href="{{ route('items.report-lost') }}"
                        wire:navigate
                        class="btn-gradient-danger inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold"
                    >
                        <flux:icon.magnifying-glass class="size-3.5" />
                        <span>Report Lost</span>
                    </a>
                @endcan

                @can('Items-Report-Found')
                    <a
                        href="{{ route('items.report-found') }}"
                        wire:navigate
                        class="global-button inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold"
                    >
                        <flux:icon.plus class="size-3.5" />
                        <span>Report Found</span>
                    </a>
                @endcan

                @can('Users-Create')
                    <a
                        href="{{ route('users.create') }}"
                        wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-md border border-zinc-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-zinc-800 shadow-2xs transition hover:bg-zinc-50"
                    >
                        <flux:icon.user-plus class="size-3.5 text-zinc-600" />
                        <span>New User</span>
                    </a>
                @endcan

                @can('Roles-Create')
                    <a
                        href="{{ route('roles.create') }}"
                        wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-md border border-zinc-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-zinc-800 shadow-2xs transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        <flux:icon.shield-check class="size-3.5 text-zinc-500 dark:text-zinc-400" />
                        <span>New Role</span>
                    </a>
                @endcan
            </div>
        </div>
    </div>

    {{-- 4 Key Metric Cards (KPIs) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Lost Reports --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs transition-all hover:shadow-md dark:border-zinc-700/80 dark:bg-zinc-900">
            <div class="flex items-center justify-between pb-2">
                <span class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Lost Reports</span>
                <div class="flex size-9 items-center justify-center rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400">
                    <flux:icon.magnifying-glass class="size-4.5" />
                </div>
            </div>
            <div class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $metrics['lost_count'] }}
                <span class="text-xs font-normal text-zinc-500">/ {{ $metrics['total_items'] }} total</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                <span>Reported missing</span>
                <span class="font-medium text-rose-600 dark:text-rose-400">{{ $metrics['lost_rate'] }}% share</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div class="h-full rounded-full bg-rose-500 transition-all duration-500" style="width: {{ $metrics['lost_rate'] }}%"></div>
            </div>
        </div>

        {{-- Found Reports --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs transition-all hover:shadow-md dark:border-zinc-700/80 dark:bg-zinc-900">
            <div class="flex items-center justify-between pb-2">
                <span class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Found Reports</span>
                <div class="flex size-9 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <flux:icon.check-circle class="size-4.5" />
                </div>
            </div>
            <div class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $metrics['found_count'] }}
                <span class="text-xs font-normal text-zinc-500">/ {{ $metrics['total_items'] }} total</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                <span>Reported found</span>
                <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ $metrics['found_rate'] }}% share</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-500" style="width: {{ $metrics['found_rate'] }}%"></div>
            </div>
        </div>

        {{-- Pending Approvals & Claims --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs transition-all hover:shadow-md dark:border-zinc-700/80 dark:bg-zinc-900">
            <div class="flex items-center justify-between pb-2">
                <span class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Pending Queue</span>
                <div class="flex size-9 items-center justify-center rounded-lg {{ ($metrics['pending_approvals'] + $metrics['pending_claims']) > 0 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-zinc-500/10 text-zinc-500' }}">
                    <flux:icon.clock class="size-4.5" />
                </div>
            </div>
            <div class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $metrics['pending_approvals'] + $metrics['pending_claims'] }}
                <span class="text-xs font-normal text-zinc-500">awaiting review</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                <span>{{ $metrics['pending_approvals'] }} approvals</span>
                <span class="font-medium text-amber-600 dark:text-amber-400">{{ $metrics['pending_claims'] }} claims</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div class="h-full rounded-full bg-amber-500 transition-all duration-500" style="width: {{ min(100, ($metrics['pending_approvals'] + $metrics['pending_claims']) * 20) }}%"></div>
            </div>
        </div>

        {{-- Recovered Items --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs transition-all hover:shadow-md dark:border-zinc-700/80 dark:bg-zinc-900">
            <div class="flex items-center justify-between pb-2">
                <span class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Recovered Rate</span>
                <div class="flex size-9 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                    <flux:icon.arrow-trending-up class="size-4.5" />
                </div>
            </div>
            <div class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $metrics['recovery_rate'] }}%
                <span class="text-xs font-normal text-zinc-500">({{ $metrics['recovered_count'] }} items)</span>
            </div>
            <div class="mt-2 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                <span>Verified returns</span>
                <span class="font-medium text-indigo-600 dark:text-indigo-400">{{ $metrics['total_categories'] }} categories</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div class="h-full rounded-full bg-indigo-500 transition-all duration-500" style="width: {{ $metrics['recovery_rate'] }}%"></div>
            </div>
        </div>
    </div>

    {{-- Admin System Stats (.cookieCard colored row) --}}
    @if (auth()->user()->can('Users-Page') || auth()->user()->can('Roles-Page'))
        <div class="grid w-full grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('users.index') }}" wire:navigate class="cookieCard cookieCard--blue">
                <div class="cookieHeading">
                    <flux:icon.users class="mr-2 size-4" />
                    Total Users
                </div>
                <div class="cookieDescription">Registered accounts in FindIt.</div>
                <span class="card-value">{{ $metrics['total_users'] }}</span>
            </a>

            <a href="{{ route('users.index') }}" wire:navigate class="cookieCard cookieCard--green">
                <div class="cookieHeading">
                    <flux:icon.check-badge class="mr-2 size-4" />
                    Active Users
                </div>
                <div class="cookieDescription">Enabled user accounts.</div>
                <span class="card-value">{{ $metrics['active_users'] }}</span>
            </a>

            <a href="{{ route('roles.index') }}" wire:navigate class="cookieCard cookieCard--pink">
                <div class="cookieHeading">
                    <flux:icon.shield-check class="mr-2 size-4" />
                    System Roles
                </div>
                <div class="cookieDescription">Access control roles configured.</div>
                <span class="card-value">{{ $metrics['total_roles'] }}</span>
            </a>

            <a href="{{ route('categories.index') }}" wire:navigate class="cookieCard cookieCard--teal">
                <div class="cookieHeading">
                    <flux:icon.tag class="mr-2 size-4" />
                    Item Categories
                </div>
                <div class="cookieDescription">Active Lost &amp; Found categories.</div>
                <span class="card-value">{{ $metrics['total_categories'] }}</span>
            </a>
        </div>
    @endif

    {{-- Main 2-Column Content Grid --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Column: Recent Lost & Found Reports --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs dark:border-zinc-700/80 dark:bg-zinc-900 lg:col-span-7 xl:col-span-8 space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-white">Recent Lost &amp; Found Reports</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Latest submissions and moderation queue.</p>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach (['all' => 'All', 'lost' => 'Lost', 'found' => 'Found', 'pending_approval' => 'Pending'] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('itemFilter', '{{ $key }}')"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $itemFilter === $key ? 'bg-[#020F22] text-white dark:bg-teal-500 dark:text-zinc-950' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="itemSearch"
                    placeholder="Search by Title or Location..."
                    class="w-full rounded-md border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                />
            </div>

            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($recentItems as $item)
                    <div wire:key="dash-item-{{ $item->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->type === 'lost' ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $item->type }}
                                </span>
                                <span class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $item->title }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ $item->category?->name ?? 'General' }}</span>
                                <span>• {{ $item->location }}</span>
                                <span>• {{ $item->date_occurred->format('M d, Y') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $item->statusLabel() }}
                            </span>

                            @if ($item->status === 'pending_approval')
                                @can('Items-Approve')
                                    <button
                                        type="button"
                                        wire:click="approveItem({{ $item->id }})"
                                        class="global-button px-2.5 py-1 text-[11px]"
                                    >
                                        Approve
                                    </button>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">No item reports found.</p>
                @endforelse
            </div>
        </div>

        {{-- Right Column: Recent Claims --}}
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs dark:border-zinc-700/80 dark:bg-zinc-900 lg:col-span-5 xl:col-span-4 space-y-4">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-white">Recent Ownership Claims</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Claim references and verification status.</p>
            </div>

            <div class="space-y-3">
                @forelse ($recentClaims as $claim)
                    <div wire:key="dash-claim-{{ $claim->id }}" class="rounded-lg border border-zinc-200/70 bg-zinc-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#020F22] dark:text-teal-400">{{ $claim->claim_reference }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : ($claim->status === 'rejected' ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400') }}">
                                {{ $claim->status }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-zinc-900 dark:text-white line-clamp-1">{{ $claim->item?->title ?? 'Item' }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">Claimant: {{ $claim->user?->name ?? 'User' }}</p>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">No claims submitted yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
