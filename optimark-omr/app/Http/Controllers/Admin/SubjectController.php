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
}
