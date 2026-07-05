<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSubjectsRequest;
use App\Imports\Admin\SubjectsImport;
use App\Models\Subject;
use App\Support\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(Request $request): View
    {
        $subjectsQuery = Subject::query()
            ->with('importer')
            ->orderBy('subject_code');

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));

            $subjectsQuery->where(function ($query) use ($keyword) {
                $query->where('subject_code', 'like', '%' . $keyword . '%')
                    ->orWhere('subject_name', 'like', '%' . $keyword . '%')
                    ->orWhere('short_name', 'like', '%' . $keyword . '%')
                    ->orWhere('department_name', 'like', '%' . $keyword . '%')
                    ->orWhere('unit_name', 'like', '%' . $keyword . '%');
            });
        }

        if ($request->filled('department_code')) {
            $subjectsQuery->where('department_code', $request->input('department_code'));
        }

        $subjects = $subjectsQuery
            ->paginate(25)
            ->withQueryString();

        $departmentCodes = Subject::query()
            ->whereNotNull('department_code')
            ->select('department_code')
            ->distinct()
            ->orderBy('department_code')
            ->pluck('department_code');

        $summary = [
            'total_subjects' => Subject::query()->count(),
            'kh03_subjects' => Subject::query()->where('unit_code', 'KH03')->count(),
            'last_imported_at' => Subject::query()->max('imported_at'),
        ];

        return view('admin.subjects.index', compact(
            'subjects',
            'departmentCodes',
            'summary'
        ));
    }

    public function store(ImportSubjectsRequest $request, SubjectsImport $import): RedirectResponse
    {
        $file = $request->file('subject_file');

        try {
            $result = $import->import($file, (int) $request->user()->id);
        } catch (\Throwable $exception) {
            SystemLogWriter::write(
                'subject',
                'subject_import_failed',
                'Import học phần KH03 thất bại: không đọc được file.',
                null,
                [],
                [
                    'reason' => 'file_read_failed',
                    'error' => $exception->getMessage(),
                    'original_filename' => $file?->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'Không đọc được file học phần. Chi tiết: ' . $exception->getMessage());
        }

        SystemLogWriter::write(
            'subject',
            $result['ok'] ? 'subject_import' : 'subject_import_failed',
            $result['message'],
            null,
            [],
            [
                'stats' => $result['stats'] ?? [],
                'errors' => $result['errors'] ?? [],
                'original_filename' => $file?->getClientOriginalName(),
            ]
        );

        if (!$result['ok']) {
            return back()
                ->withInput()
                ->with('error', $result['message'])
                ->with('import_errors', $result['errors'] ?? []);
        }

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', $result['message'])
            ->with('import_errors', $result['errors'] ?? []);
    }

    public function addOne(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_code' => ['required', 'string', 'max:50'],
            'subject_name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:255'],
            'credit_count' => ['nullable', 'integer', 'min:0', 'max:255'],
            'department_code' => ['nullable', 'string', 'max:50'],
            'department_name' => ['nullable', 'string', 'max:255'],
            'unit_code' => ['nullable', 'string', 'max:50'],
            'unit_name' => ['nullable', 'string', 'max:255'],
        ], [], [
            'subject_code' => 'Mã học phần',
            'subject_name' => 'Tên học phần',
        ]);

        $subjectCode = strtoupper(preg_replace('/\s+/', '', trim((string) $validated['subject_code'])));

        if ($subjectCode === '') {
            return back()->withInput()->with('error', 'Mã học phần không hợp lệ.');
        }

        // Kiểm tra unique kể cả bản ghi đã xóa mềm để tránh vi phạm khóa unique.
        if (Subject::withTrashed()->where('subject_code', $subjectCode)->exists()) {
            return back()->withInput()->with('error', "Mã học phần {$subjectCode} đã tồn tại trong kho.");
        }

        $clean = fn (?string $value) => trim((string) ($value ?? '')) !== '' ? trim((string) $value) : null;

        $cleanCode = function (?string $value): ?string {
            $value = strtoupper(preg_replace('/\s+/', '', trim((string) ($value ?? ''))));

            return $value !== '' ? $value : null;
        };

        $subject = Subject::create([
            'subject_code' => $subjectCode,
            'subject_name' => trim((string) $validated['subject_name']),
            'short_name' => $clean($validated['short_name'] ?? null),
            'credit_count' => $validated['credit_count'] ?? null,
            'department_code' => $cleanCode($validated['department_code'] ?? null),
            'department_name' => $clean($validated['department_name'] ?? null),
            'unit_code' => $cleanCode($validated['unit_code'] ?? null),
            'unit_name' => $clean($validated['unit_name'] ?? null),
            'raw_data' => ['source' => 'manual', 'created_by' => $request->user()->id],
            'imported_by' => $request->user()->id,
            'imported_at' => now(),
        ]);

        SystemLogWriter::write(
            'subject',
            'subject_manual_add',
            "Thêm thủ công học phần {$subject->subject_code} - {$subject->subject_name} vào kho.",
            $subject,
            [],
            $subject->toArray()
        );

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', "Đã thêm học phần {$subject->subject_code} vào kho.");
    }

    public function clear(Request $request): RedirectResponse
    {
        $total = Subject::query()->count();

        Subject::query()->delete();

        SystemLogWriter::write(
            'subject',
            'subject_clear',
            "Xóa toàn bộ kho học phần KH03: {$total} dòng.",
            null,
            ['total_before_delete' => $total],
            []
        );

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', "Đã xóa {$total} học phần khỏi kho dữ liệu.");
    }

    public function destroy(Request $request, Subject $subject): RedirectResponse
    {
        $oldValues = $subject->toArray();
        $label = "{$subject->subject_code} - {$subject->subject_name}";

        $subject->delete();

        SystemLogWriter::write(
            'subject',
            'subject_delete',
            "Xóa học phần {$label} khỏi kho dữ liệu.",
            null,
            $oldValues,
            []
        );

        return back()->with('success', "Đã xóa học phần {$subject->subject_code}.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = collect($request->input('ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return back()->with('warning', 'Chưa chọn học phần nào để xóa.');
        }

        $count = Subject::query()->whereIn('id', $ids)->delete();

        SystemLogWriter::write(
            'subject',
            'subject_bulk_delete',
            "Xóa hàng loạt {$count} học phần vào thùng rác.",
            null,
            ['ids' => $ids->all(), 'count' => $count],
            []
        );

        return back()->with('success', "Đã chuyển {$count} học phần vào thùng rác.");
    }
}
