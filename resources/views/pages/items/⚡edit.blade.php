<?php

use App\Models\Category;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Edit Item Report')] class extends Component
{
    use WithFileUploads;

    public Item $item;

    public string $type = 'lost';

    public string $title = '';

    public string $category_id = '';

    public string $description = '';

    public string $date_occurred = '';

    public string $location = '';

    public string $status = 'published';

    public $photo = null;

    public function mount(Item $item): void
    {
        if ($item->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            abort(403, 'You are not authorized to edit another user\'s report.');
        }

        $this->item = $item;
        $this->type = $item->type;
        $this->title = $item->title;
        $this->category_id = (string) $item->category_id;
        $this->description = $item->description;
        $this->date_occurred = $item->date_occurred->toDateString();
        $this->location = $item->location;
        $this->status = $item->status;
    }

    public function save(): void
    {
        if ($this->item->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $this->validate([
            'type' => ['required', Rule::in(['lost', 'found'])],
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['pending_approval', 'published', 'claim_pending', 'recovered', 'closed', 'rejected'])],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $data = [
            'type' => $validated['type'],
            'title' => $validated['title'],
            'category_id' => $validated['category_id'],
            'description' => $validated['description'],
            'date_occurred' => $validated['date_occurred'],
            'location' => $validated['location'],
        ];

        if (auth()->user()->isAdmin()) {
            $data['status'] = $validated['status'];
            if ($validated['status'] === 'published' && ! $this->item->approved_at) {
                $data['approved_at'] = now();
            }
        } elseif (in_array($validated['status'], ['recovered', 'closed'], true)) {
            $data['status'] = $validated['status'];
        }

        if ($this->photo) {
            $data['image_path'] = $this->photo->store('items', 'local');
        }

        $this->item->update($data);

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => 'Item report updated successfully.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('items.show', ['item' => $this->item->id], navigate: true);
    }

    public function with(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
        ];
    }
};
?>

<div class="items-edit-page flex flex-1 flex-col gap-3">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Edit Item Report</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">{{ $item->title }}</p>
        </div>

        <a
            href="{{ route('items.show', $item) }}"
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
                <flux:icon.pencil-square class="size-4 text-[#020F22]" />
                <span class="text-sm font-semibold text-zinc-900">Edit Item Report Information</span>
            </div>

            <div class="p-6 space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <flux:field>
                <flux:label>Report Type</flux:label>
                <flux:select wire:model="type">
                    <option value="lost">Lost Item</option>
                    <option value="found">Found Item</option>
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
                    <flux:input wire:model="title" placeholder="Enter Item Title" required />
                    <flux:error name="title" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Date Occurred</flux:label>
                <flux:input type="date" wire:model="date_occurred" max="{{ now()->toDateString() }}" required />
                <flux:error name="date_occurred" />
            </flux:field>

            <flux:field>
                <flux:label>Location</flux:label>
                <flux:input wire:model="location" placeholder="Enter Location" required />
                <flux:error name="location" />
            </flux:field>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>Status</flux:label>
                    <flux:select wire:model="status">
                        @if (auth()->user()->isAdmin())
                            <option value="pending_approval">Pending Approval</option>
                            <option value="published">Published</option>
                            <option value="claim_pending">Claim Pending</option>
                            <option value="recovered">Recovered</option>
                            <option value="closed">Closed</option>
                            <option value="rejected">Rejected</option>
                        @else
                            <option value="{{ $item->status }}">{{ $item->statusLabel() }}</option>
                            <option value="recovered">Mark as Recovered</option>
                            <option value="closed">Withdraw / Close</option>
                        @endif
                    </flux:select>
                    <flux:error name="status" />
                </flux:field>
            </div>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>Description</flux:label>
                    <flux:textarea wire:model="description" rows="4" placeholder="Enter Item Description" required />
                    <flux:error name="description" />
                </flux:field>
            </div>

            <div class="sm:col-span-2">
                <flux:field>
                    <flux:label>Replace Photograph (Optional)</flux:label>
                    <input
                        type="file"
                        wire:model="photo"
                        accept="image/*"
                        class="block w-full rounded-md border border-zinc-300 bg-zinc-50 p-2 text-xs text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#020F22] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    />
                    <flux:error name="photo" />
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
