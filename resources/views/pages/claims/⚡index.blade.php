<?php

use App\Models\Claim;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Ownership Claims')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'desc';

    public ?int $reviewingClaimId = null;

    public string $adminNotes = '';

    public function mount(): void
    {
        $this->authorize('Claims-Page');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $allowed = ['id', 'claim_reference', 'item_id', 'user_id', 'status', 'reviewed_at', 'created_at'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function approveClaim(int $claimId): void
    {
        $this->authorize('Claims-Approval');

        $claim = Claim::query()->with('item')->findOrFail($claimId);
        $claim->update([
            'status' => 'approved',
            'admin_notes' => $this->adminNotes ?: 'Verified by administrator.',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        if ($claim->item) {
            $claim->item->update(['status' => 'recovered']);
        }

        NotificationService::notifyClaimStatus($claim);

        $this->reset(['reviewingClaimId', 'adminNotes']);

        $this->dispatch('swal:success', [
            'title' => 'Claim Approved!',
            'text' => "Claim {$claim->claim_reference} approved and item marked as recovered.",
            'timer' => 2500,
        ]);
    }

    public function rejectClaim(int $claimId): void
    {
        $this->authorize('Claims-Approval');

        $claim = Claim::query()->with('item')->findOrFail($claimId);
        $claim->update([
            'status' => 'rejected',
            'admin_notes' => $this->adminNotes ?: 'Insufficient ownership evidence.',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        NotificationService::notifyClaimStatus($claim);

        $this->reset(['reviewingClaimId', 'adminNotes']);

        $this->dispatch('swal:success', [
            'title' => 'Claim Rejected',
            'text' => "Claim {$claim->claim_reference} has been rejected.",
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
    }

    public function with(): array
    {
        $isAdmin = auth()->user()->isAdmin();

        $claims = Claim::query()
            ->with(['item', 'user', 'reviewer'])
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', auth()->id()))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('claim_reference', 'like', $term)
                        ->orWhere('ownership_details', 'like', $term)
                        ->orWhereHas('item', fn ($iq) => $iq->where('title', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);

        $baseQuery = Claim::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', auth()->id()));

        return [
            'claims' => $claims,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
                'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
                'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            ],
        ];
    }
};
?>

<div class="claims-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Ownership Claims</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Track claim references, evidence, and admin decisions</p>
        </div>
    </div>

    {{-- Colored Stats Cards --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.document-text class="mr-2 size-4" />
                Total Claims
            </div>
            <div class="cookieDescription">Submitted ownership claims.</div>
            <span class="card-value">{{ $stats['total'] }}</span>
        </div>

        <div class="cookieCard cookieCard--orange">
            <div class="cookieHeading">
                <flux:icon.clock class="mr-2 size-4" />
                Pending Review
            </div>
            <div class="cookieDescription">Awaiting verification.</div>
            <span class="card-value">{{ $stats['pending'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                Approved
            </div>
            <div class="cookieDescription">Verified claims.</div>
            <span class="card-value">{{ $stats['approved'] }}</span>
        </div>

        <div class="cookieCard cookieCard--red">
            <div class="cookieHeading">
                <flux:icon.x-circle class="mr-2 size-4" />
                Rejected
            </div>
            <div class="cookieDescription">Declined claims.</div>
            <span class="card-value">{{ $stats['rejected'] }}</span>
        </div>
    </div>

    {{-- Main Table Container --}}
    <div class="mx-3 mb-3 rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="no-print flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Reference, Item, Details..."
                    class="min-w-[180px] flex-1 rounded-md border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none"
                />

                <select wire:model.live="statusFilter" class="rounded-md border border-zinc-300 bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-[13px]">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('claim_reference')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Reference @if($sortField === 'claim_reference') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('item_id')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Item @if($sortField === 'item_id') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('user_id')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Claimant @if($sortField === 'user_id') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">Evidence</th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('status')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Status @if($sortField === 'status') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('created_at')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Submitted @if($sortField === 'created_at') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="no-print px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($claims as $claim)
                        <tr wire:key="claim-row-{{ $claim->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="px-3 py-1.5 text-[13px] font-bold text-[#020F22]">
                                {{ $claim->claim_reference }}
                            </td>
                            <td class="px-3 py-1.5">
                                @if ($claim->item)
                                    <a href="{{ route('items.show', $claim->item) }}" wire:navigate class="text-sm font-semibold text-zinc-900 hover:underline">
                                        {{ $claim->item->title }}
                                    </a>
                                @else
                                    <span class="text-sm text-zinc-400">Deleted Item</span>
                                @endif
                            </td>
                            <td class="px-3 py-1.5 text-sm text-zinc-700">{{ $claim->user?->name ?? 'User' }}</td>
                            <td class="px-3 py-1.5 max-w-xs text-sm text-zinc-600">
                                <p class="line-clamp-1">{{ $claim->ownership_details }}</p>
                                @if ($claim->admin_notes)
                                    <p class="text-xs font-medium text-teal-700">Note: {{ $claim->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-1.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : ($claim->status === 'rejected' ? 'bg-rose-500/15 text-rose-700' : 'bg-amber-500/15 text-amber-700') }}">
                                    {{ $claim->status }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-xs text-zinc-500">{{ $claim->created_at?->format('M d, Y') }}</td>
                            <td class="no-print px-3 py-1.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @if ($claim->status === 'pending')
                                        @can('Claims-Approval')
                                            <button type="button" wire:click="approveClaim({{ $claim->id }})" class="global-button px-3 py-1 text-xs">
                                                Approve
                                            </button>
                                            <button type="button" wire:click="rejectClaim({{ $claim->id }})" class="btn-gradient-danger px-3 py-1 text-xs font-semibold">
                                                Reject
                                            </button>
                                        @endcan
                                    @endif

                                    @can('Claims-View')
                                        <a
                                            href="{{ route('claims.show', $claim) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                                            title="View Claim"
                                        >
                                            <flux:icon.eye class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Claims-Edit')
                                        <a
                                            href="{{ route('claims.edit', $claim) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-blue-600 hover:bg-blue-50"
                                            title="Edit Claim"
                                        >
                                            <flux:icon.pencil-square class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Claims-Delete')
                                        <button
                                            type="button"
                                            onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteClaim', {{ $claim->id }}, 'Are you sure?', 'This claim record will be deleted.')"
                                            class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                            title="Delete Claim"
                                        >
                                            <flux:icon.trash class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-zinc-500">
                                No ownership claims found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($claims->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2">
                {{ $claims->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
