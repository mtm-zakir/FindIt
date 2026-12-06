<?php

use App\Models\Category;
use App\Models\Item;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Categories')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'desc';

    /** @var array<int, int> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    public function mount(): void
    {
        $this->authorize('Categories-Page');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['id', 'name', 'slug', 'items_count', 'created_at'], true)) {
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
            $this->selectedIds = $this->getCategoriesQuery()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        } else {
            $this->selectedIds = [];
        }
    }

    public function deleteCategory(int $id): void
    {
        $this->authorize('Categories-Delete');

        $category = Category::query()->withCount('items')->findOrFail($id);

        if ($category->items_count > 0) {
            $this->dispatch('swal:error', [
                'title' => 'Cannot Delete',
                'text' => 'This category has existing item reports.',
            ]);

            return;
        }

        $category->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Category has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function bulkDelete(array $ids = []): void
    {
        $this->authorize('Categories-Delete');

        $sourceIds = $ids !== [] ? $ids : $this->selectedIds;
        $cleanIds = collect($sourceIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($cleanIds === []) {
            $this->dispatch('swal:error', [
                'title' => 'Nothing Deleted',
                'text' => 'No categories were selected.',
            ]);

            return;
        }

        $eligibleIds = Category::query()
            ->withCount('items')
            ->whereIn('id', $cleanIds)
            ->get()
            ->filter(fn (Category $category): bool => $category->items_count === 0)
            ->pluck('id')
            ->all();

        if ($eligibleIds === []) {
            $this->dispatch('swal:error', [
                'title' => 'Cannot Delete',
                'text' => 'Selected categories have existing item reports.',
            ]);

            return;
        }

        Category::query()->whereIn('id', $eligibleIds)->delete();
        $this->selectedIds = [];
        $this->selectAll = false;

        $skipped = count($cleanIds) - count($eligibleIds);
        $message = $skipped > 0
            ? count($eligibleIds).' categories deleted ('.$skipped.' skipped because they have item reports).'
            : 'Selected categories have been deleted.';

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => $message,
            'timer' => 2000,
        ]);
    }

    private function getCategoriesQuery()
    {
        return Category::query()
            ->withCount('items')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function with(): array
    {
        return [
            'categories' => $this->getCategoriesQuery()->paginate(10),
            'stats' => [
                'total_categories' => Category::query()->count(),
                'active_categories' => Category::query()->has('items')->count(),
                'unused_categories' => Category::query()->doesntHave('items')->count(),
                'total_items' => Item::query()->count(),
            ],
        ];
    }
};
?>

<div class="categories-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Categories</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Manage reusable lost &amp; found item categories</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Categories-Create')
                <a
                    href="{{ route('categories.create') }}"
                    wire:navigate
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.plus class="size-4" />
                    <span>Add Category</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Stats Cards (.cookieCard colored) --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.tag class="mr-2 size-4" />
                Total Categories
            </div>
            <div class="cookieDescription">All categories in system.</div>
            <span class="card-value">{{ $stats['total_categories'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                Active
            </div>
            <div class="cookieDescription">Categories with item reports.</div>
            <span class="card-value">{{ $stats['active_categories'] }}</span>
        </div>

        <div class="cookieCard cookieCard--yellow">
            <div class="cookieHeading">
                <flux:icon.folder class="mr-2 size-4" />
                Unused
            </div>
            <div class="cookieDescription">Categories without reports yet.</div>
            <span class="card-value">{{ $stats['unused_categories'] }}</span>
        </div>

        <div class="cookieCard cookieCard--teal">
            <div class="cookieHeading">
                <flux:icon.archive-box class="mr-2 size-4" />
                Item Reports
            </div>
            <div class="cookieDescription">Total categorized items.</div>
            <span class="card-value">{{ $stats['total_items'] }}</span>
        </div>
    </div>

    {{-- Main Table Container (Instant Alpine Selection) --}}
    <div
        class="mx-3 mb-3 rounded-xl border border-zinc-200 bg-white shadow-xs"
        x-data="{
            selected: [],
            allIds: @js($categories->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
            get allSelected() {
                return this.allIds.length > 0 && this.selected.length === this.allIds.length;
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allIds] : [];
            }
        }"
    >
        {{-- Table Toolbar --}}
        <div class="no-print flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative min-w-0 flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Name, Slug..."
                    class="w-full rounded-md border border-zinc-300 bg-zinc-50 py-1.5 pr-8 pl-3 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-[#020F22] focus:outline-none"
                />
                @if ($search !== '')
                    <button
                        type="button"
                        wire:click="clearSearch"
                        class="absolute top-1/2 right-2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600"
                    >
                        <flux:icon.x-mark class="size-4" />
                    </button>
                @endif
            </div>

            @can('Categories-Delete')
                <button
                    type="button"
                    x-cloak
                    x-show="selected.length > 0"
                    @click="confirmBulkDeleteAction('{{ $this->getId() }}', 'bulkDelete', selected, 'categories'); selected = []"
                    class="btn-gradient-danger inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold shadow-xs"
                >
                    <flux:icon.trash class="size-3.5" />
                    <span>Delete Selected (<span x-text="selected.length"></span>)</span>
                </button>
            @endcan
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
                            <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Category Name
                                @if ($sortField === 'name')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('slug')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Slug
                                @if ($sortField === 'slug')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('items_count')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Item Reports
                                @if ($sortField === 'items_count')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('created_at')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Created
                                @if ($sortField === 'created_at')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="no-print px-2.5 py-1.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($categories as $category)
                        <tr wire:key="category-row-{{ $category->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="no-print px-2.5 py-1">
                                <input
                                    type="checkbox"
                                    value="{{ $category->id }}"
                                    x-model="selected"
                                    class="template-checkbox"
                                />
                            </td>
                            <td class="px-2.5 py-1 font-semibold text-zinc-900">
                                {{ $category->name }}
                            </td>
                            <td class="px-2.5 py-1 font-mono text-xs text-zinc-600">
                                {{ $category->slug }}
                            </td>
                            <td class="px-2.5 py-1">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $category->items_count > 0 ? 'bg-emerald-500/15 text-emerald-700' : 'bg-zinc-100 text-zinc-600' }}">
                                    {{ $category->items_count }} {{ Str::plural('item', $category->items_count) }}
                                </span>
                            </td>
                            <td class="px-2.5 py-1 text-[11px] text-zinc-500">
                                {{ $category->created_at?->format('M d, Y') }}
                            </td>
                            <td class="no-print px-2.5 py-1 text-right">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    @can('Categories-View')
                                        <a
                                            href="{{ route('categories.show', $category) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                                            title="View Category"
                                        >
                                            <flux:icon.eye class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Categories-Edit')
                                        <a
                                            href="{{ route('categories.edit', $category) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-blue-600 hover:bg-blue-50"
                                            title="Edit Category"
                                        >
                                            <flux:icon.pencil-square class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Categories-Delete')
                                        <button
                                            type="button"
                                            onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteCategory', {{ $category->id }}, 'Are you sure?', 'This category will be permanently deleted.')"
                                            class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                            title="Delete Category"
                                        >
                                            <flux:icon.trash class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-sm text-zinc-500">
                                No categories found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2">
                {{ $categories->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
