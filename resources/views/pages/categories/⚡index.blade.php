<?php

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
    public string $sortField = 'name';

    #[Url]
    public string $sortDirection = 'asc';

    public string $name = '';

    public ?int $editingId = null;

    public function mount(): void
    {
        $this->authorize('Categories-Page');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $allowed = ['id', 'name', 'slug', 'items_count', 'created_at'];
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

    public function editCategory(int $id): void
    {
        $this->authorize('Categories-Manage');
        $cat = Category::query()->findOrFail($id);
        $this->editingId = $cat->id;
        $this->name = $cat->name;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name']);
    }

    public function save(): void
    {
        $this->authorize('Categories-Manage');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique(Category::class, 'name')->ignore($this->editingId)],
        ]);

        if ($this->editingId) {
            Category::query()->findOrFail($this->editingId)->update([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
            ]);
            $msg = 'Category updated successfully.';
        } else {
            Category::query()->create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']),
            ]);
            $msg = 'Category created successfully.';
        }

        $this->reset(['editingId', 'name']);

        $this->dispatch('swal:success', [
            'title' => 'Success!',
            'text' => $msg,
            'timer' => 2000,
        ]);
    }

    public function deleteCategory(int $id): void
    {
        $this->authorize('Categories-Manage');
        $cat = Category::query()->withCount('items')->findOrFail($id);

        if ($cat->items_count > 0) {
            $this->dispatch('swal:error', [
                'title' => 'Cannot Delete',
                'text' => 'This category has existing item reports.',
            ]);

            return;
        }

        $cat->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Category deleted.',
            'timer' => 2000,
        ]);
    }

    public function with(): array
    {
        return [
            'categories' => Category::query()
                ->withCount('items')
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate(10),
            'totalCategories' => Category::query()->count(),
            'usedCategories' => Category::query()->has('items')->count(),
        ];
    }
};
?>

<div class="categories-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Item Categories</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Manage reusable lost &amp; found item categories</p>
        </div>
    </div>

    {{-- Colored Stats Cards --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.tag class="mr-2 size-4" />
                Total Categories
            </div>
            <div class="cookieDescription">Configured item categories.</div>
            <span class="card-value">{{ $totalCategories }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                Active Categories
            </div>
            <div class="cookieDescription">Categories with item reports.</div>
            <span class="card-value">{{ $usedCategories }}</span>
        </div>
    </div>

    <div class="mx-3 mb-3 grid grid-cols-1 gap-3 lg:grid-cols-12">
        @can('Categories-Manage')
            <form wire:submit="save" class="h-fit rounded-xl border border-zinc-200 bg-white p-4 shadow-xs lg:col-span-4 space-y-3">
                <h2 class="text-sm font-bold text-zinc-900">{{ $editingId ? 'Edit Category' : 'Add Category' }}</h2>

                <flux:field>
                    <flux:label>Category Name</flux:label>
                    <flux:input wire:model="name" placeholder="e.g. Electronics" required />
                    <flux:error name="name" />
                </flux:field>

                <div class="flex items-center gap-2">
                    <button type="submit" class="global-button px-4 py-1.5 text-xs font-bold">
                        {{ $editingId ? 'Update' : 'Add Category' }}
                    </button>
                    @if ($editingId)
                        <button type="button" wire:click="cancelEdit" class="rounded-md border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700">
                            Cancel
                        </button>
                    @endif
                </div>
            </form>
        @endcan

        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs lg:col-span-8">
            <div class="border-b border-zinc-200 px-3 py-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Category Name..."
                    class="w-full rounded-md border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 focus:border-[#020F22] focus:outline-none"
                />
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                        <tr>
                            <th class="px-3 py-2">
                                <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                    Name @if($sortField === 'name') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                                </button>
                            </th>
                            <th class="px-3 py-2">
                                <button type="button" wire:click="sortBy('slug')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                    Slug @if($sortField === 'slug') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                                </button>
                            </th>
                            <th class="px-3 py-2">
                                <button type="button" wire:click="sortBy('items_count')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                    Items @if($sortField === 'items_count') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                                </button>
                            </th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($categories as $cat)
                            <tr wire:key="cat-row-{{ $cat->id }}" class="transition hover:bg-emerald-50/60">
                                <td class="px-3 py-1.5 font-semibold text-zinc-900">{{ $cat->name }}</td>
                                <td class="px-3 py-1.5 font-mono text-xs text-zinc-500">{{ $cat->slug }}</td>
                                <td class="px-3 py-1.5 text-sm font-semibold text-zinc-700">{{ $cat->items_count }}</td>
                                <td class="px-3 py-1.5 text-right">
                                    @can('Categories-Manage')
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" wire:click="editCategory({{ $cat->id }})" class="rounded-md p-2 text-blue-600 hover:bg-blue-50" title="Edit">
                                                <flux:icon.pencil-square class="size-4.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteCategory', {{ $cat->id }}, 'Are you sure?', 'Delete this category?')"
                                                class="rounded-md p-2 text-rose-600 hover:bg-rose-50"
                                                title="Delete"
                                            >
                                                <flux:icon.trash class="size-4.5" />
                                            </button>
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-8 text-center text-sm text-zinc-500">No categories found.</td>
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
</div>
