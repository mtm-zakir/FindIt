<?php

use App\Models\Item;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.member')] #[Title('My Reports')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $typeFilter = '';

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        $this->authorize('Portal-Reports');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'typeFilter']);
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['id', 'title', 'type', 'location', 'date_occurred', 'status'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function deleteReport(int $id): void
    {
        $this->authorize('Portal-Reports');

        Item::query()->where('user_id', auth()->id())->findOrFail($id)->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Your report has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        $reports = Item::query()
            ->with('category')
            ->where('user_id', auth()->id())
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('location', 'like', $term));
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);

        return [
            'reports' => $reports,
        ];
    }
};
?>

<div class="portal-reports flex flex-col gap-3">
    <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-3 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-sm font-semibold text-zinc-900 sm:text-[15px]">My Lost &amp; Found Reports</h1>
            <p class="text-[11px] font-medium text-teal-700">Manage all items you have reported</p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @can('Portal-Report-Lost')
                <a href="{{ route('portal.report-lost') }}" wire:navigate class="btn-gradient-danger inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs">
                    <flux:icon.magnifying-glass class="size-4" />
                    <span>Report Lost</span>
                </a>
            @endcan

            @can('Portal-Report-Found')
                <a href="{{ route('portal.report-found') }}" wire:navigate class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs">
                    <flux:icon.plus class="size-4" />
                    <span>Report Found</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 sm:flex-row sm:items-center">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by Title, Location..."
                class="w-full flex-1 rounded-md border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-[#047857] focus:outline-none"
            />

            <div class="flex shrink-0 items-center gap-1.5">
                @foreach (['' => 'All', 'lost' => 'Lost', 'found' => 'Found'] as $val => $label)
                    <button
                        type="button"
                        wire:click="$set('typeFilter', '{{ $val }}')"
                        class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $typeFilter === $val ? 'bg-[#047857] text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-emerald-50 hover:text-[#047857]' }}"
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
                            <button type="button" wire:click="sortBy('title')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Title @if($sortField === 'title') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('type')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Type @if($sortField === 'type') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">Category</th>
                        <th class="px-3 py-2">Location</th>
                        <th class="px-3 py-2">
                            <button type="button" wire:click="sortBy('date_occurred')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Date @if($sortField === 'date_occurred') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($reports as $report)
                        <tr wire:key="portal-report-{{ $report->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="px-3 py-1.5 font-semibold text-zinc-900">{{ $report->title }}</td>
                            <td class="px-3 py-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $report->type === 'lost' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $report->type }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-zinc-600">{{ $report->category?->name ?? 'General' }}</td>
                            <td class="px-3 py-1.5 text-zinc-600">{{ $report->location }}</td>
                            <td class="px-3 py-1.5 text-xs text-zinc-500">{{ $report->date_occurred?->format('M d, Y') }}</td>
                            <td class="px-3 py-1.5">
                                <span class="rounded-full border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-semibold text-zinc-700">
                                    {{ $report->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-right">
                                <div class="inline-flex items-center gap-0.5">
                                    <a href="{{ route('portal.items.show', $report) }}" wire:navigate class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900" title="View">
                                        <flux:icon.eye class="size-4" />
                                    </a>
                                    <button
                                        type="button"
                                        onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteReport', {{ $report->id }}, 'Delete Report?', 'Your item report will be permanently deleted.')"
                                        class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                        title="Delete"
                                    >
                                        <flux:icon.trash class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-zinc-500">
                                No reports found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reports->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2">
                {{ $reports->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
