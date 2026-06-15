<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamCode;
use App\Models\ExamStudent;
use App\Support\StudentCodeHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Support\SystemLogWriter;

class ImportController extends Controller
{
    public function index(Request $request): View
    {
        $teacherId = (int) $request->user()->id;

        $exams = Exam::query()
            ->where('teacher_id', $teacherId)
            ->with(['examCodes' => fn($query) => $query->orderBy('code')])
            ->latest()
            ->get();

        $examCodes = ExamCode::query()
            ->whereHas('exam', fn($query) => $query->where('teacher_id', $teacherId))
            ->with('exam')
            ->orderBy('code')
            ->get();

        $selectedExamId = $request->integer('exam_id') ?: null;
        $selectedExamCodeId = $request->integer('exam_code_id') ?: null;

        $studentsQuery = $this->studentQuery($request, $teacherId)
            ->with(['exam', 'examCode', 'importer'])
            ->latest('imported_at')
            ->latest('id');

        $students = $studentsQuery
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total_students' => (clone $this->studentQuery($request, $teacherId))->count(),
            'total_all_students' => ExamStudent::query()
                ->whereHas('exam', fn($query) => $query->where('teacher_id', $teacherId))
                ->count(),
            'total_exams' => $exams->count(),
            'total_exam_codes' => $examCodes->count(),
        ];

        return view('teacher.import.index', compact(
            'exams',
            'examCodes',
            'students',
            'summary',
            'selectedExamId',
            'selectedExamCodeId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_code_id' => ['required', 'integer', Rule::exists('exam_codes', 'id')],
            'roster_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'clear_existing' => ['nullable', 'boolean'],
        ], [
            'exam_code_id.required' => 'Vui lòng chọn mã đề cần import.',
            'exam_code_id.exists' => 'Mã đề không tồn tại.',
            'roster_file.required' => 'Vui lòng chọn file danh sách sinh viên.',
            'roster_file.mimes' => 'File phải có định dạng XLSX, XLS hoặc CSV.',
            'roster_file.max' => 'File không được vượt quá 10MB.',
        ]);

        $examCode = ExamCode::query()
            ->with('exam')
            ->findOrFail((int) $validated['exam_code_id']);

        $this->ensureOwner($request, $examCode);

        $file = $request->file('roster_file');

        $sheets = Excel::toCollection(new class implements ToCollection {
            public function collection(Collection $rows): void
            {
                //
            }
        }, $file);

        $rows = $sheets->first() ?? collect();

