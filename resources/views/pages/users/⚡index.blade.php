<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Users')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'desc';

    /** @var array<int, int> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    public function mount(): void
    {
        $this->authorize('Users-Page');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['id', 'name', 'email', 'phone', 'is_active', 'created_at'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->getUsersQuery()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        } else {
            $this->selectedIds = [];
        }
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

        $user = User::query()->findOrFail($userId);

        if ($user->hasRole('Super Admin') && ! auth()->user()->hasRole('Super Admin')) {
            $this->dispatch('swal:error', [
                'title' => 'Action Denied',
                'text' => 'Only a Super Admin can delete another Super Admin.',
            ]);

            return;
        }

        $user->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$userId]));

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'User has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function bulkDelete(array $ids = []): void
    {
        $this->authorize('Users-Delete');

        $sourceIds = $ids !== [] ? $ids : $this->selectedIds;
        $cleanIds = collect($sourceIds)
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === auth()->id())
            ->all();

        if ($cleanIds === []) {
            $this->dispatch('swal:error', [
                'title' => 'Nothing Deleted',
                'text' => 'No eligible users were selected.',
            ]);

            return;
        }

        User::query()->whereIn('id', $cleanIds)->delete();
        $this->selectedIds = [];
        $this->selectAll = false;

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Selected users have been deleted.',
            'timer' => 2000,
        ]);
    }

    private function getUsersQuery()
    {
        return User::query()
            ->with('roles')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function with(): array
    {
        return [
            'users' => $this->getUsersQuery()->paginate(10),
            'stats' => [
                'total_users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'admin_users' => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Admin']))->count(),
                'recent_users' => User::query()->where('created_at', '>=', now()->subDays(30))->count(),
            ],
        ];
    }
};
?>

<div class="users-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 dark:text-white sm:text-[15px]">Users</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700 dark:text-teal-400">Manage system users and access</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Users-Create')
                <a
                    href="{{ route('users.create') }}"
                    wire:navigate
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.plus class="size-4" />
                    <span>Add User</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Stats Cards (.cookieCard colored) --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.users class="mr-2 size-4" />
                Total Users
            </div>
            <div class="cookieDescription">All users in system.</div>
            <span class="card-value">{{ $stats['total_users'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.shield-check class="mr-2 size-4" />
                Active
            </div>
            <div class="cookieDescription">Currently active users.</div>
            <span class="card-value">{{ $stats['active_users'] }}</span>
        </div>

        <div class="cookieCard cookieCard--pink">
            <div class="cookieHeading">
                <flux:icon.star class="mr-2 size-4" />
                Admins
            </div>
            <div class="cookieDescription">Admin and super admin.</div>
            <span class="card-value">{{ $stats['admin_users'] }}</span>
        </div>

        <div class="cookieCard cookieCard--orange">
            <div class="cookieHeading">
                <flux:icon.clock class="mr-2 size-4" />
                Recent
            </div>
            <div class="cookieDescription">Added in last 30 days.</div>
            <span class="card-value">{{ $stats['recent_users'] }}</span>
        </div>
    </div>

    {{-- Main Table Container (Instant Alpine Selection) --}}
    <div
        class="mx-3 mb-3 rounded-xl border border-zinc-200 bg-white shadow-xs"
        x-data="{
            selected: [],
            allIds: @js($users->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
            get allSelected() {
                return this.allIds.length > 0 && this.selected.length === this.allIds.length;
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allIds] : [];
            }
        }"
    >
        {{-- Table Toolbar --}}
        <div class="no-print flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative min-w-0 flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Name, Email, Phone..."
                    class="w-full rounded-md border border-zinc-300 bg-zinc-50 py-1.5 pr-8 pl-3 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-[#020F22] focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                />
                @if ($search !== '')
                    <button
                        type="button"
                        wire:click="clearSearch"
                        class="absolute top-1/2 right-2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600"
                    >
                        <flux:icon.x-mark class="size-4" />
                    </button>
                @endif
            </div>

            @can('Users-Delete')
                <button
                    type="button"
                    x-cloak
                    x-show="selected.length > 0"
                    @click="confirmBulkDeleteAction('{{ $this->getId() }}', 'bulkDelete', selected, 'users'); selected = []"
                    class="btn-gradient-danger inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold shadow-xs"
                >
                    <flux:icon.trash class="size-3.5" />
                    <span>Delete Selected (<span x-text="selected.length"></span>)</span>
                </button>
            @endcan
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[13px]">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="no-print w-9 px-2.5 py-1.5">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleAll($event.target.checked)"
                                class="template-checkbox"
                            />
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900 dark:hover:text-white">
                                User name
                                @if ($sortField === 'name')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('email')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900 dark:hover:text-white">
                                Email
                                @if ($sortField === 'email')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('phone')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900 dark:hover:text-white">
                                Phone
                                @if ($sortField === 'phone')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">Role</th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('is_active')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Status
                                @if ($sortField === 'is_active')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('created_at')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900 dark:hover:text-white">
                                Joined
                                @if ($sortField === 'created_at')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="no-print px-2.5 py-1.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($users as $user)
                        <tr wire:key="user-row-{{ $user->id }}" class="transition hover:bg-emerald-50/60">
                            <td class="no-print px-2.5 py-1">
                                <input
                                    type="checkbox"
                                    value="{{ $user->id }}"
                                    x-model="selected"
                                    class="template-checkbox"
                                />
                            </td>
                            <td class="px-2.5 py-1">
                                <div class="flex items-center gap-2">
                                    <flux:avatar :src="$user->avatarUrl()" :name="$user->name" :initials="$user->initials()" size="xs" />
                                    <span class="truncate font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-2.5 py-1 text-zinc-600 dark:text-zinc-300">{{ $user->email }}</td>
                            <td class="px-2.5 py-1 font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $user->phone ?: 'N/A' }}</td>
                            <td class="px-2.5 py-1">
                                @forelse ($user->roles as $role)
                                    <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold">
                                        {{ $role->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-zinc-400">No role</span>
                                @endforelse
                            </td>
                            <td class="px-2.5 py-1">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $user->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-2.5 py-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                {{ $user->created_at?->format('M d, Y') }}
                            </td>
                            <td class="no-print px-2.5 py-1 text-right">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    @can('Users-View')
                                        <a
                                            href="{{ route('users.show', $user) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                                            title="View User"
                                        >
                                            <flux:icon.eye class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Users-Edit')
                                        <a
                                            href="{{ route('users.edit', $user) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-blue-600 hover:bg-blue-50"
                                            title="Edit User"
                                        >
                                            <flux:icon.pencil-square class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Users-Delete')
                                        @if ($user->id !== auth()->id())
                                            <button
                                                type="button"
                                                onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteUser', {{ $user->id }}, 'Are you sure?', 'This user will be permanently deleted.')"
                                                class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                                title="Delete User"
                                            >
                                                <flux:icon.trash class="size-4" />
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2 dark:border-zinc-800">
                {{ $users->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
