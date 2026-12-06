<?php

use App\Models\Category;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Edit Item')] class extends Component
{
    use WithFileUploads;

    public Item $item;

    public string $type = 'lost';

    public string $title = '';

    public string $category_id = '';

    public string $description = '';

    public string $date_occurred = '';

    public string $location = '';

    public string $geo_location = '';

    public string $status = 'published';

    /** @var list<string> */
    public array $existingImages = [];

    /** @var array<int, mixed> */
    public array $photos = [];

    /** @var array<int, mixed> */
    public array $newPhotos = [];

    public function mount(Item $item): void
    {
        if ($item->user_id !== auth()->id() && ! auth()->user()->can('Items-Edit')) {
            abort(403, 'You are not authorized to edit another user\'s report.');
        }

        $this->item = $item;
        $this->type = $item->type;
        $this->title = $item->title;
        $this->category_id = (string) $item->category_id;
        $this->description = $item->description;
        $this->date_occurred = $item->date_occurred->toDateString();
        $this->location = $item->location;
        $this->geo_location = $item->geo_location ?? '';
        $this->status = $item->status;
        $this->existingImages = $item->allImagePaths();
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $view->layout(auth()->user()->isAdmin() ? 'layouts.app' : 'layouts.member');
    }

    public function updatedNewPhotos(): void
    {
        if ($this->newPhotos !== []) {
            $maxNew = max(0, 10 - count($this->existingImages));
            $this->photos = array_slice(array_merge($this->photos, $this->newPhotos), 0, $maxNew);
            $this->newPhotos = [];
            $this->resetValidation(['photos', 'photos.*', 'newPhotos']);
        }
    }

    public function removeExistingImage(int $index): void
    {
        if (array_key_exists($index, $this->existingImages)) {
            unset($this->existingImages[$index]);
            $this->existingImages = array_values($this->existingImages);
        }

        $this->resetValidation(['photos', 'photos.*']);
    }

    public function removePhoto(int $index): void
    {
        if (array_key_exists($index, $this->photos)) {
            unset($this->photos[$index]);
            $this->photos = array_values($this->photos);
        }

        $this->resetValidation(['photos', 'photos.*']);
    }

    public function save(): void
    {
        if ($this->item->user_id !== auth()->id() && ! auth()->user()->can('Items-Edit')) {
            abort(403);
        }

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
            'geo_location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['pending_approval', 'published', 'claim_pending', 'recovered', 'closed', 'rejected'])],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:4096'],
        ];

        $validated = $this->validate($rules);

        if ($this->type === 'found' && count($this->existingImages) === 0 && count($this->photos) === 0) {
            $this->addError('photos', 'At least one photograph is required for found-item reports.');

            return;
        }

        $newlyStored = collect($this->photos)
            ->map(fn ($file): string => $file->store('items', 'local'))
            ->values()
            ->all();

        $allStoredImages = array_values(array_slice(array_merge($this->existingImages, $newlyStored), 0, 10));

        $data = [
            'title' => $validated['title'],
            'category_id' => $validated['category_id'],
            'description' => $validated['description'],
            'date_occurred' => $validated['date_occurred'],
            'location' => $validated['location'],
            'geo_location' => $validated['geo_location'] ?: null,
            'image_path' => $allStoredImages[0] ?? null,
            'gallery_images' => $allStoredImages !== [] ? $allStoredImages : null,
        ];

        if (auth()->user()->isAdmin()) {
            $data['status'] = $validated['status'];
            if ($validated['status'] === 'published' && ! $this->item->approved_at) {
                $data['approved_at'] = now();
            }
        } elseif (in_array($validated['status'], ['recovered', 'closed'], true)) {
            $data['status'] = $validated['status'];
        }

        $this->item->update($data);

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => $this->type === 'found'
                ? 'Found item report updated successfully.'
                : 'Lost item report updated successfully.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('items.show', ['item' => $this->item->id], navigate: true);
    }

    public function with(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
            'originalImagePaths' => $this->item->allImagePaths(),
        ];
    }
};
?>

