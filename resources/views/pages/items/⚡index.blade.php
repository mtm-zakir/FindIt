<?php

use App\Models\Category;
use App\Models\Item;
use App\Services\ItemMatchingService;
use App\Services\NotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Lost & Found Items')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $typeFilter = '';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public bool $onlyMine = false;

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'desc';

    /** @var array<int, int> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    public function mount(): void
    {
        $this->authorize('Items-Page');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOnlyMine(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'categoryFilter', 'statusFilter', 'onlyMine']);
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $allowed = ['id', 'title', 'type', 'category_id', 'location', 'date_occurred', 'status', 'created_at'];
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

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->getItemsQuery()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        } else {
            $this->selectedIds = [];
        }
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
            'text' => 'Item report is now published.',
            'timer' => 2000,
        ]);
    }

    public function deleteItem(int $itemId): void
    {
        $item = Item::query()->findOrFail($itemId);

        if ($item->user_id !== auth()->id() && ! auth()->user()->can('Items-Delete')) {
            abort(403);
        }

        $item->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$itemId]));

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Item report has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function bulkDelete(array $ids = []): void
    {
        $this->authorize('Items-Delete');

        $cleanIds = array_map('intval', $ids !== [] ? $ids : $this->selectedIds);
        if ($cleanIds === []) {
            return;
        }

        Item::query()->whereIn('id', $cleanIds)->delete();
        $this->selectedIds = [];
        $this->selectAll = false;

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Selected item reports have been deleted.',
            'timer' => 2000,
        ]);
    }

    private function getItemsQuery()
    {
        return Item::query()
            ->with(['category', 'user'])
            ->when($this->onlyMine, fn ($q) => $q->where('user_id', auth()->id()))
            ->when(! auth()->user()->isAdmin(), function ($q): void {
                $q->where(function ($sub): void {
                    $sub->publiclyVisible()->orWhere('user_id', auth()->id());
                });
            })
            ->when($this->search !== '', function ($q): void {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('location', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function with(): array
    {
        return [
            'items' => $this->getItemsQuery()->paginate(10),
            'categories' => Category::query()->orderBy('name')->get(),
            'stats' => [
                'total' => Item::query()->count(),
                'lost' => Item::query()->where('type', 'lost')->count(),
                'found' => Item::query()->where('type', 'found')->count(),
                'pending' => Item::query()->where('status', 'pending_approval')->count(),
                'recovered' => Item::query()->where('status', 'recovered')->count(),
            ],
        ];
    }
};
?>

<div class="items-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Lost &amp; Found Items</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Browse, report, and moderate lost and found listings</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Items-Report-Lost')
                <a
                    href="{{ route('items.report-lost') }}"
                    wire:navigate
                    class="btn-gradient-danger inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.magnifying-glass class="size-4" />
                    <span>Report Lost</span>
                </a>
            @endcan

            @can('Items-Report-Found')
                <a
                    href="{{ route('items.report-found') }}"
                    wire:navigate
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.plus class="size-4" />
                    <span>Report Found</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Colored Stats Cards --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.archive-box class="mr-2 size-4" />
                Total Reports
            </div>
            <div class="cookieDescription">All lost &amp; found items.</div>
            <span class="card-value">{{ $stats['total'] }}</span>
        </div>

        <div class="cookieCard cookieCard--red">
            <div class="cookieHeading">
                <flux:icon.magnifying-glass class="mr-2 size-4" />
                Lost Items
            </div>
            <div class="cookieDescription">Reported missing.</div>
            <span class="card-value">{{ $stats['lost'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                Found Items
            </div>
            <div class="cookieDescription">Reported found.</div>
            <span class="card-value">{{ $stats['found'] }}</span>
        </div>

        <div class="cookieCard cookieCard--orange">
            <div class="cookieHeading">
                <flux:icon.clock class="mr-2 size-4" />
                Pending Approval
            </div>
            <div class="cookieDescription">Awaiting admin review.</div>
            <span class="card-value">{{ $stats['pending'] }}</span>
        </div>

        <div class="cookieCard cookieCard--teal sm:col-span-2 md:col-span-1">
            <div class="cookieHeading">
                <flux:icon.sparkles class="mr-2 size-4" />
                Recovered
            </div>
            <div class="cookieDescription">Returned to owners.</div>
            <span class="card-value">{{ $stats['recovered'] }}</span>
        </div>
    </div>

    {{-- Main Table Container (Instant Alpine Selection) --}}
    <div
        class="mx-3 mb-3 rounded-xl border border-zinc-200 bg-white shadow-xs"
        x-data="{
            selected: [],
            allIds: @js($items->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
            get allSelected() {
                return this.allIds.length > 0 && this.selected.length === this.allIds.length;
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allIds] : [];
            }
        }"
    >
        {{-- Filter Toolbar --}}
        <div class="no-print flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Title, Location..."
                    class="min-w-[180px] flex-1 rounded-md border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none"
                />

                <select wire:model.live="typeFilter" class="rounded-md border border-zinc-300 bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none">
                    <option value="">All Types</option>
                    <option value="lost">Lost</option>
                    <option value="found">Found</option>
                </select>

                <select wire:model.live="categoryFilter" class="rounded-md border border-zinc-300 bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter" class="rounded-md border border-zinc-300 bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none">
                    <option value="">All Statuses</option>
                    <option value="pending_approval">Pending Approval</option>
                    <option value="published">Published</option>
                    <option value="claim_pending">Claim Pending</option>
                    <option value="recovered">Recovered</option>
                    <option value="closed">Closed</option>
                    <option value="rejected">Rejected</option>
                </select>

                <label class="flex items-center gap-2 rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-xs font-medium text-zinc-700 cursor-pointer">
                    <input type="checkbox" wire:model.live="onlyMine" class="template-checkbox" />
                    <span>My Reports Only</span>
                </label>
            </div>

            <div class="flex items-center gap-2">
                @if ($search !== '' || $typeFilter !== '' || $categoryFilter !== '' || $statusFilter !== '' || $onlyMine)
                    <button type="button" wire:click="clearFilters" class="rounded-md border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-100">
                        Reset
                    </button>
                @endif

                @can('Items-Delete')
                    <button
                        type="button"
                        x-cloak
                        x-show="selected.length > 0"
                        @click="confirmBulkDeleteAction('{{ $this->getId() }}', 'bulkDelete', selected, 'items'); selected = []"
                        class="btn-gradient-danger inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold"
                    >
                        <flux:icon.trash class="size-3.5" />
                        <span>Delete (<span x-text="selected.length"></span>)</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[13px]">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="no-print w-9 px-2.5 py-1.5">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleAll($event.target.checked)"
                                class="template-checkbox"
                            />
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('title')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Item Title @if($sortField === 'title') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('type')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Type @if($sortField === 'type') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('category_id')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Category @if($sortField === 'category_id') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('location')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Location @if($sortField === 'location') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('date_occurred')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Date @if($sortField === 'date_occurred') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('status')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Status @if($sortField === 'status') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="no-print px-2.5 py-1.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($items as $item)
                        <tr wire:key="item-row-{{ $item->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="no-print px-2.5 py-1">
                                <input type="checkbox" value="{{ $item->id }}" x-model="selected" class="template-checkbox" />
                            </td>
                            <td class="px-2.5 py-1 leading-tight">
                                <a href="{{ route('items.show', $item) }}" wire:navigate class="font-semibold text-zinc-900 hover:text-teal-700 hover:underline">
                                    {{ $item->title }}
                                </a>
                                <p class="text-[11px] text-zinc-500">By {{ $item->user?->name ?? 'User' }}</p>
                            </td>
                            <td class="px-2.5 py-1">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold uppercase {{ $item->type === 'lost' ? 'bg-rose-500/15 text-rose-700' : 'bg-emerald-500/15 text-emerald-700' }}">
                                    {{ $item->type }}
                                </span>
                            </td>
                            <td class="px-2.5 py-1 font-medium text-zinc-700">{{ $item->category?->name ?? 'Other' }}</td>
                            <td class="px-2.5 py-1 text-zinc-600">{{ $item->location }}</td>
                            <td class="px-2.5 py-1 text-[11px] text-zinc-500">{{ $item->date_occurred->format('M d, Y') }}</td>
                            <td class="px-2.5 py-1">
                                <span class="rounded-full border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-semibold text-zinc-700">
                                    {{ $item->statusLabel() }}
                                </span>
                            </td>
                            <td class="no-print px-2.5 py-1 text-right">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    @if ($item->status === 'pending_approval')
                                        @can('Items-Approve')
                                            <button
                                                type="button"
                                                wire:click="approveItem({{ $item->id }})"
                                                class="global-button px-2.5 py-1 text-[11px]"
                                                title="Approve Found Report"
                                            >
                                                Approve
                                            </button>
                                        @endcan
                                    @endif

                                    @can('Items-View')
                                        <a href="{{ route('items.show', $item) }}" wire:navigate class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100" title="View Item">
                                            <flux:icon.eye class="size-4" />
                                        </a>
                                    @endcan

                                    @if ($item->user_id === auth()->id() || auth()->user()->isAdmin())
                                        <a href="{{ route('items.edit', $item) }}" wire:navigate class="rounded-md p-1.5 text-blue-600 hover:bg-blue-50" title="Edit Item">
                                            <flux:icon.pencil-square class="size-4" />
                                        </a>
                                    @endif

                                    @if ($item->user_id === auth()->id() || auth()->user()->can('Items-Delete'))
                                        <button
                                            type="button"
                                            onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteItem', {{ $item->id }}, 'Are you sure?', 'This item report will be permanently deleted.')"
                                            class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                            title="Delete Item"
                                        >
                                            <flux:icon.trash class="size-4" />
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-sm text-zinc-500">
                                No item reports found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2">
                {{ $items->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