        if ($rows->count() < 2) {
            SystemLogWriter::write(
                'import',
                'roster_import_failed',
                "Import danh sách thất bại: file không có dữ liệu sinh viên.",
                $examCode,
                [],
                [
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'reason' => 'empty_file',
                    'original_filename' => $file->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'File không có dữ liệu sinh viên để import.');
        }

        $headerMap = $this->buildHeaderMap($rows->first()->toArray());

        if (!isset($headerMap['student_code']) || !isset($headerMap['student_name'])) {
            SystemLogWriter::write(
                'import',
                'roster_import_failed',
                'Import danh sách thất bại: file thiếu cột MSSV hoặc Họ tên.',
                $examCode,
                [],
                [
                    'exam_id' => $examCode->exam_id,
                    'exam_code_id' => $examCode->id,
                    'exam_code' => $examCode->code,
                    'reason' => 'missing_required_columns',
                    'original_filename' => $file->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'File phải có tối thiểu 2 cột: MSSV và Họ tên.');
        }

        $successRows = 0;
        $updatedRows = 0;
        $skippedRows = 0;
        $errorRows = [];
        $seenStudentCodes = [];

        DB::transaction(function () use (
            $request,
            $examCode,
            $file,
            $rows,
            $headerMap,
            &$successRows,
            &$updatedRows,
            &$skippedRows,
            &$errorRows,
            &$seenStudentCodes
        ) {
            if ($request->boolean('clear_existing')) {
                ExamStudent::query()
                    ->where('exam_id', $examCode->exam_id)
                    ->where('exam_code_id', $examCode->id)
                    ->delete();
            }

            foreach ($rows->slice(1)->values() as $index => $row) {
                $sourceRow = $index + 2;
                $rowArray = $row->toArray();

                $studentCode = $this->cleanString($this->valueAt($rowArray, $headerMap['student_code'] ?? null));
                $studentName = $this->cleanString($this->valueAt($rowArray, $headerMap['student_name'] ?? null));

                if ($studentCode === '' && $studentName === '') {
                    $skippedRows++;
                    continue;
                }

                if ($studentCode === '') {
                    $errorRows[] = "Dòng {$sourceRow}: thiếu MSSV.";
                    $skippedRows++;
                    continue;
                }

                if ($studentName === '') {
                    $errorRows[] = "Dòng {$sourceRow}: thiếu họ tên.";
                    $skippedRows++;
                    continue;
                }

                $studentCode = preg_replace('/\s+/', '', $studentCode);
                $studentCodeMatchKey = StudentCodeHelper::matchKey($studentCode);

                if (isset($seenStudentCodes[$studentCode])) {
                    $errorRows[] = "Dòng {$sourceRow}: MSSV {$studentCode} bị trùng trong file.";
                    $skippedRows++;
                    continue;
                }

                $seenStudentCodes[$studentCode] = true;

                $fileExamCode = $this->cleanString($this->valueAt($rowArray, $headerMap['file_exam_code'] ?? null));

                if ($fileExamCode !== '' && (string) $fileExamCode !== (string) $examCode->code) {
                    $errorRows[] = "Dòng {$sourceRow}: thuộc mã đề {$fileExamCode}, không phải mã đề {$examCode->code}.";
                    $skippedRows++;
                    continue;
                }

                $dateOfBirth = $this->parseDateOfBirth(
                    $this->valueAt($rowArray, $headerMap['date_of_birth'] ?? null)
                );

                $classGroup = $this->cleanString($this->valueAt($rowArray, $headerMap['class_group'] ?? null));
                $sheetNumber = $this->cleanString($this->valueAt($rowArray, $headerMap['sheet_number'] ?? null));

                $existingStudent = ExamStudent::query()
                    ->where('exam_id', $examCode->exam_id)
                    ->where('exam_code_id', $examCode->id)
                    ->where('student_code', $studentCode)
                    ->first();

                ExamStudent::updateOrCreate(
                    [
                        'exam_id' => $examCode->exam_id,
                        'exam_code_id' => $examCode->id,
                        'student_code' => $studentCode,
                    ],
                    [
                        'student_name' => $studentName,
                        'date_of_birth' => $dateOfBirth,
                        'class_group' => $classGroup !== '' ? $classGroup : null,
                        'sheet_number' => $sheetNumber !== '' ? $sheetNumber : null,
                        'sort_order' => $sourceRow - 1,
                        'imported_by' => $request->user()->id,
                        'imported_at' => now(),
                        'extra_data' => [
                            'source_row' => $sourceRow,
                            'file_exam_code' => $fileExamCode !== '' ? $fileExamCode : null,
                            'student_code_match_key' => $studentCodeMatchKey,
                            'original_filename' => $file->getClientOriginalName(),
                        ],
                    ]
                );

                if ($existingStudent) {
                    $updatedRows++;
                } else {
                    $successRows++;
                }
            }
        });

        $message = "Đã import mới {$successRows} sinh viên.";

        if ($updatedRows > 0) {
            $message .= " Cập nhật {$updatedRows} sinh viên đã tồn tại.";
        }

        if ($skippedRows > 0) {
            $message .= " Bỏ qua {$skippedRows} dòng.";
        }

        SystemLogWriter::write(
            'import',
            'roster_import',
            "Import danh sách sinh viên cho mã đề {$examCode->code}. {$message}",
            $examCode,
            [],
            [
                'exam_id' => $examCode->exam_id,
                'exam_code_id' => $examCode->id,
                'exam_code' => $examCode->code,
                'success_rows' => $successRows,
                'updated_rows' => $updatedRows ?? 0,
                'skipped_rows' => $skippedRows,
                'error_rows' => array_slice($errorRows, 0, 15),
                'clear_existing' => $request->boolean('clear_existing'),
                'original_filename' => $file->getClientOriginalName(),
            ]
        );

        return redirect()
            ->route('teacher.import.index', [
                'exam_id' => $examCode->exam_id,
                'exam_code_id' => $examCode->id,
            ])
            ->with('success', $message)
            ->with('import_errors', array_slice($errorRows, 0, 15));
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Mau import');

        $headers = [
            'STT',
            'MSSV',
            'Họ tên',
            'Ngày sinh',
            'Lớp',
            'Mã đề',
        ];

        $sampleRows = [
            [1, '24102006207', 'Trần Minh Tú', '15/12/2006', 'DCT1234', '101'],
            [2, '24102006208', 'Lê Thanh Tuấn', '06/10/2005', 'DCT1234', '101'],
            [3, '24102006209', 'Trần Duy Tường', '10/01/2006', 'DCT1234', '101'],
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($sampleRows, null, 'A2');

        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('EAF2FF');

        $sheet->getStyle('A:F')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        return $this->downloadSpreadsheet($spreadsheet, 'mau_import_danh_sach_sinh_vien.xlsx');
    }

    public function export(Request $request): StreamedResponse
    {
        $teacherId = (int) $request->user()->id;

        $students = $this->studentQuery($request, $teacherId)
            ->with(['exam', 'examCode', 'importer'])
            ->orderBy('exam_id')
            ->orderBy('exam_code_id')
            ->orderByRaw('COALESCE(sort_order, 999999)')
            ->orderBy('student_name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Danh sach import');

        $headers = [
            'STT',
            'MSSV',
            '10 số cuối MSSV',
            'Họ tên',
            'Ngày sinh',
            'Lớp',
            'Kỳ thi',
            'Mã môn',
            'Mã đề',
            'Người import',
            'Thời gian import',
            'File gốc',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $rowIndex = 2;

        foreach ($students as $student) {
            $sheet->fromArray([
                $student->sheet_number ?: $student->sort_order,
                (string) $student->student_code,
                (string) ($student->extra_data['student_code_match_key'] ?? StudentCodeHelper::matchKey($student->student_code)),
                (string) ($student->student_name ?: ''),
                optional($student->date_of_birth)->format('d/m/Y') ?: '',
                (string) ($student->class_group ?: ''),
                (string) ($student->exam->subject_name ?? ''),
                (string) ($student->exam->subject_code ?? ''),
                (string) ($student->examCode->code ?? ''),
                (string) ($student->importer->name ?? ''),
                optional($student->imported_at)->format('d/m/Y H:i:s') ?: '',
                (string) ($student->extra_data['original_filename'] ?? ''),
            ], null, 'A' . $rowIndex);

            $rowIndex++;
        }

        $highestColumn = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$highestColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$highestColumn}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('EAF2FF');

        $sheet->freezePane('A2');

        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        SystemLogWriter::write(
            'import',
            'roster_export',
            'Xuất danh sách sinh viên đã import.',
            null,
            [],
            [
                'total_rows' => $students->count(),
                'filters' => [
                    'exam_id' => $request->input('exam_id'),
                    'exam_code_id' => $request->input('exam_code_id'),
                    'keyword' => $request->input('keyword'),
                ],
            ]
        );

        return $this->downloadSpreadsheet($spreadsheet, 'danh_sach_sinh_vien_da_import.xlsx');
    }

    public function clear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_code_id' => ['required', 'integer', Rule::exists('exam_codes', 'id')],
        ], [
            'exam_code_id.required' => 'Vui lòng chọn mã đề cần xóa danh sách.',
            'exam_code_id.exists' => 'Mã đề không tồn tại.',
        ]);