<div class="items-edit-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">
                    {{ $type === 'found' ? 'Edit Found Item' : 'Edit Lost Item' }}
                </h1>
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $type === 'found' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                    {{ ucfirst($type) }}
                </span>
            </div>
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

    <form wire:submit="save" class="px-3 space-y-5">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                @if ($type === 'found')
                    <flux:icon.archive-box class="size-4 text-[#047857]" />
                    <span class="text-sm font-semibold text-zinc-900">Found Item Information</span>
                @else
                    <flux:icon.magnifying-glass class="size-4 text-rose-600" />
                    <span class="text-sm font-semibold text-zinc-900">Lost Item Information</span>
                @endif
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
                        <flux:label>{{ $type === 'found' ? 'Date Found' : 'Date Lost' }} <span class="text-rose-500">*</span></flux:label>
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

                    <div
                        class="sm:col-span-2"
                        x-data="{
                            locating: false,
                            geoError: '',
                            async fetchLocation() {
                                this.geoError = '';
                                if (!navigator.geolocation) {
                                    this.geoError = 'Geolocation is not supported by your browser.';
                                    return;
                                }
                                this.locating = true;
                                navigator.geolocation.getCurrentPosition(
                                    async (position) => {
                                        const lat = position.coords.latitude.toFixed(5);
                                        const lon = position.coords.longitude.toFixed(5);
                                        let resolved = `${lat}, ${lon}`;
                                        try {
                                            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`, {
                                                headers: { 'Accept': 'application/json' }
                                            });
                                            if (res.ok) {
                                                const data = await res.json();
                                                const a = data.address || {};
                                                const parts = [
                                                    a.suburb || a.neighbourhood || a.village || a.town || a.city_district,
                                                    a.city || a.county || a.state_district
                                                ].filter(Boolean);
                                                if (parts.length > 0) {
                                                    resolved = `${[...new Set(parts)].join(', ')} (${lat}, ${lon})`;
                                                } else if (data.display_name) {
                                                    resolved = `${data.display_name.split(',').slice(0, 2).join(',').trim()} (${lat}, ${lon})`;
                                                }
                                            }
                                        } catch (e) {
                                            // Keep coordinate fallback
                                        }
                                        $wire.set('geo_location', resolved);
                                        this.locating = false;
                                    },
                                    (err) => {
                                        this.locating = false;
                                        this.geoError = err.code === 1
                                            ? 'Location permission denied. You can skip this optional field.'
                                            : 'Unable to detect location. You can skip this optional field.';
                                    },
                                    { enableHighAccuracy: true, timeout: 10000 }
                                );
                            }
                        }"
                    >
                        <flux:field>
                            <div class="flex items-center justify-between gap-2">
                                <flux:label>GPS Geo-Location <span class="text-zinc-400">(Optional)</span></flux:label>
                                <button
                                    type="button"
                                    @click="fetchLocation()"
                                    :disabled="locating"
                                    class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#047857] transition hover:bg-emerald-100 disabled:opacity-60"
                                    title="Auto-fill GPS geo-location from device"
                                >
                                    <flux:icon.map-pin class="size-3.5" x-show="!locating" />
                                    <svg x-show="locating" x-cloak class="size-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span x-text="locating ? 'Fetching GPS...' : 'Fetch Current Location'"></span>
                                </button>
                            </div>
                            <flux:input wire:model="geo_location" placeholder="Enter GPS Geo-Location or click Fetch Current Location" />
                            <p x-show="geoError" x-cloak x-text="geoError" class="mt-1 text-[11px] font-medium text-rose-600"></p>
                            <flux:error name="geo_location" />
                        </flux:field>
                    </div>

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
                            <flux:label>Description <span class="text-rose-500">*</span></flux:label>
                            <flux:textarea wire:model="description" rows="4" placeholder="Enter Item Description" required />
                            <flux:error name="description" />
                        </flux:field>
                    </div>

                    <div class="sm:col-span-2">
                        <flux:field>
                            <flux:label>
                                Item Photographs
                                @if ($type === 'found')
                                    <span class="text-rose-500">*</span>
                                    <span class="text-rose-600 font-semibold">(At least 1 required, up to 10 photos)</span>
                                @else
                                    <span class="text-zinc-400">(Optional for Lost Reports, up to 10 photos)</span>
                                @endif
                            </flux:label>
                            <input
                                type="file"
                                wire:key="edit-photos-input-{{ count($existingImages) + count($photos) }}"
                                wire:model="newPhotos"
                                multiple
                                accept="image/*"
                                class="block w-full rounded-md border border-zinc-300 bg-zinc-50 p-2 text-xs text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#047857] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                            />
                            <flux:error name="photos" />
                            <flux:error name="photos.*" />

                            @if (count($existingImages) > 0 || count($photos) > 0)
                                <div class="mt-3 flex flex-wrap gap-3">
                                    @foreach ($existingImages as $idx => $storedPath)
                                        @php $origIdx = array_search($storedPath, $originalImagePaths, true); @endphp
                                        <div wire:key="edit-existing-photo-{{ $idx }}" class="relative inline-block">
                                            <img
                                                src="{{ route('items.image', ['item' => $item, 'index' => $origIdx !== false ? $origIdx : 0]) }}"
                                                alt="Attached {{ $idx + 1 }}"
                                                class="h-28 w-40 rounded-lg border border-zinc-200 object-cover shadow-2xs"
                                            />
                                            <button
                                                type="button"
                                                wire:click="removeExistingImage({{ $idx }})"
                                                title="Remove photo"
                                                aria-label="Remove photo"
                                                class="absolute -top-2 -right-2 inline-flex size-6 items-center justify-center rounded-full border border-white bg-rose-600 text-white shadow-md transition hover:bg-rose-700"
                                            >
                                                <flux:icon.x-mark class="size-3.5" />
                                            </button>
                                        </div>
                                    @endforeach

                                    @foreach ($photos as $index => $photo)
                                        <div wire:key="edit-new-photo-{{ $index }}" class="relative inline-block">
                                            <img src="{{ $photo->temporaryUrl() }}" alt="New preview {{ $index + 1 }}" class="h-28 w-40 rounded-lg border border-emerald-300 object-cover shadow-2xs" />
                                            <button
                                                type="button"
                                                wire:click="removePhoto({{ $index }})"
                                                title="Remove photo"
                                                aria-label="Remove photo"
                                                class="absolute -top-2 -right-2 inline-flex size-6 items-center justify-center rounded-full border border-white bg-rose-600 text-white shadow-md transition hover:bg-rose-700"
                                            >
                                                <flux:icon.x-mark class="size-3.5" />
                                            </button>
                                        </div>
                                    @endforeach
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
                    if (!($wire.date_occurred || '').trim()) m.push('{{ $type === 'found' ? 'Date Found' : 'Date Lost' }}');
                    if (!($wire.title || '').trim()) m.push('Item Title');
                    if (!($wire.location || '').trim()) m.push('Location');
                    const desc = ($wire.description || '').trim();
                    if (!desc) m.push('Description');
                    else if (desc.length < 10) m.push('Description (min 10 chars)');
                    @if ($type === 'found')
                        if ((($wire.existingImages || []).length + ($wire.photos || []).length) === 0) m.push('Photograph(s)');
                    @endif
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
