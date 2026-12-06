<?php

use App\Models\Claim;
use App\Models\Item;
use App\Models\UserNotification;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Notifications')] class extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('Notifications-Page');
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function markAsRead(int $id): void
    {
        $notification = UserNotification::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllRead(): void
    {
        UserNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->dispatch('swal:success', [
            'title' => 'All Caught Up!',
            'text' => 'All notifications have been marked as read.',
            'timer' => 2000,
        ]);
    }

    public function deleteNotification(int $id): void
    {
        UserNotification::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id)
            ->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Notification removed.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        $user = auth()->user();
        $summary = NotificationService::summaryFor($user);

        $notifications = UserNotification::query()
            ->where('user_id', $user->id)
            ->when($this->filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate(10);

        $pendingItems = $user->isAdmin()
            ? Item::query()->with(['category', 'user'])->where('status', 'pending_approval')->latest()->limit(5)->get()
            : collect();

        $pendingClaims = $user->isAdmin()
            ? Claim::query()->with(['item', 'user'])->where('status', 'pending')->latest()->limit(5)->get()
            : collect();

        return [
            'summary' => $summary,
            'notifications' => $notifications,
            'pendingItems' => $pendingItems,
            'pendingClaims' => $pendingClaims,
        ];
    }
};
?>

<div class="notifications-index-page flex flex-1 flex-col gap-3 pb-12">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Notifications</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">
                Lost &amp; found match alerts, claim updates, and pending moderation items
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @if ($summary['unread_count'] > 0)
                <button
                    type="button"
                    wire:click="markAllRead"
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.check class="size-4" />
                    <span>Mark All Read</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Stats Cards (.cookieCard colored) --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.bell class="mr-2 size-4" />
                Total Pending
            </div>
            <div class="cookieDescription">Unread alerts &amp; queue items.</div>
            <span class="card-value">{{ $summary['total_count'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.envelope class="mr-2 size-4" />
                Unread Alerts
            </div>
            <div class="cookieDescription">Personal match &amp; status alerts.</div>
            <span class="card-value">{{ $summary['unread_count'] }}</span>
        </div>

        <div class="cookieCard cookieCard--yellow">
            <div class="cookieHeading">
                <flux:icon.clock class="mr-2 size-4" />
                Pending Approvals
            </div>
            <div class="cookieDescription">Found items awaiting review.</div>
            <span class="card-value">{{ $summary['pending_approvals'] }}</span>
        </div>

        <div class="cookieCard cookieCard--teal">
            <div class="cookieHeading">
                <flux:icon.document-check class="mr-2 size-4" />
                Pending Claims
            </div>
            <div class="cookieDescription">Ownership claims awaiting review.</div>
            <span class="card-value">{{ $summary['pending_claims'] }}</span>
        </div>
    </div>

    {{-- Admin Queue Section --}}
    @if (auth()->user()->isAdmin() && ($pendingItems->isNotEmpty() || $pendingClaims->isNotEmpty()))
        <div class="mx-3 grid grid-cols-1 gap-3 lg:grid-cols-2">
            @if ($pendingItems->isNotEmpty())
                <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-xs space-y-2.5">
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                        <span class="text-xs font-bold uppercase tracking-wide text-amber-700">Pending Found Approvals ({{ $summary['pending_approvals'] }})</span>
                        <a href="{{ route('items.index', ['statusFilter' => 'pending_approval']) }}" wire:navigate class="text-xs font-semibold text-[#047857] hover:underline">View All</a>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @foreach ($pendingItems as $pItem)
                            <div wire:key="notif-pitem-{{ $pItem->id }}" class="flex items-center justify-between gap-2 py-2 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-zinc-900">{{ $pItem->title }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $pItem->category?->name ?? 'General' }} &bull; {{ $pItem->location }}</p>
                                </div>
                                <a href="{{ route('items.show', $pItem) }}" wire:navigate class="global-button shrink-0 px-2.5 py-1 text-[11px] font-bold">Review</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($pendingClaims->isNotEmpty())
                <div class="rounded-xl border border-teal-200 bg-white p-4 shadow-xs space-y-2.5">
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#047857]">Pending Ownership Claims ({{ $summary['pending_claims'] }})</span>
                        <a href="{{ route('claims.index', ['statusFilter' => 'pending']) }}" wire:navigate class="text-xs font-semibold text-[#047857] hover:underline">View All</a>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @foreach ($pendingClaims as $pClaim)
                            <div wire:key="notif-pclaim-{{ $pClaim->id }}" class="flex items-center justify-between gap-2 py-2 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-zinc-900">{{ $pClaim->claim_reference }} &bull; {{ $pClaim->item?->title ?? 'Item' }}</p>
                                    <p class="text-[11px] text-zinc-500">Claimant: {{ $pClaim->user?->name ?? 'User' }}</p>
                                </div>
                                <a href="{{ route('claims.index') }}" wire:navigate class="global-button shrink-0 px-2.5 py-1 text-[11px] font-bold">Review</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Personal Notifications Table --}}
    <div class="mx-3 rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-zinc-200 px-3 py-2">
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    wire:click="$set('filter', 'all')"
                    class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $filter === 'all' ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}"
                >
                    All
                </button>
                <button
                    type="button"
                    wire:click="$set('filter', 'unread')"
                    class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $filter === 'unread' ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}"
                >
                    Unread ({{ $summary['unread_count'] }})
                </button>
            </div>
        </div>

        <div class="divide-y divide-zinc-100">
            @forelse ($notifications as $notification)
                <div
                    wire:key="user-notif-{{ $notification->id }}"
                    class="flex flex-col gap-2 px-4 py-3 transition hover:bg-emerald-50/60 sm:flex-row sm:items-center sm:justify-between {{ $notification->read_at ? 'opacity-75' : 'bg-emerald-50/30' }}"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            @if (! $notification->read_at)
                                <span class="size-2 shrink-0 rounded-full bg-[#047857]"></span>
                            @endif
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $notification->type === 'item_match' ? 'bg-teal-100 text-teal-800' : ($notification->type === 'claim_approved' || $notification->type === 'item_approved' ? 'bg-emerald-100 text-emerald-800' : ($notification->type === 'claim_rejected' || $notification->type === 'item_rejected' ? 'bg-rose-100 text-rose-700' : 'bg-zinc-100 text-zinc-700')) }}">
                                {{ str_replace('_', ' ', $notification->type) }}
                            </span>
                            <span class="truncate text-[13px] font-bold text-zinc-900">{{ $notification->title }}</span>
                        </div>
                        <p class="text-xs text-zinc-600">{{ $notification->message }}</p>
                        <p class="text-[11px] text-zinc-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        @if ($notification->action_url)
                            <a
                                href="{{ $notification->action_url }}"
                                wire:navigate
                                wire:click="markAsRead({{ $notification->id }})"
                                class="global-button inline-flex h-7 items-center px-2.5 text-xs font-bold"
                            >
                                View
                            </a>
                        @endif

                        @if (! $notification->read_at)
                            <button
                                type="button"
                                wire:click="markAsRead({{ $notification->id }})"
                                class="rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-xs font-semibold text-zinc-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-[#047857]"
                            >
                                Mark Read
                            </button>
                        @endif

                        <button
                            type="button"
                            onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteNotification', {{ $notification->id }}, 'Delete Notification?', 'Remove this notification?')"
                            class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                            title="Delete"
                        >
                            <flux:icon.trash class="size-4" />
                        </button>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-sm text-zinc-500">
                    No notifications yet.
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2">
                {{ $notifications->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