        $examCode = ExamCode::query()
            ->with('exam')
            ->findOrFail((int) $validated['exam_code_id']);

        $this->ensureOwner($request, $examCode);

        $deleted = ExamStudent::query()
            ->where('exam_id', $examCode->exam_id)
            ->where('exam_code_id', $examCode->id)
            ->delete();

        SystemLogWriter::write(
            'import',
            'roster_clear',
            "Xóa {$deleted} sinh viên khỏi danh sách mã đề {$examCode->code}.",
            $examCode,
            [
                'exam_id' => $examCode->exam_id,
                'exam_code_id' => $examCode->id,
                'exam_code' => $examCode->code,
            ],
            [
                'deleted_rows' => $deleted,
            ]
        );

        return redirect()
            ->route('teacher.import.index', [
                'exam_id' => $examCode->exam_id,
                'exam_code_id' => $examCode->id,
            ])
            ->with('success', "Đã xóa {$deleted} sinh viên khỏi danh sách mã đề {$examCode->code}.");
    }

    public function destroy(Request $request, ExamStudent $examStudent): RedirectResponse
    {
        if ((int) $examStudent->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền xóa sinh viên này.');
        }

        $studentName = $examStudent->student_name ?: $examStudent->student_code;

        SystemLogWriter::write(
            'import',
            'roster_student_delete',
            "Xóa sinh viên {$studentName} khỏi danh sách import.",
            $examStudent,
            [
                'exam_id' => $examStudent->exam_id,
                'exam_code_id' => $examStudent->exam_code_id,
                'student_code' => $examStudent->student_code,
                'student_name' => $examStudent->student_name,
                'class_group' => $examStudent->class_group,
                'sheet_number' => $examStudent->sheet_number,
            ],
            []
        );

        $examStudent->delete();

        return back()->with('success', "Đã xóa sinh viên {$studentName} khỏi danh sách import.");
    }

    private function studentQuery(Request $request, int $teacherId)
    {
        $query = ExamStudent::query()
            ->whereHas('exam', fn($examQuery) => $examQuery->where('teacher_id', $teacherId));

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }

        if ($request->filled('exam_code_id')) {
            $query->where('exam_code_id', $request->integer('exam_code_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));
            $matchKey = StudentCodeHelper::matchKey($keyword);

            $query->where(function ($subQuery) use ($keyword, $matchKey) {
                $subQuery->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('student_name', 'like', '%' . $keyword . '%')
                    ->orWhere('sheet_number', 'like', '%' . $keyword . '%')
                    ->orWhere('class_group', 'like', '%' . $keyword . '%');

                if ($matchKey !== '') {
                    $subQuery->orWhere('student_code', 'like', '%' . $matchKey . '%');
                }
            });
        }

        return $query;
    }

    private function ensureOwner(Request $request, ExamCode $examCode): void
    {
        if ((int) $examCode->exam->teacher_id !== (int) $request->user()->id) {
            abort(403, 'Bạn không có quyền thao tác với mã đề này.');
        }
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $normalizedHeaders = [];

        foreach ($headerRow as $index => $value) {
            $normalizedHeaders[$index] = $this->normalizeHeader($value);
        }

        return [
            'student_code' => $this->findHeaderIndex($normalizedHeaders, [
                'mssv',
                'ma_so_sinh_vien',
                'ma_sinh_vien',
                'student_code',
                'ma_sv',
            ]),
            'student_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ho_ten',
                'ho_va_ten',
                'ten_sinh_vien',
                'student_name',
                'full_name',
            ]),
            'date_of_birth' => $this->findHeaderIndex($normalizedHeaders, [
                'ngay_sinh',
                'ngay_thang_nam_sinh',
                'date_of_birth',
                'dob',
                'birthday',
            ]),
            'class_group' => $this->findHeaderIndex($normalizedHeaders, [
                'lop',
                'lop_hoc',
                'class',
                'class_group',
                'nhom_lop',
            ]),
            'sheet_number' => $this->findHeaderIndex($normalizedHeaders, [
                'stt',
                'so_thu_tu',
                'so_to',
                'sheet_number',
                'sbd',
            ]),
            'file_exam_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_de',
                'ma_de_thi',
                'exam_code',
                'code',
            ]),
        ];
    }

    private function findHeaderIndex(array $normalizedHeaders, array $aliases): ?int
    {
        foreach ($normalizedHeaders as $index => $header) {
            if (in_array($header, $aliases, true)) {
                return (int) $index;
            }
        }

        return null;
    }

    private function normalizeHeader(mixed $value): string
    {
        $value = mb_strtolower(trim((string) $value));
        $value = str_replace(['đ', 'Đ'], ['d', 'D'], $value);
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim((string) $value, '_');

        return $value;
    }

    private function valueAt(array $row, ?int $index): mixed
    {
        if ($index === null) {
            return null;
        }

        return $row[$index] ?? null;
    }

    private function cleanString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 0, '', '');
        }

        return trim((string) $value);
    }

    private function parseDateOfBirth(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))
                    ->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);

                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
                //
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function downloadSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
