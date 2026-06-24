<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountCreatedMail;
use App\Mail\PasswordResetByAdminMail;
use App\Models\Role;
use App\Models\User;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensurePermission($request);

        $roles = Role::query()
            ->orderBy('id')
            ->get();

        $selectedRole = $request->input('role');
        $selectedStatus = $request->input('status');
        $keyword = trim((string) $request->input('keyword'));

        $usersQuery = User::query()
            ->with('roles')
            ->latest();

        if ($selectedRole) {
            $usersQuery->whereHas('roles', function ($query) use ($selectedRole) {
                $query->where('roles.name', $selectedRole);
            });
        }

        if ($selectedStatus) {
            $usersQuery->where('status', $selectedStatus);
        }

        if ($keyword !== '') {
            $usersQuery->where(function ($query) use ($keyword) {
                $query->where('name', 'like', '%' . $keyword . '%')
                    ->orWhere('email', 'like', '%' . $keyword . '%');
            });
        }

        $users = $usersQuery
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('status', 'active')->count(),
            'locked_users' => User::query()->where('status', '!=', 'active')->count(),
            'admin_users' => User::query()
                ->whereHas('roles', fn($query) => $query->where('roles.name', 'admin'))
                ->count(),
            'teacher_users' => User::query()
                ->whereHas('roles', fn($query) => $query->where('roles.name', 'teacher'))
                ->count(),
        ];

        return view('admin.users.index', compact(
            'roles',
            'users',
            'summary',
            'selectedRole',
            'selectedStatus',
            'keyword'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePermission($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'locked'])],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã tồn tại.',
            'role_id.required' => 'Vui lòng chọn vai trò.',
            'role_id.exists' => 'Vai trò không tồn tại.',
            'status.required' => 'Vui lòng chọn trạng thái.',
        ]);

        $temporaryPassword = $this->generateTemporaryPassword();
        $loginUrl = route('login');

        $user = User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => trim((string) $validated['email']),
            'password' => Hash::make($temporaryPassword),
            'status' => (string) $validated['status'],
        ]);

        $user->roles()->sync([(int) $validated['role_id']]);
        $user->load('roles');

        try {
            Mail::to($user->email)->send(
                new AccountCreatedMail($user, $temporaryPassword, $loginUrl)
            );
        } catch (\Throwable $exception) {
            SystemLogWriter::write(
                'user',
                'create_mail_failed',
                "Không gửi được email tạo tài khoản cho {$user->email}. Tài khoản bị hủy để tránh giảng viên không nhận được thông tin đăng nhập.",
                $user,
                [],
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                    'role_ids' => $user->roles->pluck('id')->toArray(),
                    'mail_error' => $exception->getMessage(),
                ]
            );

            $user->roles()->detach();
            $user->delete();

            return back()
                ->withInput()
                ->with('error', 'Chưa tạo tài khoản vì hệ thống không gửi được email thông tin đăng nhập. Vui lòng kiểm tra cấu hình mail.');
        }

        SystemLogWriter::write(
            'user',
            'create',
            "Tạo tài khoản {$user->email} và gửi thông tin đăng nhập qua email.",
            $user,
            [],
            [
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'role_ids' => $user->roles->pluck('id')->toArray(),
                'role_names' => $user->roles->pluck('name')->toArray(),
                'mail_sent' => true,
            ]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Đã tạo tài khoản và gửi thông tin đăng nhập qua email.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensurePermission($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'locked'])],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã tồn tại.',
            'role_id.required' => 'Vui lòng chọn vai trò.',
            'role_id.exists' => 'Vai trò không tồn tại.',
            'status.required' => 'Vui lòng chọn trạng thái.',
        ]);

        if ((int) $request->user()->id === (int) $user->id && $validated['status'] !== 'active') {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản đang đăng nhập.');
        }

        $user->load('roles');

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'role_ids' => $user->roles->pluck('id')->toArray(),
            'role_names' => $user->roles->pluck('name')->toArray(),
        ];

        $user->update([
            'name' => trim((string) $validated['name']),
            'email' => trim((string) $validated['email']),
            'status' => (string) $validated['status'],
        ]);

        $user->roles()->sync([(int) $validated['role_id']]);
        $user->load('roles');

        SystemLogWriter::write(
            'user',
            'update',
            "Cập nhật tài khoản {$user->email}.",
            $user,
            $oldValues,
            [
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'role_ids' => $user->roles->pluck('id')->toArray(),
                'role_names' => $user->roles->pluck('name')->toArray(),
            ]
        );

        return back()->with('success', 'Đã cập nhật tài khoản thành công.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensurePermission($request);

        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản đang đăng nhập.');
        }

        $oldStatus = $user->status;
        $newStatus = $user->status === 'active' ? 'locked' : 'active';

        $user->update([
            'status' => $newStatus,
        ]);

        SystemLogWriter::write(
            'user',
            $newStatus === 'active' ? 'unlock' : 'lock',
            ($newStatus === 'active' ? 'Mở khóa' : 'Khóa') . " tài khoản {$user->email}.",
            $user,
            [
                'status' => $oldStatus,
            ],
            [
                'status' => $newStatus,
            ]
        );

        return back()->with(
            'success',
            $newStatus === 'active'
                ? 'Đã mở khóa tài khoản.'
                : 'Đã khóa tài khoản.'
        );
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensurePermission($request);

        $temporaryPassword = $this->generateTemporaryPassword();
        $oldPassword = $user->password;
        $loginUrl = route('login');

        $user->update([
            'password' => Hash::make($temporaryPassword),
        ]);

        try {
            Mail::to($user->email)->send(
                new PasswordResetByAdminMail($user, $temporaryPassword, $loginUrl)
            );
        } catch (\Throwable $exception) {
            $user->forceFill([
                'password' => $oldPassword,
            ])->save();

            SystemLogWriter::write(
                'security',
                'reset_password_mail_failed',
                "Không gửi được email reset mật khẩu cho {$user->email}. Mật khẩu cũ đã được khôi phục.",
                $user,
                [],
                [
                    'email' => $user->email,
                    'mail_error' => $exception->getMessage(),
                ]
            );

            return back()
                ->with('error', 'Chưa reset mật khẩu vì hệ thống không gửi được email. Mật khẩu cũ vẫn được giữ nguyên.');
        }

        SystemLogWriter::write(
            'security',
            'reset_password',
            "Reset mật khẩu tài khoản {$user->email} và gửi mật khẩu tạm thời qua email.",
            $user,
            [],
            [
                'email' => $user->email,
                'mail_sent' => true,
            ]
        );

        return back()->with('success', 'Đã reset mật khẩu và gửi mật khẩu tạm thời qua email.');
    }

    private function generateTemporaryPassword(int $length = 12): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@$#%';

        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $password;
    }

    private function ensurePermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('user.manage'), 403);
    }
}
