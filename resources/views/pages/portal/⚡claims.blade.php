<?php

use App\Models\Claim;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.member')] #[Title('My Claims')] class extends Component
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

    public function mount(): void
    {
        $this->authorize('Portal-Claims');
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
        if (! in_array($field, ['id', 'claim_reference', 'status', 'created_at'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function deleteClaim(int $id): void
    {
        $this->authorize('Portal-Claims');

        Claim::query()->where('user_id', auth()->id())->findOrFail($id)->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Your claim has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        $claims = Claim::query()
            ->with('item')
            ->where('user_id', auth()->id())
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('claim_reference', 'like', $term)
                    ->orWhere('ownership_details', 'like', $term)
                    ->orWhereHas('item', fn ($iq) => $iq->where('title', 'like', $term)));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);

        return [
            'claims' => $claims,
        ];
    }
};
?>

<div class="portal-claims flex flex-col gap-3">
    <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
        <div>
            <h1 class="text-sm font-semibold text-zinc-900 sm:text-[15px]">My Ownership Claims</h1>
            <p class="text-[11px] font-medium text-teal-700">Track verification status of your submitted claims</p>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 sm:flex-row sm:items-center">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by Claim Reference, Item..."
                class="w-full flex-1 rounded-md border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-[#047857] focus:outline-none"
            />

            <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                @foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $label)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $val }}')"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $statusFilter === $val ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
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
                        <th class="px-3 py-2">Item</th>
                        <th class="px-3 py-2">Evidence</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Submitted</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($claims as $claim)
                        <tr wire:key="portal-claim-{{ $claim->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="px-3 py-1.5 text-[13px] font-bold text-[#047857]">{{ $claim->claim_reference }}</td>
                            <td class="px-3 py-1.5 font-semibold text-zinc-900">
                                @if ($claim->item)
                                    <a href="{{ route('portal.items.show', $claim->item) }}" wire:navigate class="hover:text-[#047857] hover:underline">{{ $claim->item->title }}</a>
                                @else
                                    <span class="text-zinc-400">Deleted Item</span>
                                @endif
                            </td>
                            <td class="px-3 py-1.5 max-w-xs text-zinc-600">
                                <p class="line-clamp-1">{{ $claim->ownership_details }}</p>
                                @if ($claim->admin_notes)
                                    <p class="text-xs font-medium text-teal-700">Note: {{ $claim->admin_notes }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-1.5">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $claim->status === 'approved' ? 'bg-emerald-500/15 text-emerald-700' : ($claim->status === 'rejected' ? 'bg-rose-500/15 text-rose-700' : 'bg-amber-500/15 text-amber-700') }}">
                                    {{ $claim->status }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-xs text-zinc-500">{{ $claim->created_at?->format('M d, Y') }}</td>
                            <td class="px-3 py-1.5 text-right">
                                <button
                                    type="button"
                                    onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteClaim', {{ $claim->id }}, 'Delete Claim?', 'Remove this claim?')"
                                    class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                    title="Delete"
                                >
                                    <flux:icon.trash class="size-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-sm text-zinc-500">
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
