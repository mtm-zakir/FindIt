<?php

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

new #[Layout('layouts.app')] #[Title('Edit Role')] class extends Component
{
    public Role $role;

    public string $name = '';

    public string $permissionSearch = '';

    /** @var array<int, int> */
    public array $selectedPermissions = [];

    public function mount(Role $role): void
    {
        $this->authorize('Roles-Edit');

        $this->role = $role;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions()->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function selectAllPermissions(): void
    {
        $this->selectedPermissions = Permission::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function clearAllPermissions(): void
    {
        $this->selectedPermissions = [];
    }

    public function toggleModule(string $module): void
    {
        $moduleIds = Permission::query()
            ->where('name', 'like', $module.'-%')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $current = array_map('intval', $this->selectedPermissions);
        $allSelected = count(array_intersect($moduleIds, $current)) === count($moduleIds);

        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($current, $moduleIds));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($current, $moduleIds)));
        }
    }

    public function save(): void
    {
        $this->authorize('Roles-Edit');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(Role::class, 'name')->ignore($this->role->id)],
            'selectedPermissions' => ['required', 'array', 'min:1'],
            'selectedPermissions.*' => ['integer', Rule::exists(Permission::class, 'id')],
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->role->update([
            'name' => $this->role->name === 'Super Admin' ? 'Super Admin' : $validated['name'],
        ]);

        $permissions = Permission::query()->whereIn('id', $validated['selectedPermissions'])->get();
        $this->role->syncPermissions($permissions);

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => 'Role updated successfully.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('roles.index', navigate: true);
    }

    public function with(): array
    {
        $permissions = Permission::query()
            ->when($this->permissionSearch !== '', fn ($q) => $q->where('name', 'like', '%'.$this->permissionSearch.'%'))
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '-'));

        return [
            'groupedPermissions' => $permissions,
            'totalPermissionCount' => Permission::query()->count(),
        ];
    }
};
?>

<div class="roles-edit-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header (Template Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Edit Role</h1>
                <span class="badge-gradient-animated inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $role->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Modify role details and assigned permissions</p>
        </div>

        <a
            href="{{ route('roles.index') }}"
            wire:navigate
            class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
        >
            <flux:icon.arrow-left class="size-4" />
            <span>Back</span>
        </a>
    </div>

    <form wire:submit="save" class="px-3 space-y-5">
        {{-- Role Information Card --}}
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                <flux:icon.shield-check class="size-4 text-[#020F22]" />
                <span class="text-sm font-semibold text-zinc-900">Role Information</span>
            </div>

            <div class="p-6">
                <flux:field>
                    <flux:label>Role Name <span class="text-rose-500">*</span></flux:label>
                    <flux:input wire:model="name" placeholder="Enter Role Name" :readonly="$role->name === 'Super Admin'" required />
                    <flux:error name="name" />
                </flux:field>
            </div>
        </div>

        {{-- Permissions Matrix Card --}}
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.check-circle class="size-4 text-[#020F22]" />
                    <h2 class="text-sm font-semibold text-zinc-900">Assign Permissions</h2>
                    <span class="ml-1 text-xs text-zinc-500">{{ count($selectedPermissions) }} of {{ $totalPermissionCount }} selected</span>
                    <flux:error name="selectedPermissions" />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="selectAllPermissions" class="btn-gradient-primary wiggle-on-hover h-7 gap-1.5 px-3 text-xs font-semibold">
                        <flux:icon.check class="size-3.5" />
                        <span>Select All</span>
                    </button>
                    @if (count($selectedPermissions) > 0)
                        <button type="button" wire:click="clearAllPermissions" class="btn-gradient-danger wiggle-on-hover h-7 gap-1.5 px-3 text-xs font-semibold">
                            <flux:icon.x-mark class="size-3.5" />
                            <span>Clear All</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="p-6 space-y-4">
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.200ms="permissionSearch"
                        placeholder="Search by Permission Name..."
                        class="w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-[#020F22] focus:outline-none"
                    />
                </div>

                <div class="max-h-[460px] space-y-3 overflow-y-auto pr-1">
                    @foreach ($groupedPermissions as $module => $perms)
                        <div wire:key="perm-edit-module-{{ $module }}" class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50/50">
                            <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-100/70 px-3.5 py-2.5">
                                <button
                                    type="button"
                                    wire:click="toggleModule('{{ $module }}')"
                                    class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-zinc-900 hover:text-teal-700"
                                >
                                    <span>{{ $module }} Module</span>
                                    <span class="text-[11px] font-semibold text-teal-700">(Toggle All)</span>
                                </button>
                                <span class="text-xs text-zinc-500">{{ $perms->count() }} permissions</span>
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 p-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($perms as $permission)
                                    <label wire:key="perm-edit-{{ $permission->id }}" class="flex items-center gap-2.5 rounded-md border border-zinc-200 bg-white p-2 text-xs text-zinc-800 cursor-pointer transition-colors hover:bg-zinc-50">
                                        <input
                                            type="checkbox"
                                            value="{{ $permission->id }}"
                                            wire:model.live="selectedPermissions"
                                            class="template-checkbox"
                                        />
                                        <span>{{ $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Sticky Bottom Action Bar (Template Style) --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    if (!($wire.name || '').trim()) m.push('Role Name');
                    if (!($wire.selectedPermissions || []).length) m.push('Permissions');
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
                    x-text="isReady ? 'All Ready! (' + ($wire.selectedPermissions || []).length + ' permissions)' : 'Missing: ' + missing.join(', ')"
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
