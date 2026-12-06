<?php

use App\Models\Category;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('View Category')] class extends Component
{
    public Category $category;

    public function mount(Category $category): void
    {
        $this->authorize('Categories-View');
        $this->category = $category->loadCount('items')->load(['items' => fn ($q) => $q->latest()->limit(5)]);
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

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Category has been deleted.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('categories.index', navigate: true);
    }
};
?>

<div class="categories-view-page flex flex-1 flex-col gap-3 pb-10">
    {{-- Sticky Page Header (Template Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">View Category</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $category->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Manage reusable lost &amp; found item categories</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Categories-Edit')
                <a
                    href="{{ route('categories.edit', $category) }}"
                    wire:navigate
                    class="btn-gradient-primary wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                >
                    <flux:icon.pencil-square class="size-4" />
                    <span>Edit</span>
                </a>
            @endcan

            @can('Categories-Delete')
                <button
                    type="button"
                    onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteCategory', {{ $category->id }}, 'Are you sure?', 'This category will be permanently deleted.')"
                    class="btn-gradient-danger wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                >
                    <flux:icon.trash class="size-4" />
                    <span>Delete</span>
                </button>
            @endcan

            <a
                href="{{ route('categories.index') }}"
                wire:navigate
                class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
            >
                <flux:icon.arrow-left class="size-4" />
                <span>Back</span>
            </a>
        </div>
    </div>

    {{-- Main Card (Template Style) --}}
    <div class="px-3">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex flex-col gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.tag class="size-4 text-[#020F22]" />
                    <span class="text-sm font-semibold text-zinc-900">Category Information</span>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <span class="font-semibold text-zinc-800">Created:</span> {{ $category->created_at?->format('M d, Y h:i A') }}
                    </div>
                    <div>
                        <span class="font-semibold text-zinc-800">Updated:</span> {{ $category->updated_at?->format('M d, Y h:i A') }}
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="space-y-4 rounded-lg border border-zinc-200 bg-zinc-50/50 p-5 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Name</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-semibold text-zinc-900 sm:text-sm">{{ $category->name }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Slug</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="font-mono text-xs font-medium text-zinc-700 sm:text-sm">{{ $category->slug }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Item Reports</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $category->items_count > 0 ? 'bg-emerald-500/15 text-emerald-700' : 'bg-zinc-200/70 text-zinc-700' }}">
                            {{ $category->items_count }} {{ Str::plural('item', $category->items_count) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
