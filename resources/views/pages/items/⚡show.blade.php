<?php

use App\Models\Claim;
use App\Models\Item;
use App\Services\ItemMatchingService;
use App\Services\NotificationService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Item Details')] class extends Component
{
    public Item $item;

    public string $ownership_details = '';

    public function mount(Item $item): void
    {
        if (! auth()->user()->isAdmin()) {
            $this->redirectRoute('portal.items.show', $item, navigate: true);

            return;
        }

        if (! auth()->user()->can('Items-View') && ! auth()->user()->can('Portal-Dashboard')) {
            abort(403);
        }

        $this->item = $item->load(['category', 'user', 'claims.user']);
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $view->layout(auth()->user()->isAdmin() ? 'layouts.app' : 'layouts.member');
    }

    public function approveItem(): void
    {
        $this->authorize('Items-Approve');
        $this->item->update(['status' => 'published', 'approved_at' => now()]);
        $this->item->refresh();

        NotificationService::notifyItemStatus($this->item, 'published');
        NotificationService::notifyMatchesForItem($this->item, app(ItemMatchingService::class));

        $this->dispatch('swal:success', [
            'title' => 'Approved!',
            'text' => 'Found-item report is now published.',
            'timer' => 2000,
        ]);
    }

    public function rejectItem(): void
    {
        $this->authorize('Items-Approve');
        $this->item->update(['status' => 'rejected']);
        $this->item->refresh();

        NotificationService::notifyItemStatus($this->item, 'rejected');

        $this->dispatch('swal:success', [
            'title' => 'Rejected',
            'text' => 'Report has been rejected.',
            'timer' => 2000,
        ]);
    }

    public function markRecovered(): void
    {
        if ($this->item->user_id !== auth()->id() && ! auth()->user()->can('Items-Approve')) {
            abort(403);
        }

        $this->item->update(['status' => 'recovered']);
        $this->item->refresh();

        $this->dispatch('swal:success', [
            'title' => 'Recovered!',
            'text' => 'Item marked as recovered.',
            'timer' => 2000,
        ]);
    }

    public function submitClaim(): void
    {
        if ($this->item->user_id === auth()->id()) {
            abort(403, 'You cannot submit an ownership claim on your own report.');
        }

        if (! auth()->user()->can('Claims-Create') && ! auth()->user()->can('Portal-Claims')) {
            abort(403);
        }

        $validated = $this->validate([
            'ownership_details' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $reference = 'CLM-'.now()->format('Y').'-'.strtoupper(Str::random(6));

        Claim::query()->create([
            'item_id' => $this->item->id,
            'user_id' => auth()->id(),
            'claim_reference' => $reference,
            'ownership_details' => $validated['ownership_details'],
            'status' => 'pending',
        ]);

        if ($this->item->status === 'published') {
            $this->item->update(['status' => 'claim_pending']);
        }

        $this->ownership_details = '';
        $this->item->refresh()->load(['claims.user']);

        $this->dispatch('swal:success', [
            'title' => 'Claim Submitted!',
            'text' => "Your claim reference is {$reference}. An admin will review your evidence.",
        ]);
    }

    public function with(ItemMatchingService $matcher): array
    {
        $myClaim = $this->item->claims
            ->where('user_id', auth()->id())
            ->sortByDesc('id')
            ->first();

        return [
            'possibleMatches' => $matcher->findPossibleMatches($this->item),
            'myClaim' => $myClaim,
        ];
    }
};
?>

<div class="items-view-page flex flex-1 flex-col gap-3">
    {{-- Page Header --}}
    @if (auth()->user()->isAdmin())
        <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
    @else
        <div class="mx-auto w-full max-w-6xl px-3 pt-1">
            <div class="flex flex-col gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-3 shadow-xs sm:flex-row sm:items-center sm:justify-between">
    @endif
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">{{ $item->title }}</h1>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item->type === 'lost' ? 'bg-rose-500/15 text-rose-700' : 'bg-emerald-500/15 text-emerald-700' }}">
                    {{ $item->type }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">{{ $item->category?->name ?? 'General' }} • {{ $item->location }}</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @if ($item->status === 'pending_approval')
                @can('Items-Approve')
                    <button type="button" wire:click="approveItem" class="global-button h-7 px-3 text-xs font-bold">
                        Approve
                    </button>
                    <button type="button" wire:click="rejectItem" class="inline-flex h-7 items-center rounded-md bg-rose-600 px-3 text-xs font-bold text-white hover:bg-rose-700">
                        Reject
                    </button>
                @endcan
            @endif

            @if ($item->status !== 'recovered' && ($item->user_id === auth()->id() || auth()->user()->can('Items-Approve')))
                <button type="button" wire:click="markRecovered" class="inline-flex h-7 items-center rounded-md bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-700">
                    Mark Recovered
                </button>
            @endif

            @if ($item->user_id === auth()->id() || auth()->user()->isAdmin())
                <a href="{{ route('items.edit', $item) }}" wire:navigate class="btn-gradient-primary inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold">
                    <flux:icon.pencil-square class="size-4" />
                    <span>Edit</span>
                </a>
            @endif

            <a
                href="{{ auth()->user()->isAdmin() ? route('items.index') : route('home') }}"
                wire:navigate
                class="btn-gradient-black wiggle-on-hover inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold"
            >
                <flux:icon.arrow-left class="size-4" />
                <span>{{ auth()->user()->isAdmin() ? 'Back' : 'Back to Home' }}</span>
            </a>
        </div>
    @if (auth()->user()->isAdmin())
        </div>
    @else
            </div>
        </div>
    @endif

    <div class="mx-auto mb-6 w-full max-w-6xl space-y-4 px-3">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Main Item Details & Protected Image --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs lg:col-span-7 space-y-4">
                <div class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100">
                    @php $imagePaths = $item->allImagePaths(); @endphp
                    @if (count($imagePaths) > 1)
                        <div class="grid grid-cols-1 gap-2 p-2 sm:grid-cols-2">
                            @foreach ($imagePaths as $idx => $path)
                                <img src="{{ route('items.image', ['item' => $item, 'index' => $idx]) }}" alt="{{ $item->title }} ({{ $idx + 1 }})" class="h-56 w-full rounded-md object-cover" />
                            @endforeach
                        </div>
                    @elseif (count($imagePaths) === 1)
                        <img src="{{ route('items.image', $item) }}" alt="{{ $item->title }}" class="h-72 w-full object-cover" />
                    @else
                        <div class="flex h-48 flex-col items-center justify-center text-zinc-400">
                            <flux:icon.photo class="size-12" />
                            <span class="mt-1 text-xs">No photograph attached</span>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                    <span class="rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-xs font-bold text-zinc-800">
                        Status: {{ $item->statusLabel() }}
                    </span>
                    <span class="text-xs text-zinc-500">
                        Occurred on <strong class="text-zinc-800">{{ $item->date_occurred->format('M d, Y') }}</strong>
                    </span>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Full Description</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-700">{{ $item->description }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3 rounded-lg bg-zinc-50 p-3 text-xs">
                    <div>
                        <span class="text-zinc-500">Location</span>
                        <p class="font-semibold text-zinc-900">{{ $item->location }}</p>
                    </div>
                    @if ($item->geo_location)
                        <div>
                            <span class="text-zinc-500">GPS Geo-Location</span>
                            <div class="mt-0.5">
                                <x-geo-location-link :location="$item->geo_location" :title="$item->title . ' — Item GPS'" />
                            </div>
                        </div>
                    @endif
                    <div>
                        <span class="text-zinc-500">Reported By</span>
                        <p class="font-semibold text-zinc-900">{{ $item->user?->name ?? 'Member' }}</p>
                    </div>
                </div>
            </div>

            {{-- Right Column: Posted User Contact, Submit Claim & Possible Matches --}}
            <div class="space-y-4 lg:col-span-5">
                {{-- Posted User Contact Details --}}
                @if ($item->user)
                    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-zinc-900">Posted By</h2>
                                <p class="text-[11px] text-zinc-500">Contact the reporter directly or submit an ownership claim to admin.</p>
                            </div>
                            @if ($item->user_id === auth()->id())
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-[#047857] border border-emerald-200">
                                    Your Report
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 rounded-lg border border-zinc-100 bg-zinc-50/70 p-3">
                            <flux:avatar
                                :src="$item->user->avatarUrl()"
                                :name="$item->user->name"
                                :initials="$item->user->initials()"
                                size="sm"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-zinc-900">{{ $item->user->name }}</p>
                                <p class="truncate text-[11px] text-zinc-600">{{ $item->user->email }}</p>
                                @if ($item->user->phone)
                                    <p class="mt-0.5 font-mono text-[11px] font-semibold text-teal-700">{{ $item->user->phone }}</p>
                                @endif
                                @if ($item->user->address)
                                    <p class="mt-0.5 text-[11px] text-zinc-600"><span class="font-semibold text-zinc-700">Address:</span> {{ $item->user->address }}</p>
                                @endif
                                @if ($item->user->geo_location)
                                    <div class="mt-0.5 text-[11px]">
                                        <span class="font-semibold text-zinc-700">GPS:</span>
                                        <x-geo-location-link :location="$item->user->geo_location" :title="$item->user->name . ' — Reporter GPS'" />
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if ($item->user_id !== auth()->id())
                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="mailto:{{ $item->user->email }}?subject={{ rawurlencode('FindIt: Regarding ' . $item->title) }}"
                                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-emerald-200 hover:bg-emerald-50/70 hover:text-[#047857]"
                                >
                                    <flux:icon.envelope class="size-3.5" />
                                    <span>Email Reporter</span>
                                </a>

                                @if ($item->user->phone)
                                    <a
                                        href="tel:{{ $item->user->phone }}"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50/60 px-3 py-1.5 text-xs font-semibold text-[#047857] transition hover:bg-emerald-100/70"
                                    >
                                        <flux:icon.phone class="size-3.5" />
                                        <span>Call {{ $item->user->phone }}</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Submit Ownership Claim to Admin --}}
                @if (in_array($item->status, ['published', 'claim_pending'], true) && $item->user_id !== auth()->id())
                    @if (auth()->user()->can('Portal-Claims') || auth()->user()->can('Claims-Create'))
                        <form wire:submit="submitClaim" class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs space-y-3">
                            <div>
                                <h2 class="text-base font-bold text-zinc-900">Submit Ownership Claim to Admin</h2>
                                <p class="text-xs text-zinc-500">Provide identifying clues or proof of ownership for admin verification.</p>
                            </div>

                            @if ($myClaim)
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-900">
                                    You already submitted claim <strong class="font-bold">{{ $myClaim->claim_reference }}</strong>
                                    (Status: <strong class="uppercase">{{ $myClaim->status }}</strong>).
                                </div>
                            @endif

                            <flux:field>
                                <flux:label>Ownership Details / Evidence</flux:label>
                                <flux:textarea wire:model="ownership_details" rows="3" placeholder="Enter Ownership Details / Evidence" required />
                                <flux:error name="ownership_details" />
                            </flux:field>

                            <button type="submit" class="global-button w-full justify-center py-2 text-xs font-bold">
                                Submit Ownership Claim
                            </button>
                        </form>
                    @endif
                @endif

                {{-- Possible Automatic Matches --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs space-y-3">
                    <div>
                        <h2 class="text-base font-bold text-zinc-900">Possible Matches</h2>
                        <p class="text-xs text-zinc-500">Suggested opposite-type reports based on category, keywords, location, and date.</p>
                    </div>

                    @forelse ($possibleMatches as $match)
                        <a
                            href="{{ route('items.show', $match['item']) }}"
                            wire:navigate
                            class="block rounded-lg border border-zinc-200 bg-zinc-50/80 p-3 transition hover:border-[#020F22] hover:bg-white"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-zinc-900">{{ $match['item']->title }}</span>
                                <span class="rounded-full bg-teal-500/15 px-2 py-0.5 text-[10px] font-bold text-teal-700">
                                    {{ $match['score'] }}% match
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-zinc-500">
                                {{ ucfirst($match['item']->type) }} • {{ $match['item']->location }} • {{ $match['item']->date_occurred->format('M d, Y') }}
                            </p>
                            <p class="mt-1 text-[10px] font-medium text-zinc-600">
                                {{ implode(' • ', $match['reasons']) }}
                            </p>
                        </a>
                    @empty
                        <p class="py-4 text-center text-xs text-zinc-500">No strong automatic matches found yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
