<?php

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Services\ItemMatchingService;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] #[Title('Dashboard')] class extends Component
{
    public string $itemFilter = 'all';

    public string $itemSearch = '';

    public function mount(): void
    {
        if (! auth()->user()->isAdmin()) {
            $this->redirectRoute('portal.dashboard');

            return;
        }

        $this->authorize('Dashboard-Page');
    }

    public function approveItem(int $itemId): void
    {
        $this->authorize('Items-Approve');

        $item = Item::query()->findOrFail($itemId);
        $item->update([
            'status' => 'published',
            'approved_at' => now(),
        ]);

        NotificationService::notifyItemStatus($item, 'published');
        NotificationService::notifyMatchesForItem($item, app(ItemMatchingService::class));

        $this->dispatch('swal:success', [
            'title' => 'Approved!',
            'text' => 'Found-item report is now published.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        $itemAgg = Item::query()
            ->selectRaw("
                COUNT(*) as total_items,
                SUM(CASE WHEN type = 'lost' THEN 1 ELSE 0 END) as lost_count,
                SUM(CASE WHEN type = 'found' THEN 1 ELSE 0 END) as found_count,
                SUM(CASE WHEN status = 'pending_approval' THEN 1 ELSE 0 END) as pending_approvals,
                SUM(CASE WHEN status = 'recovered' THEN 1 ELSE 0 END) as recovered_count,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_count,
                SUM(CASE WHEN status = 'claim_pending' THEN 1 ELSE 0 END) as claim_pending_count,
                SUM(CASE WHEN status IN ('closed', 'rejected') THEN 1 ELSE 0 END) as closed_rejected_count
            ")
            ->first();

        $claimAgg = Claim::query()
            ->selectRaw("
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_claims,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_claims,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_claims
            ")
            ->first();

        $totalItems = (int) ($itemAgg->total_items ?? 0);
        $lostCount = (int) ($itemAgg->lost_count ?? 0);
        $foundCount = (int) ($itemAgg->found_count ?? 0);
        $pendingApprovals = (int) ($itemAgg->pending_approvals ?? 0);
        $recoveredCount = (int) ($itemAgg->recovered_count ?? 0);
        $pendingClaims = (int) ($claimAgg->pending_claims ?? 0);

        $recoveryRate = $totalItems > 0 ? (int) round(($recoveredCount / $totalItems) * 100) : 0;
        $lostRate = $totalItems > 0 ? (int) round(($lostCount / $totalItems) * 100) : 0;
        $foundRate = $totalItems > 0 ? (int) round(($foundCount / $totalItems) * 100) : 0;

        $recentItems = Item::query()
            ->with(['category:id,name', 'user:id,name'])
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
            ->with(['item:id,title', 'user:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        $topCategories = Category::query()
            ->withCount('items')
            ->orderByDesc('items_count')
            ->limit(5)
            ->get();

        $approvedClaims = (int) ($claimAgg->approved_claims ?? 0);
        $rejectedClaims = (int) ($claimAgg->rejected_claims ?? 0);

        $trendRows = Item::query()
            ->selectRaw('DATE(created_at) as day, type, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day', 'type')
            ->get();

        $trendMap = [];
        foreach ($trendRows as $row) {
            $trendMap[$row->day][$row->type] = (int) $row->total;
        }

        $trendLabels = [];
        $trendLost = [];
        $trendFound = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateStr = $day->toDateString();
            $trendLabels[] = $day->format('M d');
            $trendLost[] = $trendMap[$dateStr]['lost'] ?? 0;
            $trendFound[] = $trendMap[$dateStr]['found'] ?? 0;
        }

        $statusBreakdown = [
            (int) ($itemAgg->published_count ?? 0),
            $pendingApprovals,
            (int) ($itemAgg->claim_pending_count ?? 0),
            $recoveredCount,
            (int) ($itemAgg->closed_rejected_count ?? 0),
        ];

        return [
            'metrics' => [
                'total_items' => $totalItems,
                'lost_count' => $lostCount,
                'found_count' => $foundCount,
                'pending_approvals' => $pendingApprovals,
                'pending_claims' => $pendingClaims,
                'approved_claims' => $approvedClaims,
                'rejected_claims' => $rejectedClaims,
                'recovered_count' => $recoveredCount,
                'recovery_rate' => $recoveryRate,
                'lost_rate' => $lostRate,
                'found_rate' => $foundRate,
                'total_users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'total_roles' => Role::query()->count(),
                'total_categories' => Category::query()->count(),
            ],
            'chartData' => [
                'trendLabels' => $trendLabels,
                'trendLost' => $trendLost,
                'trendFound' => $trendFound,
                'statusBreakdown' => $statusBreakdown,
            ],
            'topCategories' => $topCategories,
            'recentItems' => $recentItems,
            'recentClaims' => $recentClaims,
        ];
    }
};
?>

<div class="flex flex-1 flex-col gap-4 p-3 pb-10">
    {{-- Top Welcome Banner (Overview & Pulse Only) --}}
    <div class="relative overflow-hidden rounded-2xl border border-zinc-200/80 bg-gradient-to-br from-white via-white to-teal-500/5 p-6 shadow-xs sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 rounded-full border border-teal-500/20 bg-teal-500/10 px-3 py-1 text-xs font-semibold text-teal-700">
                    <flux:icon.sparkles class="size-3.5" />
                    <span>FindIt Workspace Pulse</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl">
                    Welcome back, {{ auth()->user()->name }}
                </h1>
                <p class="text-sm text-zinc-500">
                    Live analytics overview of lost &amp; found reports, category distribution, pending approvals, and ownership claims.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-zinc-600 shadow-2xs">
                    <flux:icon.calendar class="size-3.5 text-[#047857]" />
                    <span>{{ now()->format('l, M d, Y') }}</span>
                </div>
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

    {{-- Interactive Analytics Charts Row --}}
    <div
        class="grid grid-cols-1 gap-4 lg:grid-cols-12"
        wire:ignore
        x-data="{
            chartData: @js($chartData),
            initCharts() {
                const renderAll = () => {
                    if (typeof Chart === 'undefined') return;

                    const systemFont = getComputedStyle(document.body).fontFamily || 'Timeless Sans, sans-serif';
                    Chart.defaults.font.family = systemFont;
                    Chart.defaults.color = '#3f3f46';

                    const trendCanvas = document.getElementById('findit-trend-chart');
                    if (trendCanvas) {
                        const existingTrend = Chart.getChart(trendCanvas);
                        if (existingTrend) existingTrend.destroy();

                        new Chart(trendCanvas, {
                            type: 'line',
                            data: {
                                labels: this.chartData.trendLabels,
                                datasets: [
                                    {
                                        label: 'Lost Reports',
                                        data: this.chartData.trendLost,
                                        borderColor: '#e11d48',
                                        backgroundColor: 'rgba(225, 29, 72, 0.12)',
                                        borderWidth: 2.5,
                                        tension: 0.35,
                                        fill: true,
                                        pointRadius: 3.5,
                                        pointBackgroundColor: '#e11d48',
                                    },
                                    {
                                        label: 'Found Reports',
                                        data: this.chartData.trendFound,
                                        borderColor: '#047857',
                                        backgroundColor: 'rgba(4, 120, 87, 0.14)',
                                        borderWidth: 2.5,
                                        tension: 0.35,
                                        fill: true,
                                        pointRadius: 3.5,
                                        pointBackgroundColor: '#047857',
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'top',
                                        align: 'end',
                                        labels: { color: '#3f3f46', boxWidth: 10, usePointStyle: true, font: { family: systemFont, size: 11, weight: '600' } }
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { color: '#52525b', precision: 0, font: { family: systemFont, size: 11 } },
                                        grid: { color: 'rgba(0,0,0,0.05)' }
                                    },
                                    x: {
                                        ticks: { color: '#52525b', font: { family: systemFont, size: 11 } },
                                        grid: { display: false }
                                    }
                                }
                            }
                        });
                    }

                    const statusCanvas = document.getElementById('findit-status-chart');
                    if (statusCanvas) {
                        const existingStatus = Chart.getChart(statusCanvas);
                        if (existingStatus) existingStatus.destroy();

                        new Chart(statusCanvas, {
                            type: 'doughnut',
                            data: {
                                labels: ['Published', 'Pending Approval', 'Claim Pending', 'Recovered', 'Closed / Rejected'],
                                datasets: [{
                                    data: this.chartData.statusBreakdown,
                                    backgroundColor: ['#0d9488', '#f59e0b', '#3b82f6', '#047857', '#94a3b8'],
                                    borderWidth: 2,
                                    borderColor: '#ffffff',
                                    hoverOffset: 4,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '66%',
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: { color: '#3f3f46', boxWidth: 10, padding: 12, usePointStyle: true, font: { family: systemFont, size: 11, weight: '600' } }
                                    }
                                }
                            }
                        });
                    }
                };

                if (typeof Chart !== 'undefined') {
                    renderAll();
                } else {
                    const existingScript = document.getElementById('findit-chartjs-cdn');
                    if (existingScript) {
                        existingScript.addEventListener('load', renderAll, { once: true });
                    } else {
                        const s = document.createElement('script');
                        s.id = 'findit-chartjs-cdn';
                        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
                        s.onload = renderAll;
                        document.head.appendChild(s);
                    }
                }
            }
        }"
        x-init="initCharts()"
    >
        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs lg:col-span-8">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-zinc-900">Lost vs Found Activity (Last 7 Days)</h2>
                    <p class="text-xs text-zinc-500">Daily submission trend across Sri Lanka.</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#047857]">Live 7d</span>
            </div>
            <div class="h-56 w-full">
                <canvas id="findit-trend-chart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs lg:col-span-4">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold tracking-tight text-zinc-900">Item Status Breakdown</h2>
                    <p class="text-xs text-zinc-500">Current lifecycle stage of all reports.</p>
                </div>
            </div>
            <div class="h-56 w-full">
                <canvas id="findit-status-chart"></canvas>
            </div>
        </div>
    </div>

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
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $itemFilter === $key ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}"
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

        {{-- Right Column: Category Breakdown & Recent Claims --}}
        <div class="space-y-4 lg:col-span-5 xl:col-span-4">
            {{-- Top Categories Breakdown --}}
            <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-zinc-900">Top Item Categories</h2>
                        <p class="text-xs text-zinc-500">Distribution across reported items.</p>
                    </div>
                    <flux:icon.tag class="size-4 text-[#047857]" />
                </div>

                <div class="space-y-2.5">
                    @php $maxCatItems = max(1, (int) ($topCategories->max('items_count') ?? 1)); @endphp
                    @forelse ($topCategories as $cat)
                        <div wire:key="dash-cat-{{ $cat->id }}" class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-zinc-700">{{ $cat->name }}</span>
                                <span class="font-semibold text-zinc-900">{{ $cat->items_count }}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#047857] to-[#0d9488]" style="width: {{ (int) round(($cat->items_count / $maxCatItems) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-2 text-xs text-zinc-400">No categories recorded yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Recent Ownership Claims --}}
            <div class="rounded-xl border border-zinc-200/80 bg-white p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-zinc-900">Recent Ownership Claims</h2>
                        <p class="text-xs text-zinc-500">
                            {{ $metrics['pending_claims'] }} pending &bull; {{ $metrics['approved_claims'] }} approved &bull; {{ $metrics['rejected_claims'] }} rejected
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse ($recentClaims as $claim)
                        <div wire:key="dash-claim-{{ $claim->id }}" class="rounded-lg border border-zinc-200/70 bg-zinc-50/70 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#047857]">{{ $claim->claim_reference }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : ($claim->status === 'rejected' ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400') }}">
                                {{ $claim->status }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-zinc-900 dark:text-white line-clamp-1">{{ $claim->item?->title ?? 'Item' }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">Claimant: {{ $claim->user?->name ?? 'User' }}</p>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-zinc-500">No claims submitted yet.</p>
                @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
