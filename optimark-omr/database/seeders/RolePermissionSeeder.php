<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Quản trị viên',
                'description' => 'Quản lý toàn bộ hệ thống.',
            ],
            [
                'name' => 'teacher',
                'display_name' => 'Giảng viên',
                'description' => 'Quản lý kỳ thi, chấm bài và công bố điểm.',
            ],
            [
                'name' => 'student',
                'display_name' => 'Sinh viên',
                'description' => 'Xem điểm và gửi yêu cầu phúc khảo.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }

        $permissions = [
            // Admin
            // Admin
            ['name' => 'admin.dashboard', 'display_name' => 'Xem dashboard admin', 'group_name' => 'Admin'],
            ['name' => 'user.manage', 'display_name' => 'Quản lý người dùng', 'group_name' => 'Admin'],
            ['name' => 'role.manage', 'display_name' => 'Quản lý vai trò và quyền', 'group_name' => 'Admin'],
            ['name' => 'permission.manage', 'display_name' => 'Quản lý phân quyền', 'group_name' => 'Admin', 'description' => 'Cho phép quản trị viên xem và cập nhật ma trận phân quyền hệ thống.'],
            ['name' => 'system.log.view', 'display_name' => 'Xem nhật ký hệ thống', 'group_name' => 'Admin'],

            // Exam
            ['name' => 'exam.view', 'display_name' => 'Xem kỳ thi', 'group_name' => 'Kỳ thi'],
            ['name' => 'exam.create', 'display_name' => 'Tạo kỳ thi', 'group_name' => 'Kỳ thi'],
            ['name' => 'exam.update', 'display_name' => 'Cập nhật kỳ thi', 'group_name' => 'Kỳ thi'],
            ['name' => 'exam.delete', 'display_name' => 'Xóa kỳ thi', 'group_name' => 'Kỳ thi'],

            // School student repository
            ['name' => 'school_students.import', 'display_name' => 'Import kho sinh viên', 'group_name' => 'Kho sinh viên'],
            ['name' => 'school_students.view', 'display_name' => 'Xem kho sinh viên', 'group_name' => 'Kho sinh viên'],

            // Answer key
            ['name' => 'answer_key.manage', 'display_name' => 'Quản lý đáp án', 'group_name' => 'Đáp án'],

            // Submission / grading
            ['name' => 'submission.upload', 'display_name' => 'Upload bài làm', 'group_name' => 'Chấm bài'],
            ['name' => 'submission.grade', 'display_name' => 'Chấm AI', 'group_name' => 'Chấm bài'],
            ['name' => 'submission.regrade', 'display_name' => 'Chấm lại bài', 'group_name' => 'Chấm bài'],
            ['name' => 'submission.review', 'display_name' => 'Kiểm tra và sửa tay bài làm', 'group_name' => 'Chấm bài'],

            // Result
            ['name' => 'result.view', 'display_name' => 'Xem kết quả', 'group_name' => 'Kết quả'],
            ['name' => 'result.publish', 'display_name' => 'Công bố điểm', 'group_name' => 'Kết quả'],
            ['name' => 'result.export', 'display_name' => 'Xuất bảng điểm', 'group_name' => 'Kết quả'],

            // Student
            ['name' => 'student.score.view', 'display_name' => 'Sinh viên xem điểm', 'group_name' => 'Sinh viên'],
            ['name' => 'student.recheck.create', 'display_name' => 'Sinh viên gửi phúc khảo', 'group_name' => 'Sinh viên'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        $admin = Role::where('name', 'admin')->first();
        $teacher = Role::where('name', 'teacher')->first();
        $student = Role::where('name', 'student')->first();

        $admin->permissions()->sync(Permission::pluck('id')->toArray());

        $teacherPermissionNames = [
            'exam.view',
            'exam.create',
            'exam.update',
            'exam.delete',
            'answer_key.manage',
            'submission.upload',
            'submission.grade',
            'submission.regrade',
            'submission.review',
            'result.view',
            'result.publish',
            'result.export',
        ];

        $teacher->permissions()->sync(
            Permission::whereIn('name', $teacherPermissionNames)->pluck('id')->toArray()
        );

        $studentPermissionNames = [
            'student.score.view',
            'student.recheck.create',
        ];

        $student->permissions()->sync(
            Permission::whereIn('name', $studentPermissionNames)->pluck('id')->toArray()
        );

        $adminUser = User::updateOrCreate(
            ['email' => 'admin@optimark.test'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('12345678'),
                'status' => 'active',
            ]
        );

        $teacherUser = User::updateOrCreate(
            ['email' => 'teacher@optimark.test'],
            [
                'name' => 'Giảng viên mẫu',
                'password' => Hash::make('12345678'),
                'status' => 'active',
            ]
        );

        $studentUser = User::updateOrCreate(
            ['email' => 'student@optimark.test'],
            [
                'name' => 'Sinh viên mẫu',
                'password' => Hash::make('12345678'),
                'status' => 'active',
            ]
        );

        $adminUser->roles()->sync([$admin->id]);
        $teacherUser->roles()->sync([$teacher->id]);
        $studentUser->roles()->sync([$student->id]);
    }
}
