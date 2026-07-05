<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolStudent;
use App\Models\Subject;
use App\Support\SystemLogWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrashController extends Controller
{
    /**
     * @var array<string, class-string<Model>>
     */
    private const TYPES = [
        'student' => SchoolStudent::class,
        'subject' => Subject::class,
    ];

    public function index(Request $request): View
    {
        $students = SchoolStudent::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'students_page')
            ->withQueryString();

        $subjects = Subject::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'subjects_page')
            ->withQueryString();

        $summary = [
            'students' => SchoolStudent::onlyTrashed()->count(),
            'subjects' => Subject::onlyTrashed()->count(),
        ];

        return view('admin.trash.index', compact('students', 'subjects', 'summary'));
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $this->ensurePermission($request, $type);

        $model = $this->resolve($type, $id);
        $model->restore();

        SystemLogWriter::write(
            'system',
            'trash_restore',
            'Khôi phục từ thùng rác: ' . $this->label($type, $model),
            $model,
            [],
            $model->toArray()
        );

        return back()->with('success', 'Đã khôi phục: ' . $this->label($type, $model));
    }

    public function forceDelete(Request $request, string $type, int $id): RedirectResponse
    {
        $this->ensurePermission($request, $type);

        $model = $this->resolve($type, $id);
        $label = $this->label($type, $model);
        $old = $model->toArray();

        $model->forceDelete();

        SystemLogWriter::write(
            'system',
            'trash_force_delete',
            'Xóa vĩnh viễn: ' . $label,
            null,
            $old,
            []
        );

        return back()->with('success', 'Đã xóa vĩnh viễn: ' . $label);
    }

    public function empty(Request $request, string $type): RedirectResponse
    {
        $this->ensurePermission($request, $type);

        $class = $this->classFor($type);
        $count = $class::onlyTrashed()->count();

        $class::onlyTrashed()->get()->each->forceDelete();

        SystemLogWriter::write(
            'system',
            'trash_empty',
            "Dọn sạch thùng rác ({$type}): {$count} mục.",
            null,
            ['type' => $type, 'count' => $count],
            []
        );

        return back()->with('success', "Đã dọn sạch {$count} mục trong thùng rác.");
    }

    private function ensurePermission(Request $request, string $type): void
    {
        // Học phần chỉ cần quyền admin (đã chặn ở nhóm route). Sinh viên cần quyền import như khi xóa.
        if ($type === 'student') {
            abort_unless($request->user()?->hasPermission('school_students.import'), 403);
        }
    }

    private function classFor(string $type): string
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    private function resolve(string $type, int $id): Model
    {
        $class = $this->classFor($type);

        return $class::onlyTrashed()->findOrFail($id);
    }

    private function label(string $type, Model $model): string
    {
        if ($type === 'student') {
            return 'Sinh viên ' . ($model->full_name ?: $model->student_code);
        }

        return 'Học phần ' . trim($model->subject_code . ' - ' . $model->subject_name);
    }
}
