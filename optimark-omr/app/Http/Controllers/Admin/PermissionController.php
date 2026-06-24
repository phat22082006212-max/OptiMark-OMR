<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request);

        $roles = $this->getOrderedRoles();

        $permissions = Permission::query()
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        $permissionGroups = $permissions->groupBy(function (Permission $permission) {
            return $this->formatGroupName(
                $permission->group_name ?: $this->guessGroupFromName($permission->name)
            );
        });

        $assignedPermissionIds = $roles->mapWithKeys(function (Role $role) {
            return [
                $role->id => $role->permissions
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->values()
                    ->all(),
            ];
        })->toArray();

        $adminOnlyPermissionIds = $permissions
            ->filter(fn(Permission $permission) => $this->isAdminOnlyPermission($permission))
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();

        $adminRoleIds = $roles
            ->filter(fn(Role $role) => $this->isAdminRole($role))
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values()
            ->all();

        $rolePermissionCounts = $roles->mapWithKeys(function (Role $role) {
            return [
                $role->id => $role->permissions->count(),
            ];
        })->toArray();

        return view('admin.permissions.index', [
            'roles' => $roles,
            'permissionGroups' => $permissionGroups,
            'assignedPermissionIds' => $assignedPermissionIds,
            'adminOnlyPermissionIds' => $adminOnlyPermissionIds,
            'adminRoleIds' => $adminRoleIds,
            'rolePermissionCounts' => $rolePermissionCounts,
            'totalPermissions' => $permissions->count(),
            'totalGroups' => $permissionGroups->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->ensurePermission($request);

        $roles = $this->getOrderedRoles();

        $permissions = Permission::query()
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        $permissionIds = $permissions
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values();

        $adminOnlyPermissionIds = $permissions
            ->filter(fn(Permission $permission) => $this->isAdminOnlyPermission($permission))
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values();

        $submitted = $request->input('permissions', []);
        $oldMatrix = $this->buildRolePermissionMatrix($roles);

        DB::transaction(function () use ($roles, $permissionIds, $adminOnlyPermissionIds, $submitted) {
            foreach ($roles as $role) {
                $roleId = (int) $role->id;

                if ($this->isAdminRole($role)) {
                    // Admin luôn giữ toàn bộ quyền để tránh tự khóa hệ thống.
                    $role->permissions()->sync($permissionIds->all());
                    continue;
                }

                $selectedIds = collect($submitted[$roleId] ?? [])
                    ->map(fn($id) => (int) $id)
                    ->filter(fn($id) => $permissionIds->contains($id))
                    ->reject(fn($id) => $adminOnlyPermissionIds->contains($id))
                    ->unique()
                    ->values()
                    ->all();

                $role->permissions()->sync($selectedIds);
            }
        });

        $newMatrix = $this->buildRolePermissionMatrix($this->getOrderedRoles());

        $this->writeLog($oldMatrix, $newMatrix);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'Đã cập nhật phân quyền hệ thống thành công.');
    }

    private function getOrderedRoles(): Collection
    {
        return Role::query()
            ->with('permissions')
            ->get()
            ->sortBy(function (Role $role) {
                return match (strtolower((string) $role->name)) {
                    'admin' => 1,
                    'teacher' => 2,
                    'student' => 3,
                    default => 99,
                };
            })
            ->values();
    }

    private function ensurePermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('permission.manage'), 403);
    }

    private function buildRolePermissionMatrix(Collection $roles): array
    {
        return $roles->mapWithKeys(function (Role $role) {
            return [
                $this->roleLabel($role) => $role->permissions
                    ->pluck('name')
                    ->sort()
                    ->values()
                    ->all(),
            ];
        })->toArray();
    }

    private function writeLog(array $oldMatrix, array $newMatrix): void
    {
        try {
            if (! class_exists(SystemLogWriter::class)) {
                return;
            }

            SystemLogWriter::write(
                'permission',
                'permission_update',
                'Cập nhật ma trận phân quyền hệ thống.',
                null,
                $oldMatrix,
                $newMatrix
            );
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function isAdminRole(Role $role): bool
    {
        return strtolower((string) $role->name) === 'admin';
    }

    private function roleLabel(Role $role): string
    {
        return $role->display_name ?: $role->name;
    }

    private function isAdminOnlyPermission(Permission $permission): bool
    {
        $name = strtolower((string) $permission->name);

        return str_starts_with($name, 'admin.')
            || str_starts_with($name, 'user.')
            || str_starts_with($name, 'role.')
            || str_starts_with($name, 'permission.')
            || str_starts_with($name, 'setting.')
            || str_starts_with($name, 'settings.')
            || str_starts_with($name, 'system.')
            || str_contains($name, 'system.log')
            || str_contains($name, 'log.view');
    }

    private function guessGroupFromName(string $name): string
    {
        if (str_contains($name, '.')) {
            return explode('.', $name)[0];
        }

        return 'other';
    }

    private function formatGroupName(string $groupName): string
    {
        $groupName = strtolower(trim($groupName));

        return match ($groupName) {
            'admin' => 'Quản trị',
            'user', 'users' => 'Người dùng',
            'role', 'roles' => 'Vai trò',
            'permission', 'permissions' => 'Phân quyền',
            'exam', 'exams' => 'Kỳ thi',
            'exam_code', 'exam_codes' => 'Mã đề',
            'answer_key', 'answer_keys' => 'Đáp án',
            'submission', 'submissions' => 'Bài chấm',
            'result', 'results' => 'Kết quả',
            'student', 'students' => 'Sinh viên',
            'subject', 'subjects' => 'Học phần',
            'setting', 'settings' => 'Cấu hình',
            'system', 'system_log', 'system_logs' => 'Hệ thống',
            'assistant' => 'Trợ lý AI',
            'other', '' => 'Khác',
            default => ucwords(str_replace(['_', '-'], ' ', $groupName)),
        };
    }
}
