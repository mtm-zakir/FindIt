<?php

use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] #[Title('View Role')] class extends Component
{
    public Role $role;

    public function mount(Role $role): void
    {
        $this->authorize('Roles-View');
        $this->role = $role->load(['permissions', 'users']);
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

        $this->dispatch('swal:success', [
            'title' => 'Deleted!',
            'text' => 'Role has been deleted.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('roles.index', navigate: true);
    }

    public function with(): array
    {
        return [
            'groupedPermissions' => $this->role->permissions->groupBy(fn (Permission $permission): string => Str::before($permission->name, '-')),
        ];
    }
};
?>

<div class="roles-view-page flex flex-1 flex-col gap-3 pb-10">
    {{-- Sticky Page Header (Template Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">View Role</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $role->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Manage system roles and permissions</p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-1.5">
            @can('Roles-Edit')
                <a
                    href="{{ route('roles.edit', $role) }}"
                    wire:navigate
                    class="btn-gradient-primary wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                >
                    <flux:icon.pencil-square class="size-4" />
                    <span>Edit</span>
                </a>
            @endcan

            @can('Roles-Delete')
                @if ($role->name !== 'Super Admin')
                    <button
                        type="button"
                        onclick="confirmDeleteAction('{{ $this->getId() }}', 'deleteRole', {{ $role->id }}, 'Are you sure?', 'You will not be able to recover this role!')"
                        class="btn-gradient-danger wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold"
                    >
                        <flux:icon.trash class="size-4" />
                        <span>Delete</span>
                    </button>
                @endif
            @endcan

            <a
                href="{{ route('roles.index') }}"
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
                    <flux:icon.shield-check class="size-4 text-[#020F22]" />
                    <span class="text-sm font-semibold text-zinc-900">Role Information</span>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <span class="font-semibold text-zinc-800">Created:</span> {{ $role->created_at?->format('M d, Y h:i A') }}
                    </div>
                    <div>
                        <span class="font-semibold text-zinc-800">Updated:</span> {{ $role->updated_at?->format('M d, Y h:i A') }}
                    </div>
                </div>
            </div>

            <div class="p-6">
                <div class="space-y-4 rounded-lg border border-zinc-200 bg-zinc-50/50 p-5 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Role Name</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $role->name }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Guard Name</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="font-mono text-xs font-medium text-zinc-900 sm:text-sm">{{ $role->guard_name }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Assigned Users</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <span class="text-xs font-medium text-zinc-900 sm:text-sm">{{ $role->users()->count() }} users</span>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="w-36 shrink-0 text-left text-xs font-semibold text-zinc-500 sm:w-40 sm:text-sm">Permissions</span>
                        <span class="w-4 shrink-0 text-center text-xs font-semibold text-zinc-400 sm:text-sm">:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($role->permissions as $permission)
                                <span class="badge-gradient-animated inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $permission->name }}
                                </span>
                            @empty
                                <span class="text-xs text-zinc-400">-</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
