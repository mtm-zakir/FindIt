<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('View User')] class extends Component
{
    public User $user;

    public function mount(User $user): void
    {
        $this->authorize('Users-View');
        $this->user = $user->load(['roles', 'items', 'claims']);
    }

    public function deleteUser(int $userId): void
    {
        $this->authorize('Users-Delete');

        if ($userId === auth()->id()) {
            $this->dispatch('swal:error', [
                'title' => 'Action Denied',
                'text' => 'You cannot delete your own account.',
            ]);

            return;
        }

        User::query()->findOrFail($userId)->delete();

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'User has been deleted.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('users.index', navigate: true);
    }
};
?>

<div class="users-view-page flex flex-1 flex-col gap-3 pb-10">
    {{-- Sticky Page Header (Template Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">View User</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $user->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Manage system users and access</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Users-Edit')
                <a
                    href="{{ route('users.edit', $user) }}"
                    wire:navigate
                    class="btn-gradient-primary wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                >
                    <flux:icon.pencil-square class="size-4" />
                    <span>Edit</span>
                </a>
            @endcan

            @can('Users-Delete')
                @if ($user->id !== auth()->id())
                    <button
                        type="button"
                        onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteUser', {{ $user->id }}, 'Are you sure?', 'You will not be able to recover this user!')"
                        class="btn-gradient-danger wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                    >
                        <flux:icon.trash class="size-4" />
                        <span>Delete</span>
                    </button>
                @endif
            @endcan

            <a
                href="{{ route('users.index') }}"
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
                    <flux:icon.user-circle class="size-4 text-[#020F22]" />
                    <span class="text-sm font-semibold text-zinc-900">User Information</span>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <span class="font-semibold text-zinc-800">Created:</span> {{ $user->created_at?->format('M d, Y h:i A') }}
                    </div>
                    <div>
                        <span class="font-semibold text-zinc-800">Updated:</span> {{ $user->updated_at?->format('M d, Y h:i A') }}
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="relative space-y-4 rounded-lg border border-zinc-200 bg-zinc-50/50 p-5 text-sm">
                    <div class="mb-4 flex flex-col items-center gap-1 sm:absolute sm:top-5 sm:right-5 sm:mb-0">
                        <flux:avatar :src="$user->avatarUrl()" :name="$user->name" :initials="$user->initials()" size="xl" />
                    </div>

                    <div class="flex items-center gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Name</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $user->name }}</span>
                    </div>

                    <div class="flex items-center gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Email</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $user->email }}</span>
                    </div>

                    <div class="flex items-center gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Mobile Number</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $user->phone ?: 'N/A' }}</span>
                    </div>

                    @if ($user->address)
                        <div class="flex items-start gap-3 sm:pr-24">
                            <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Address</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                            <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $user->address }}</span>
                        </div>
                    @endif

                    @if ($user->geo_location)
                        <div class="flex items-start gap-3 sm:pr-24">
                            <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">GPS Geo-Location</span>
                            <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                            <x-geo-location-link :location="$user->geo_location" :title="$user->name . ' — User GPS'" class="text-xs sm:text-sm" />
                        </div>
                    @endif

                    <div class="flex items-start gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Roles</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($user->roles as $role)
                                <span class="badge-gradient-animated inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span class="text-xs text-zinc-400">-</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="flex items-center gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Status</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'bg-emerald-500/15 text-emerald-700' : 'bg-rose-500/15 text-rose-700' }}">
                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3 sm:pr-24">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Activity</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-700 sm:text-sm">
                            {{ $user->items->count() }} Item Reports • {{ $user->claims->count() }} Ownership Claims
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
