<?php

use App\Models\Category;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Report Lost or Found Item')] class extends Component
{
    use WithFileUploads;

    public string $type = 'lost';

    public string $title = '';

    public string $category_id = '';

    public string $description = '';

    public string $date_occurred = '';

    public string $location = '';

    public $photo = null;

    public function mount(): void
    {
        $this->authorize('Items-Create');
        $this->date_occurred = now()->toDateString();
        $this->category_id = (string) (Category::query()->value('id') ?? '');
    }

    public function save(): void
    {
        $this->authorize('Items-Create');

        $validated = $this->validate([
            'type' => ['required', Rule::in(['lost', 'found'])],
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
            'photo' => [
                $this->type === 'found' ? 'required' : 'nullable',
                'image',
                'max:4096',
            ],
        ], [
            'photo.required' => 'A photograph is required when submitting a found-item report.',
        ]);

        $imagePath = $this->photo ? $this->photo->store('items', 'local') : null;

        $isFound = $validated['type'] === 'found';
        $status = $isFound ? 'pending_approval' : 'published';

        $item = Item::query()->create([
            'user_id' => auth()->id(),
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'date_occurred' => $validated['date_occurred'],
            'location' => $validated['location'],
            'image_path' => $imagePath,
            'status' => $status,
            'approved_at' => $isFound ? null : now(),
        ]);

        $this->dispatch('swal:success', [
            'title' => 'Report Submitted!',
            'text' => $isFound
                ? 'Your found-item report has been submitted for Admin approval.'
                : 'Your lost-item report is now published.',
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

<div class="items-create-page flex flex-1 flex-col gap-3">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Report Lost or Found Item</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Found-item reports require a photograph and admin approval</p>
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

    <form wire:submit="save" class="px-3 pb-20">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                <flux:icon.archive-box class="size-4 text-[#020F22]" />
                <span class="text-sm font-semibold text-zinc-900">Item Report Information</span>
            </div>

            <div class="p-6 space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <flux:field>
                <flux:label>Report Type</flux:label>
                <flux:select wire:model.live="type">
                    <option value="lost">Lost Item (I lost this)</option>
                    <option value="found">Found Item (I found this)</option>
                </flux:select>
                <flux:error name="type" />
            </flux:field>

            <flux:field>
                <flux:label>Category</flux:label>
                <flux:select wire:model="category_id">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
                <flux:error name="category_id" />
            </flux:field>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>Item Title</flux:label>
                    <flux:input wire:model="title" placeholder="e.g. Samsung Galaxy A54 (Navy Blue)" required />
                    <flux:error name="title" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Date {{ $type === 'lost' ? 'Lost' : 'Found' }}</flux:label>
                <flux:input type="date" wire:model="date_occurred" max="{{ now()->toDateString() }}" required />
                <flux:error name="date_occurred" />
            </flux:field>

            <flux:field>
                <flux:label>Location (City / Area in Sri Lanka)</flux:label>
                <flux:input wire:model="location" placeholder="e.g. Colombo Fort, Kandy, Nawalapitiya" required />
                <flux:error name="location" />
            </flux:field>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>Description</flux:label>
                    <flux:textarea wire:model="description" rows="4" placeholder="Describe color, brand, condition, or where it was last seen (avoid sharing full NIC/serial numbers publicly)..." required />
                    <flux:error name="description" />
                </flux:field>
            </div>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>
                        Item Photograph
                        @if ($type === 'found')
                            <span class="text-rose-600 font-bold">* (Required for Found Reports)</span>
                        @else
                            <span class="text-zinc-400">(Optional for Lost Reports)</span>
                        @endif
                    </flux:label>
                    <input
                        type="file"
                        wire:model="photo"
                        accept="image/*"
                        class="block w-full rounded-md border border-zinc-300 bg-zinc-50 p-2 text-xs text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#020F22] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    />
                    <flux:error name="photo" />
                    <div wire:loading wire:target="photo" class="mt-1 text-xs text-teal-700">Uploading photograph...</div>
                </flux:field>
            </div>
        </div>

            </div>
        </div>

        {{-- Sticky Bottom Action Bar (Template Style) --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    if (!($wire.title || '').trim()) m.push('Item Title');
                    if (!($wire.category_id || '').toString().trim()) m.push('Category');
                    if (!($wire.date_occurred || '').trim()) m.push('Date');
                    if (!($wire.location || '').trim()) m.push('Location');
                    if (!($wire.description || '').trim() || ($wire.description || '').trim().length < 10) m.push('Description (10+ chars)');
                    if ($wire.type === 'found' && !$wire.photo) m.push('Photograph');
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
                        <span>Create Now</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
