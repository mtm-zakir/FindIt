<?php

use App\Models\UserNotification;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.member')] #[Title('My Notifications')] class extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('Portal-Notifications');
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
            'text' => 'All notifications marked as read.',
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

        return [
            'unreadCount' => NotificationService::summaryFor($user)['unread_count'],
            'notifications' => UserNotification::query()
                ->where('user_id', $user->id)
                ->when($this->filter === 'unread', fn ($q) => $q->whereNull('read_at'))
                ->latest()
                ->paginate(10),
        ];
    }
};
?>

<div class="portal-notifications flex flex-col gap-3">
    <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
        <div>
            <h1 class="text-sm font-semibold text-zinc-900 sm:text-[15px]">Notifications</h1>
            <p class="text-[11px] font-medium text-teal-700">Match alerts, claim outcomes, and report updates</p>
        </div>

        @if ($unreadCount > 0)
            <button type="button" wire:click="markAllRead" class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs">
                <flux:icon.check class="size-4" />
                <span>Mark All Read</span>
            </button>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex items-center gap-1.5 border-b border-zinc-200 px-3 py-2">
            <button type="button" wire:click="$set('filter', 'all')" class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $filter === 'all' ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}">
                All
            </button>
            <button type="button" wire:click="$set('filter', 'unread')" class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $filter === 'unread' ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}">
                Unread ({{ $unreadCount }})
            </button>
        </div>

        <div class="divide-y divide-zinc-100">
            @forelse ($notifications as $notification)
                <div wire:key="portal-notif-{{ $notification->id }}" class="flex flex-col gap-2 px-4 py-3 transition hover:bg-emerald-50/60 sm:flex-row sm:items-center sm:justify-between {{ $notification->read_at ? 'opacity-75' : 'bg-emerald-50/30' }}">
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
                            <a href="{{ $notification->action_url }}" wire:navigate wire:click="markAsRead({{ $notification->id }})" class="global-button inline-flex h-7 items-center px-2.5 text-xs font-bold">
                                View
                            </a>
                        @endif

                        @if (! $notification->read_at)
                            <button type="button" wire:click="markAsRead({{ $notification->id }})" class="rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-xs font-semibold text-zinc-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-[#047857]">
                                Mark Read
                            </button>
                        @endif

                        <button type="button" onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteNotification', {{ $notification->id }}, 'Delete Notification?', 'Remove this notification?')" class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50" title="Delete">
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
