<?php

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Edit Category')] class extends Component
{
    public Category $category;

    public string $name = '';

    public function mount(Category $category): void
    {
        $this->authorize('Categories-Manage');
        $this->category = $category;
        $this->name = $category->name;
    }

    public function save(): void
    {
        $this->authorize('Categories-Manage');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique(Category::class, 'name')->ignore($this->category->id)],
        ]);

        $this->category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => 'Category updated successfully.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('categories.index', navigate: true);
    }
};
?>

<div class="categories-edit-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Edit Category</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $category->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Update category name and URL slug</p>
        </div>

        <a
            href="{{ route('categories.index') }}"
            wire:navigate
            class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
        >
            <flux:icon.arrow-left class="size-4" />
            <span>Back</span>
        </a>
    </div>

    {{-- Form Card (Template Style) --}}
    <form wire:submit="save" class="px-3 space-y-5">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                <flux:icon.tag class="size-4 text-[#020F22]" />
                <span class="text-sm font-semibold text-zinc-900">Category Information</span>
            </div>

            <div class="grid grid-cols-1 gap-4 p-6 md:grid-cols-2">
                <flux:field>
                    <flux:label>Category Name <span class="text-rose-500">*</span></flux:label>
                    <flux:input wire:model="name" placeholder="Enter Category Name" required autofocus />
                    <flux:error name="name" />
                </flux:field>

                <flux:field>
                    <flux:label>URL Slug (Auto-generated)</flux:label>
                    <input
                        type="text"
                        readonly
                        x-data
                        :value="($wire.name || '').toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-')"
                        placeholder="Auto-generated Slug"
                        class="w-full rounded-lg border border-zinc-200 bg-zinc-100 px-3 py-2 font-mono text-sm text-zinc-500 focus:outline-none"
                    />
                </flux:field>
            </div>
        </div>

        {{-- Sticky Bottom Action Bar (Exact match to Users Edit) --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    if (!($wire.name || '').trim()) m.push('Category Name');
                    return m;
                },
                get isReady() {
                    return this.missing.length === 0;
                }
            }"
        >
            <div class="flex items-center justify-between gap-3">
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors"
                    :class="isReady ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'"
                    x-text="isReady ? 'All Ready!' : 'Missing: ' + missing.join(', ')"
                ></span>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        :disabled="!isReady"
                        :class="isReady ? 'global-button h-8 gap-1.5 px-4 text-[13px] font-bold' : 'inline-flex h-8 cursor-not-allowed items-center gap-1.5 rounded-md bg-zinc-200 px-4 text-[13px] font-bold text-zinc-500 opacity-70'"
                    >
                        <flux:icon.check class="size-4" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
