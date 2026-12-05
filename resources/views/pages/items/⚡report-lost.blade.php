<?php

use App\Models\Category;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Report Lost Item')] class extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $category_id = '';

    public string $description = '';

    public string $date_occurred = '';

    public string $location = '';

    public $photo = null;

    public function mount(): void
    {
        $this->authorize('Items-Report-Lost');
        $this->date_occurred = now()->toDateString();
        $this->category_id = (string) (Category::query()->value('id') ?? '');
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->resetValidation('photo');
    }

    public function save(): void
    {
        $this->authorize('Items-Report-Lost');

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $this->photo ? $this->photo->store('items', 'local') : null;

        $item = Item::query()->create([
            'user_id' => auth()->id(),
            'category_id' => $validated['category_id'],
            'type' => 'lost',
            'title' => $validated['title'],
            'description' => $validated['description'],
            'date_occurred' => $validated['date_occurred'],
            'location' => $validated['location'],
            'image_path' => $imagePath,
            'status' => 'published',
            'approved_at' => now(),
        ]);

        $this->dispatch('swal:success', [
            'title' => 'Lost Item Reported!',
            'text' => 'Your lost-item report is now published.',
            'timer' => 2500,
        ]);

        $this->redirectRoute('items.show', ['item' => $item->id], navigate: true);
    }

    public function with(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
        ];
    }
};
?>

<div class="items-report-lost-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Report Lost Item</h1>
                <span class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-700">Lost</span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Lost-item reports are published immediately for community matching</p>
        </div>

        <a
            href="{{ route('items.index') }}"
            wire:navigate
            class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
        >
            <flux:icon.arrow-left class="size-4" />
            <span>Back</span>
        </a>
    </div>

    <form wire:submit="save" class="px-3 space-y-5">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                <flux:icon.magnifying-glass class="size-4 text-rose-600" />
                <span class="text-sm font-semibold text-zinc-900">Lost Item Information</span>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Category <span class="text-rose-500">*</span></flux:label>
                        <flux:select wire:model="category_id">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="category_id" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Date Lost <span class="text-rose-500">*</span></flux:label>
                        <flux:input type="date" wire:model="date_occurred" max="{{ now()->toDateString() }}" required />
                        <flux:error name="date_occurred" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Item Title <span class="text-rose-500">*</span></flux:label>
                        <flux:input wire:model="title" placeholder="Enter Item Title" required />
                        <flux:error name="title" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Location (City / Area in Sri Lanka) <span class="text-rose-500">*</span></flux:label>
                        <flux:input wire:model="location" placeholder="Enter Location" required />
                        <flux:error name="location" />
                    </flux:field>

                    <div class="sm:col-span-2">
                        <flux:field>
                            <flux:label>Description <span class="text-rose-500">*</span></flux:label>
                            <flux:textarea wire:model="description" rows="4" placeholder="Enter Item Description" required />
                            <flux:error name="description" />
                        </flux:field>
                    </div>

                    <div class="sm:col-span-2">
                        <flux:field>
                            <flux:label>
                                Item Photograph
                                <span class="text-zinc-400">(Optional for Lost Reports)</span>
                            </flux:label>
                            <input
                                type="file"
                                wire:key="lost-photo-input-{{ $photo ? 'filled' : 'empty' }}"
                                wire:model="photo"
                                accept="image/*"
                                class="block w-full rounded-md border border-zinc-300 bg-zinc-50 p-2 text-xs text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#047857] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                            />
                            <flux:error name="photo" />

                            @if ($photo)
                                <div class="relative mt-2 inline-block">
                                    <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="h-32 w-48 rounded-lg border border-zinc-200 object-cover" />
                                    <button
                                        type="button"
                                        wire:click="removePhoto"
                                        title="Remove photo"
                                        aria-label="Remove photo"
                                        class="absolute -top-2 -right-2 inline-flex size-6 items-center justify-center rounded-full border border-white bg-rose-600 text-white shadow-md transition hover:bg-rose-700"
                                    >
                                        <flux:icon.x-mark class="size-3.5" />
                                    </button>
                                </div>
                            @endif
                        </flux:field>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fixed Bottom Action Bar --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    if (!($wire.category_id || '').toString().trim()) m.push('Category');
                    if (!($wire.date_occurred || '').trim()) m.push('Date Lost');
                    if (!($wire.title || '').trim()) m.push('Item Title');
                    if (!($wire.location || '').trim()) m.push('Location');
                    const desc = ($wire.description || '').trim();
                    if (!desc) m.push('Description');
                    else if (desc.length < 10) m.push('Description (min 10 chars)');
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
                        <span>Report Lost Item Now</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
