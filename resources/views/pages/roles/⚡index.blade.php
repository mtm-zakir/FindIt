<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] #[Title('Roles')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sortField = 'id';

    #[Url]
    public string $sortDirection = 'asc';

    /** @var array<int, int> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    public function mount(): void
    {
        $this->authorize('Roles-Page');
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
        if (! in_array($field, ['id', 'name', 'guard_name', 'permissions_count', 'users_count', 'created_at'], true)) {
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
            $this->selectedIds = $this->getRolesQuery()
                ->where('name', '!=', 'Super Admin')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        } else {
            $this->selectedIds = [];
        }
    }

    public function deleteRole(int $roleId): void
    {
        $this->authorize('Roles-Delete');

        $role = Role::query()->findOrFail($roleId);

        if ($role->name === 'Super Admin') {
            $this->dispatch('swal:error', [
                'title' => 'Action Denied',
                'text' => 'The Super Admin role cannot be deleted.',
            ]);

            return;
        }

        $role->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$roleId]));

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Role has been deleted.',
            'timer' => 2000,
        ]);
    }

    public function bulkDelete(array $ids = []): void
    {
        $this->authorize('Roles-Delete');

        $superAdminId = Role::query()->where('name', 'Super Admin')->value('id');

        $sourceIds = $ids !== [] ? $ids : $this->selectedIds;
        $cleanIds = collect($sourceIds)
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $superAdminId)
            ->all();

        if ($cleanIds === []) {
            $this->dispatch('swal:error', [
                'title' => 'Nothing Deleted',
                'text' => 'No deletable roles were selected.',
            ]);

            return;
        }

        Role::query()->whereIn('id', $cleanIds)->delete();
        $this->selectedIds = [];
        $this->selectAll = false;

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Selected roles have been deleted.',
            'timer' => 2000,
        ]);
    }

    private function getRolesQuery()
    {
        return Role::query()
            ->withCount(['permissions', 'users'])
            ->when($this->search !== '', function ($query): void {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function with(): array
    {
        return [
            'roles' => $this->getRolesQuery()->paginate(10),
            'stats' => [
                'total_roles' => Role::query()->count(),
                'roles_with_permissions' => Role::query()->has('permissions')->count(),
                'empty_roles' => Role::query()->doesntHave('permissions')->count(),
                'total_permissions' => Permission::query()->count(),
            ],
        ];
    }
};
?>

<div class="roles-index-page flex flex-1 flex-col gap-2">
    {{-- Sticky Page Header --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 dark:text-white sm:text-[15px]">Roles</h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700 dark:text-teal-400">Manage system roles and permissions</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Roles-Create')
                <a
                    href="{{ route('roles.create') }}"
                    wire:navigate
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
                >
                    <flux:icon.plus class="size-4" />
                    <span>Add Role</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Stats Cards (.cookieCard colored) --}}
    <div class="grid w-full grid-cols-1 gap-2 px-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="cookieCard cookieCard--blue">
            <div class="cookieHeading">
                <flux:icon.shield-check class="mr-2 size-4" />
                Total Roles
            </div>
            <div class="cookieDescription">Configured access roles.</div>
            <span class="card-value">{{ $stats['total_roles'] }}</span>
        </div>

        <div class="cookieCard cookieCard--green">
            <div class="cookieHeading">
                <flux:icon.check-circle class="mr-2 size-4" />
                With Permissions
            </div>
            <div class="cookieDescription">Roles with assigned permissions.</div>
            <span class="card-value">{{ $stats['roles_with_permissions'] }}</span>
        </div>

        <div class="cookieCard cookieCard--orange">
            <div class="cookieHeading">
                <flux:icon.exclamation-circle class="mr-2 size-4" />
                Empty Roles
            </div>
            <div class="cookieDescription">Roles with zero permissions.</div>
            <span class="card-value">{{ $stats['empty_roles'] }}</span>
        </div>

        <div class="cookieCard cookieCard--teal">
            <div class="cookieHeading">
                <flux:icon.key class="mr-2 size-4" />
                Total Permissions
            </div>
            <div class="cookieDescription">System permission rules.</div>
            <span class="card-value">{{ $stats['total_permissions'] }}</span>
        </div>
    </div>

    {{-- Main Table Container (Instant Alpine Selection) --}}
    <div
        class="mx-3 mb-3 rounded-xl border border-zinc-200 bg-white shadow-xs"
        x-data="{
            selected: [],
            allIds: @js($roles->where('name', '!=', 'Super Admin')->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
            get allSelected() {
                return this.allIds.length > 0 && this.selected.length === this.allIds.length;
            },
            toggleAll(checked) {
                this.selected = checked ? [...this.allIds] : [];
            }
        }"
    >
        {{-- Toolbar --}}
        <div class="no-print flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative min-w-0 flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by Role Name..."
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

            @can('Roles-Delete')
                <button
                    type="button"
                    x-cloak
                    x-show="selected.length > 0"
                    @click="confirmBulkDeleteAction('{{ $this->getId() }}', 'bulkDelete', selected, 'roles'); selected = []"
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
                                Role Name
                                @if ($sortField === 'name')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('guard_name')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Guard @if($sortField === 'guard_name') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('permissions_count')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Permissions @if($sortField === 'permissions_count') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('users_count')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900">
                                Users @if($sortField === 'users_count') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </button>
                        </th>
                        <th class="px-2.5 py-1.5">
                            <button type="button" wire:click="sortBy('created_at')" class="flex items-center gap-1 font-semibold uppercase hover:text-zinc-900 dark:hover:text-white">
                                Created
                                @if ($sortField === 'created_at')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </button>
                        </th>
                        <th class="no-print px-2.5 py-1.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($roles as $role)
                        <tr wire:key="role-row-{{ $role->id }}" class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                            <td class="no-print px-2.5 py-1">
                                @if ($role->name !== 'Super Admin')
                                    <input
                                        type="checkbox"
                                        value="{{ $role->id }}"
                                        x-model="selected"
                                        class="template-checkbox"
                                    />
                                @endif
                            </td>
                            <td class="px-2.5 py-1">
                                <span class="font-semibold text-zinc-900">
                                    {{ $role->name }}
                                </span>
                            </td>
                            <td class="px-2.5 py-1 font-mono text-[11px] text-zinc-500 dark:text-zinc-400">{{ $role->guard_name }}</td>
                            <td class="px-2.5 py-1">
                                <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $role->permissions_count }} permissions
                                </span>
                            </td>
                            <td class="px-2.5 py-1 text-[11px] font-medium text-zinc-600 dark:text-zinc-300">
                                {{ $role->users_count }} users
                            </td>
                            <td class="px-2.5 py-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                                {{ $role->created_at?->format('M d, Y') }}
                            </td>
                            <td class="no-print px-2.5 py-1 text-right">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    @can('Roles-View')
                                        <a
                                            href="{{ route('roles.show', $role) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900"
                                            title="View Role"
                                        >
                                            <flux:icon.eye class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Roles-Edit')
                                        <a
                                            href="{{ route('roles.edit', $role) }}"
                                            wire:navigate
                                            class="rounded-md p-1.5 text-blue-600 hover:bg-blue-50"
                                            title="Edit Role"
                                        >
                                            <flux:icon.pencil-square class="size-4" />
                                        </a>
                                    @endcan

                                    @can('Roles-Delete')
                                        @if ($role->name !== 'Super Admin')
                                            <button
                                                type="button"
                                                onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteRole', {{ $role->id }}, 'Are you sure?', 'This role will be permanently deleted.')"
                                                class="rounded-md p-1.5 text-rose-600 hover:bg-rose-50"
                                                title="Delete Role"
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
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                No roles found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="border-t border-zinc-200 px-3 py-2 dark:border-zinc-800">
                {{ $roles->links('vendor.livewire.template-pagination') }}
            </div>
        @endif
    </div>
</div>
