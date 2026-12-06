<?php

use App\Models\Claim;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('View Claim')] class extends Component
{
    public Claim $claim;

    public function mount(Claim $claim): void
    {
        $this->authorize('Claims-View');
        $this->claim = $claim->load(['item.user', 'user', 'reviewer']);
    }

    public function approveClaim(): void
    {
        $this->authorize('Claims-Approval');

        $this->claim->update([
            'status' => 'approved',
            'admin_notes' => $this->claim->admin_notes ?: 'Verified by administrator.',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        if ($this->claim->item) {
            $this->claim->item->update(['status' => 'recovered']);
        }

        NotificationService::notifyClaimStatus($this->claim->fresh('item'));
        $this->claim->refresh();

        $this->dispatch('swal:success', [
            'title' => 'Claim Approved!',
            'text' => "Claim {$this->claim->claim_reference} approved.",
            'timer' => 2500,
        ]);
    }

    public function rejectClaim(): void
    {
        $this->authorize('Claims-Approval');

        $this->claim->update([
            'status' => 'rejected',
            'admin_notes' => $this->claim->admin_notes ?: 'Insufficient ownership evidence.',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        NotificationService::notifyClaimStatus($this->claim->fresh('item'));
        $this->claim->refresh();

        $this->dispatch('swal:success', [
            'title' => 'Claim Rejected',
            'text' => "Claim {$this->claim->claim_reference} rejected.",
            'timer' => 2000,
        ]);
    }

    public function deleteClaim(int $claimId): void
    {
        $this->authorize('Claims-Delete');

        Claim::query()->findOrFail($claimId)->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Claim record deleted.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('claims.index', navigate: true);
    }
};
?>

<div class="claims-view-page flex flex-1 flex-col gap-3 pb-10">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">View Claim</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $claim->claim_reference }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Ownership claim details and verification status</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @if ($claim->status === 'pending')
                @can('Claims-Approval')
                    <button type="button" wire:click="approveClaim" class="global-button h-8 gap-1.5 px-3.5 text-[13px] font-bold">
                        <flux:icon.check class="size-4" />
                        <span>Approve</span>
                    </button>
                    <button type="button" wire:click="rejectClaim" class="btn-gradient-danger h-8 gap-1.5 px-3.5 text-[13px] font-bold">
                        <flux:icon.x-mark class="size-4" />
                        <span>Reject</span>
                    </button>
                @endcan
            @endif

            @can('Claims-Edit')
                <a href="{{ route('claims.edit', $claim) }}" wire:navigate class="btn-gradient-primary wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold">
                    <flux:icon.pencil-square class="size-4" />
                    <span>Edit</span>
                </a>
            @endcan

            @can('Claims-Delete')
                <button
                    type="button"
                    onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteClaim', {{ $claim->id }}, 'Are you sure?', 'This claim record will be deleted.')"
                    class="btn-gradient-danger wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                >
                    <flux:icon.trash class="size-4" />
                    <span>Delete</span>
                </button>
            @endcan

            <a href="{{ route('claims.index') }}" wire:navigate class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold">
                <flux:icon.arrow-left class="size-4" />
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- Main Card --}}
    <div class="px-3">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex flex-col gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.document-check class="size-4 text-[#047857]" />
                    <span class="text-sm font-semibold text-zinc-900">Claim Information</span>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div><span class="font-semibold text-zinc-800">Submitted:</span> {{ $claim->created_at?->format('M d, Y h:i A') }}</div>
                    @if ($claim->reviewed_at)
                        <div><span class="font-semibold text-zinc-800">Reviewed:</span> {{ $claim->reviewed_at->format('M d, Y h:i A') }}</div>
                    @endif
                </div>
            </div>

            <div class="p-6">
                <div class="space-y-4 rounded-lg border border-zinc-200 bg-zinc-50/50 p-5 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Reference</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                        <span class="text-xs font-bold text-[#047857] sm:text-sm">{{ $claim->claim_reference }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Status</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : ($claim->status === 'rejected' ? 'bg-rose-500/15 text-rose-700' : 'bg-amber-500/15 text-amber-700') }}">
                            {{ $claim->status }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Item</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                        @if ($claim->item)
                            <div class="space-y-1">
                                <a href="{{ route('items.show', $claim->item) }}" wire:navigate class="text-xs font-semibold text-zinc-900 hover:text-[#047857] hover:underline sm:text-sm">
                                    {{ $claim->item->title }}
                                </a>
                                @if ($claim->item->geo_location)
                                    <div class="text-xs">
                                        <span class="font-semibold text-zinc-700">Item GPS:</span>
                                        <x-geo-location-link :location="$claim->item->geo_location" :title="$claim->item->title . ' — Item GPS'" />
                                    </div>
                                @endif
                            </div>
                        @else
                            <span class="text-xs text-zinc-400 sm:text-sm">Deleted Item</span>
                        @endif
                    </div>

                    @if ($claim->item?->user)
                        <div class="flex items-start gap-3">
                            <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Item Reporter</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                            <div class="space-y-0.5 text-xs text-zinc-800 sm:text-sm">
                                <p class="font-medium text-zinc-900">{{ $claim->item->user->name }} ({{ $claim->item->user->email }})</p>
                                @if ($claim->item->user->phone)
                                    <p class="font-mono text-xs text-teal-700">{{ $claim->item->user->phone }}</p>
                                @endif
                                @if ($claim->item->user->address)
                                    <p class="text-xs text-zinc-600"><span class="font-semibold text-zinc-700">Address:</span> {{ $claim->item->user->address }}</p>
                                @endif
                                @if ($claim->item->user->geo_location)
                                    <div class="text-xs">
                                        <span class="font-semibold text-zinc-700">GPS:</span>
                                        <x-geo-location-link :location="$claim->item->user->geo_location" :title="$claim->item->user->name . ' — Reporter GPS'" />
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center gap-3">
                        <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Claimant</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $claim->user?->name ?? 'User' }} ({{ $claim->user?->email ?? '' }})</span>
                    </div>

                    @if ($claim->user?->phone)
                        <div class="flex items-center gap-3">
                            <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Claimant Phone</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                            <span class="font-mono text-xs font-medium text-zinc-900 sm:text-sm">{{ $claim->user->phone }}</span>
                        </div>
                    @endif

                    @if ($claim->user?->address)
                        <div class="flex items-start gap-3">
                            <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Claimant Address</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                            <span class="text-xs text-zinc-800 sm:text-sm">{{ $claim->user->address }}</span>
                        </div>
                    @endif

                    @if ($claim->user?->geo_location)
                        <div class="flex items-start gap-3">
                            <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Claimant GPS</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                            <x-geo-location-link :location="$claim->user->geo_location" :title="($claim->user?->name ?? 'Claimant') . ' — Claimant GPS'" class="text-xs sm:text-sm" />
                        </div>
                    @endif

                    <div class="flex items-start gap-3">
                        <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Ownership Details</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                        <span class="text-xs leading-relaxed text-zinc-800 sm:text-sm">{{ $claim->ownership_details }}</span>
                    </div>

                    @if ($claim->admin_notes)
                        <div class="flex items-start gap-3">
                            <span class="w-40 shrink-0 text-xs font-semibold text-zinc-500 sm:text-sm">Admin Notes</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400">:</span>
                            <span class="text-xs font-medium text-teal-700 sm:text-sm">{{ $claim->admin_notes }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
