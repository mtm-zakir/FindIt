<?php

namespace App\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

trait ManagesRolePermissions
{
    public function selectAllPermissions(): void
    {
        $portalIds = $this->portalPermissionIds();
        $selectedIds = array_map('intval', $this->selectedPermissions);
        $hasPortal = count(array_intersect($selectedIds, $portalIds)) > 0;
        $hasAdmin = count(array_diff($selectedIds, $portalIds)) > 0;

        if ($hasPortal && ! $hasAdmin) {
            $this->selectedPermissions = $portalIds;

            return;
        }

        $this->selectedPermissions = Permission::query()
            ->where('name', 'not like', 'Portal-%')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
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
        $allSelected = count($moduleIds) > 0 && count(array_intersect($moduleIds, $current)) === count($moduleIds);

        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($current, $moduleIds));

            return;
        }

        $portalIds = $this->portalPermissionIds();
        $filtered = $module === 'Portal'
            ? array_intersect($current, $portalIds)
            : array_diff($current, $portalIds);

        $this->selectedPermissions = array_values(array_unique(array_merge($filtered, $moduleIds)));
    }

    public function updatedSelectedPermissions(): void
    {
        $this->selectedPermissions = array_values(array_unique(array_map('intval', $this->selectedPermissions)));
    }

    /**
     * @return array{groupedPermissions: Collection<string, Collection<int, Permission>>, totalPermissionCount: int}
     */
    protected function rolePermissionViewData(): array
    {
        $actionOrder = [
            'Page' => 1,
            'Create' => 2,
            'Edit' => 3,
            'View' => 4,
            'Delete' => 5,
            'Approve' => 6,
            'Approval' => 6,
            'Profile' => 7,
            'Security' => 8,
            'Company' => 9,
        ];

        $portalIds = $this->portalPermissionIds();
        $selectedIds = array_map('intval', $this->selectedPermissions);
        $hasPortal = count(array_intersect($selectedIds, $portalIds)) > 0;
        $hasAdmin = count(array_diff($selectedIds, $portalIds)) > 0;

        $grouped = Permission::query()
            ->when($this->permissionSearch !== '', fn ($q) => $q->where('name', 'like', '%'.$this->permissionSearch.'%'))
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Permission $permission): int => $actionOrder[Str::afterLast($permission->name, '-')] ?? 99)
            ->groupBy(fn (Permission $permission): string => Str::before($permission->name, '-'))
            ->toBase();

        if ($hasPortal && ! $hasAdmin) {
            $grouped = $grouped->only(['Portal']);
            $totalPermissionCount = count($portalIds);
        } elseif ($hasAdmin) {
            $grouped = $grouped->except(['Portal']);
            $totalPermissionCount = Permission::query()->where('name', 'not like', 'Portal-%')->count();
        } else {
            $totalPermissionCount = Permission::query()->count();
        }

        return [
            'groupedPermissions' => $grouped,
            'totalPermissionCount' => $totalPermissionCount,
        ];
    }

    /**
     * @return array<int, int>
     */
    protected function portalPermissionIds(): array
    {
        return Permission::query()
            ->where('name', 'like', 'Portal-%')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
