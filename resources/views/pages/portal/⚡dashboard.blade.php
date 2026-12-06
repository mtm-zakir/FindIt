<?php

use App\Models\Claim;
use App\Models\Item;
use App\Models\UserNotification;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.member')] #[Title('My Dashboard')] class extends Component
{
    public function mount(): void
    {
        $this->authorize('Portal-Dashboard');
    }

    public function with(): array
    {
        $user = auth()->user();
        $lostCount = Item::query()->where('user_id', $user->id)->where('type', 'lost')->count();
        $foundCount = Item::query()->where('user_id', $user->id)->where('type', 'found')->count();
        $claimsCount = Claim::query()->where('user_id', $user->id)->count();
        $unreadAlerts = NotificationService::summaryFor($user)['unread_count'];

        return [
            'stats' => [
                'lost_count' => $lostCount,
                'found_count' => $foundCount,
                'claims_count' => $claimsCount,
                'unread_alerts' => $unreadAlerts,
            ],
            'recentReports' => Item::query()
                ->with('category')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get(),
            'recentClaims' => Claim::query()
                ->with('item')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get(),
            'recentAlerts' => UserNotification::query()
                ->where('user_id', $user->id)
                ->latest()
                ->limit(4)
                ->get(),
        ];
    }
};
?>

<div class="portal-dashboard flex flex-col gap-4">
    {{-- Welcome Banner --}}
    <div class="rounded-2xl border border-zinc-200/80 bg-gradient-to-br from-white via-white to-teal-500/5 p-5 shadow-xs sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#047857]">
                    <flux:icon.sparkles class="size-3.5" />
                    <span>Member Workspace</span>
                </div>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl">
                    Welcome back, {{ auth()->user()->name }}
                </h1>
                <p class="mt-0.5 text-xs text-zinc-500 sm:text-sm">
                    Track your lost &amp; found reports, ownership claims, and match alerts in one place.
                </p>
            </div>

            <div class="inline-flex items-center gap-2 self-start rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600 shadow-2xs sm:self-auto">
                <flux:icon.calendar class="size-3.5 text-[#047857]" />
                <span>{{ now()->format('l, M d, Y') }}</span>
            </div>
        </div>
    </div>

    {{-- Colored Stats Cards (.cookieCard) --}}
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('portal.reports', ['typeFilter' => 'lost']) }}" wire:navigate class="cookieCard cookieCard--red">
            <div class="cookieHeading">
                <flux:icon.magnifying-glass class="mr-2 size-4" />
                My Lost Reports
            </div>
            <div class="cookieDescription">Items you reported as lost.</div>
            <span class="card-value">{{ $stats['lost_count'] }}</span>
        </a>

        <a href="{{ route('portal.reports', ['typeFilter' => 'found']) }}" wire:navigate class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                My Found Reports
            </div>
            <div class="cookieDescription">Found items you submitted.</div>
            <span class="card-value">{{ $stats['found_count'] }}</span>
        </a>

        <a href="{{ route('portal.claims') }}" wire:navigate class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.document-check class="mr-2 size-4" />
                My Claims
            </div>
            <div class="cookieDescription">Ownership claims submitted.</div>
            <span class="card-value">{{ $stats['claims_count'] }}</span>
        </a>

        <a href="{{ route('portal.notifications') }}" wire:navigate class="cookieCard cookieCard--teal">
            <div class="cookieHeading">
                <flux:icon.bell class="mr-2 size-4" />
                Unread Alerts
            </div>
            <div class="cookieDescription">Matches &amp; status updates.</div>
            <span class="card-value">{{ $stats['unread_alerts'] }}</span>
        </a>
    </div>

    {{-- Recent Reports & Claims --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs lg:col-span-7 space-y-3">
            <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                <div>
                    <h2 class="text-base font-semibold text-zinc-900">My Recent Reports</h2>
                    <p class="text-xs text-zinc-500">Latest lost &amp; found submissions by you.</p>
                </div>
                <a href="{{ route('portal.reports') }}" wire:navigate class="text-xs font-semibold text-[#047857] hover:underline">View All</a>
            </div>

            <div class="divide-y divide-zinc-100">
                @forelse ($recentReports as $item)
                    <div wire:key="portal-dash-item-{{ $item->id }}" class="flex items-center justify-between gap-2 py-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->type === 'lost' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $item->type }}
                                </span>
                                <a href="{{ route('portal.items.show', $item) }}" wire:navigate class="truncate text-xs font-bold text-zinc-900 hover:text-[#047857] hover:underline">
                                    {{ $item->title }}
                                </a>
                            </div>
                            <p class="mt-0.5 text-[11px] text-zinc-500">{{ $item->category?->name ?? 'General' }} &bull; {{ $item->location }}</p>
                        </div>
                        <span class="shrink-0 rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[10px] font-semibold text-zinc-700">
                            {{ $item->statusLabel() }}
                        </span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-zinc-500">You have not submitted any reports yet.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs lg:col-span-5 space-y-3">
            <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                <div>
                    <h2 class="text-base font-semibold text-zinc-900">Recent Alerts &amp; Claims</h2>
                    <p class="text-xs text-zinc-500">Latest notifications and claim updates.</p>
                </div>
                <a href="{{ route('portal.notifications') }}" wire:navigate class="text-xs font-semibold text-[#047857] hover:underline">View All</a>
            </div>

            <div class="space-y-2.5">
                @forelse ($recentAlerts as $alert)
                    <div wire:key="portal-dash-alert-{{ $alert->id }}" class="rounded-lg border border-zinc-200/80 bg-zinc-50/70 p-3">
                        <p class="text-xs font-bold text-[#047857]">{{ $alert->title }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-600 line-clamp-2">{{ $alert->message }}</p>
                    </div>
                @empty
                    @forelse ($recentClaims as $claim)
                        <div wire:key="portal-dash-claim-{{ $claim->id }}" class="rounded-lg border border-zinc-200/80 bg-zinc-50/70 p-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#047857]">{{ $claim->claim_reference }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($claim->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">{{ $claim->status }}</span>
                            </div>
                            <p class="mt-1 truncate text-xs font-medium text-zinc-800">{{ $claim->item?->title ?? 'Item' }}</p>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-500">No alerts or claims yet.</p>
                    @endforelse
                @endforelse
            </div>
        </div>
    </div>
</div>
