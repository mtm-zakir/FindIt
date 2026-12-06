<?php

use App\Models\Claim;
use App\Services\NotificationService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Edit Claim')] class extends Component
{
    public Claim $claim;

    public string $ownership_details = '';

    public string $status = 'pending';

    public string $admin_notes = '';

    public function mount(Claim $claim): void
    {
        $this->authorize('Claims-Edit');

        if (! auth()->user()->isAdmin() && $claim->user_id !== auth()->id()) {
            abort(403);
        }

        $this->claim = $claim->load(['item', 'user']);
        $this->ownership_details = $claim->ownership_details;
        $this->status = $claim->status;
        $this->admin_notes = $claim->admin_notes ?? '';
    }

    public function save(): void
    {
        $this->authorize('Claims-Edit');

        if (! auth()->user()->isAdmin() && $this->claim->user_id !== auth()->id()) {
            abort(403);
        }

        $isReviewer = auth()->user()->can('Claims-Approval');

        $rules = [
            'ownership_details' => ['required', 'string', 'min:10', 'max:2000'],
        ];

        if ($isReviewer) {
            $rules['status'] = ['required', Rule::in(['pending', 'approved', 'rejected'])];
            $rules['admin_notes'] = ['nullable', 'string', 'max:1000'];
        }

        $validated = $this->validate($rules);

        $data = [
            'ownership_details' => $validated['ownership_details'],
        ];

        if ($isReviewer) {
            $data['status'] = $validated['status'];
            $data['admin_notes'] = $validated['admin_notes'] ?: null;

            if ($validated['status'] !== 'pending') {
                $data['reviewed_by'] = auth()->id();
                $data['reviewed_at'] = now();
            }
        }

        $this->claim->update($data);

        if ($isReviewer && $validated['status'] === 'approved' && $this->claim->item) {
            $this->claim->item->update(['status' => 'recovered']);
        }

        if ($isReviewer && in_array($validated['status'], ['approved', 'rejected'], true)) {
            NotificationService::notifyClaimStatus($this->claim->fresh('item'));
        }

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => "Claim {$this->claim->claim_reference} updated successfully.",
            'timer' => 2500,
        ]);

        $this->redirectRoute('claims.index', navigate: true);
    }
};
?>

<div class="claims-edit-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Edit Claim</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $claim->claim_reference }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">
                Item: {{ $claim->item?->title ?? 'Deleted Item' }} &bull; Claimant: {{ $claim->user?->name ?? 'User' }}
            </p>
        </div>

        <a
            href="{{ route('claims.index') }}"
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
                <flux:icon.document-check class="size-4 text-[#047857]" />
                <span class="text-sm font-semibold text-zinc-900">Claim Information</span>
            </div>

            <div class="p-6 space-y-5">
                <flux:field>
                    <flux:label>Ownership Details / Evidence <span class="text-rose-500">*</span></flux:label>
                    <flux:textarea
                        wire:model="ownership_details"
                        rows="4"
                        placeholder="Enter Ownership Details / Evidence"
                        required
                    />
                    <flux:error name="ownership_details" />
                </flux:field>

                @can('Claims-Approval')
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>Claim Status <span class="text-rose-500">*</span></flux:label>
                            <flux:select wire:model="status">
                                <option value="pending">Pending Review</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </flux:select>
                            <flux:error name="status" />
                        </flux:field>

                        <flux:field>
                            <flux:label>Admin Notes</flux:label>
                            <flux:input wire:model="admin_notes" placeholder="Enter Admin Notes" />
                            <flux:error name="admin_notes" />
                        </flux:field>
                    </div>
                @endcan
            </div>
        </div>

        {{-- Fixed Bottom Action Bar --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    const details = ($wire.ownership_details || '').trim();
                    if (!details) m.push('Ownership Details');
                    else if (details.length < 10) m.push('Ownership Details (min 10 chars)');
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
