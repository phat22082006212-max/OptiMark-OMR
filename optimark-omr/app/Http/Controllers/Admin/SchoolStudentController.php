<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentAccountCreatedMail;
use App\Models\Role;
use App\Models\SchoolStudent;
use App\Models\User;
use App\Support\StudentCodeHelper;
use App\Support\SystemLogWriter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Http\Requests\Admin\StoreSchoolStudentRequest;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SchoolStudentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('school_students.view'), 403);

        $studentsQuery = SchoolStudent::query()
            ->with(['importer', 'user'])
            ->orderByRaw('COALESCE(sheet_number, 999999)')
            ->orderBy('student_code');

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));
            $matchKey = StudentCodeHelper::matchKey($keyword);

            $studentsQuery->where(function ($query) use ($keyword, $matchKey) {
                $query->where('student_code', 'like', '%' . $keyword . '%')
                    ->orWhere('full_name', 'like', '%' . $keyword . '%')
                    ->orWhere('last_name', 'like', '%' . $keyword . '%')
                    ->orWhere('first_name', 'like', '%' . $keyword . '%')
                    ->orWhere('class_code', 'like', '%' . $keyword . '%')
                    ->orWhere('class_name', 'like', '%' . $keyword . '%');

                if ($matchKey !== '') {
                    $query->orWhere('student_code_key', 'like', '%' . $matchKey . '%');
                }
            });
        }

        if ($request->filled('class_code')) {
            $studentsQuery->where('class_code', $request->input('class_code'));
        }

        if ($request->filled('student_status')) {
            $studentsQuery->where('student_status', $request->input('student_status'));
        }

        $students = $studentsQuery
            ->paginate(25)
            ->withQueryString();

        $classCodes = SchoolStudent::query()
            ->whereNotNull('class_code')
            ->select('class_code')
            ->distinct()
            ->orderBy('class_code')
            ->pluck('class_code');

        $statuses = SchoolStudent::query()
            ->whereNotNull('student_status')
            ->select('student_status')
            ->distinct()
            ->orderBy('student_status')
            ->pluck('student_status');

        $summary = [
            'total_students' => SchoolStudent::query()->count(),
            'active_students' => SchoolStudent::query()
                ->where('student_status', 'Còn học')
                ->count(),
            'class_count' => SchoolStudent::query()
                ->whereNotNull('class_code')
                ->distinct('class_code')
                ->count('class_code'),
            'last_imported_at' => SchoolStudent::query()
                ->max('imported_at'),
            'students_without_accounts' => SchoolStudent::query()
                ->whereNull('user_id')
                ->count(),
        ];

        return view('admin.students.index', compact(
            'students',
            'classCodes',
            'statuses',
            'summary'
        ));
    }

    public function store(StoreSchoolStudentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $file = $request->file('student_file');

        $majorKeyword = trim((string) ($validated['major_keyword'] ?? 'Công nghệ thông tin'));

        if ($majorKeyword === '') {
            $majorKeyword = 'Công nghệ thông tin';
        }

        $onlyActive = $request->boolean('only_active', true);

        try {
            $rows = $this->readFirstSheetRows($file->getRealPath());
        } catch (\Throwable $exception) {
            SystemLogWriter::write(
                'student',
                'school_student_import_failed',
                'Import kho sinh viên thất bại: không đọc được file Excel.',
                null,
                [],
                [
                    'reason' => 'excel_read_failed',
                    'error' => $exception->getMessage(),
                    'original_filename' => $file?->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'Không đọc được file Excel. Chi tiết: ' . $exception->getMessage());
        }

        if ($rows->count() === 0) {
            SystemLogWriter::write(
                'student',
                'school_student_import_failed',
                'Import kho sinh viên thất bại: file không có dữ liệu.',
                null,
                [],
                [
                    'reason' => 'empty_file',
                    'original_filename' => $file?->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'File không có dữ liệu sinh viên.');
        }

        $headerResult = $this->detectHeaderRow($rows);

        if (!$headerResult) {
            SystemLogWriter::write(
                'student',
                'school_student_import_failed',
                'Import kho sinh viên thất bại: không tìm thấy dòng tiêu đề hợp lệ.',
                null,
                [],
                [
                    'reason' => 'header_not_found',
                    'original_filename' => $file?->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', 'Không tìm thấy dòng tiêu đề hợp lệ. File cần có cột Mã sinh viên và Ghi chú tên lớp.');
        }

        $headerIndex = $headerResult['row_index'];
        $headerMap = $headerResult['header_map'];

        $requiredKeys = ['student_code', 'class_name'];

        foreach ($requiredKeys as $requiredKey) {
            if (!array_key_exists($requiredKey, $headerMap) || $headerMap[$requiredKey] === null) {
                SystemLogWriter::write(
                    'student',
                    'school_student_import_failed',
                    'Import kho sinh viên thất bại: file thiếu cột bắt buộc.',
                    null,
                    [],
                    [
                        'reason' => 'missing_required_columns',
                        'missing_key' => $requiredKey,
                        'detected_header_map' => $headerMap,
                        'original_filename' => $file?->getClientOriginalName(),
                    ]
                );

                return back()
                    ->withInput()
                    ->with('error', 'File thiếu cột bắt buộc: Mã sinh viên hoặc Ghi chú tên lớp.');
            }
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $filteredOutCount = 0;
        $errorRows = [];

        DB::transaction(function () use (
            $request,
            $rows,
            $headerIndex,
            $headerMap,
            $majorKeyword,
            $onlyActive,
            &$importedCount,
            &$updatedCount,
            &$skippedCount,
            &$filteredOutCount,
            &$errorRows
        ) {
            if ($request->boolean('clear_existing')) {
                SchoolStudent::query()->delete();
            }

            foreach ($rows->slice($headerIndex + 1)->values() as $index => $row) {
                $sourceRow = $headerIndex + $index + 2;
                $rowArray = $row->toArray();

                $studentCode = $this->cleanStudentCode(
                    $this->valueAt($rowArray, $headerMap['student_code'] ?? null)
                );

                $className = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['class_name'] ?? null)
                );

                if ($studentCode === '' && $className === '') {
                    $skippedCount++;
                    continue;
                }

                if ($studentCode === '') {
                    $errorRows[] = "Dòng {$sourceRow}: thiếu mã sinh viên.";
                    $skippedCount++;
                    continue;
                }

                if (!$this->containsNormalized($className, $majorKeyword)) {
                    $filteredOutCount++;
                    continue;
                }

                $studentStatus = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['student_status'] ?? null)
                );

                if ($onlyActive && $studentStatus !== '' && !$this->containsNormalized($studentStatus, 'Còn học')) {
                    $filteredOutCount++;
                    continue;
                }

                $studentCodeKey = StudentCodeHelper::matchKey($studentCode);

                if ($studentCodeKey === '') {
                    $errorRows[] = "Dòng {$sourceRow}: mã sinh viên {$studentCode} không hợp lệ.";
                    $skippedCount++;
                    continue;
                }

                $lastName = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['last_name'] ?? null)
                );

                $firstName = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['first_name'] ?? null)
                );

                $fullName = trim($lastName . ' ' . $firstName);

                if ($fullName === '') {
                    $fullName = $this->cleanString(
                        $this->valueAt($rowArray, $headerMap['full_name'] ?? null)
                    );
                }

                $sheetNumber = $this->cleanInteger(
                    $this->valueAt($rowArray, $headerMap['sheet_number'] ?? null)
                );

                $dateOfBirth = $this->parseDate(
                    $this->valueAt($rowArray, $headerMap['date_of_birth'] ?? null)
                );

                $gender = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['gender'] ?? null)
                );

                $classCode = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['class_code'] ?? null)
                );

                $admissionYear = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['admission_year'] ?? null)
                );

                $cohort = $this->cleanString(
                    $this->valueAt($rowArray, $headerMap['cohort'] ?? null)
                );

                $existing = SchoolStudent::query()
                    ->where('student_code', $studentCode)
                    ->first();

                SchoolStudent::updateOrCreate(
                    [
                        'student_code' => $studentCode,
                    ],
                    [
                        'sheet_number' => $sheetNumber,
                        'student_code_key' => $studentCodeKey,
                        'last_name' => $lastName !== '' ? $lastName : null,
                        'first_name' => $firstName !== '' ? $firstName : null,
                        'full_name' => $fullName !== '' ? $fullName : null,
                        'date_of_birth' => $dateOfBirth,
                        'gender' => $gender !== '' ? $gender : null,
                        'class_code' => $classCode !== '' ? $classCode : null,
                        'class_name' => $className !== '' ? $className : null,
                        'admission_year' => $admissionYear !== '' ? $admissionYear : null,
                        'cohort' => $cohort !== '' ? $cohort : null,
                        'student_status' => $studentStatus !== '' ? $studentStatus : null,
                        'raw_data' => [
                            'source_row' => $sourceRow,
                            'row' => $rowArray,
                        ],
                        'imported_by' => $request->user()->id,
                        'imported_at' => now(),
                    ]
                );

                if ($existing) {
                    $updatedCount++;
                } else {
                    $importedCount++;
                }
            }
        });

        if (($importedCount + $updatedCount) === 0) {
            $errorMessage = "Không import được sinh viên nào. Có thể bộ lọc '{$majorKeyword}' không khớp cột Ghi chú tên lớp, hoặc tùy chọn 'Chỉ lấy sinh viên Còn học' đang lọc hết dữ liệu.";

            SystemLogWriter::write(
                'student',
                'school_student_import_failed',
                $errorMessage,
                null,
                [],
                [
                    'reason' => 'no_matched_rows',
                    'major_keyword' => $majorKeyword,
                    'only_active' => $onlyActive,
                    'filtered_out_count' => $filteredOutCount,
                    'skipped_count' => $skippedCount,
                    'error_rows' => array_slice($errorRows, 0, 20),
                    'original_filename' => $file?->getClientOriginalName(),
                ]
            );

            return back()
                ->withInput()
                ->with('error', $errorMessage)
                ->with('import_errors', array_slice($errorRows, 0, 20));
        }

        $message = "Đã import mới {$importedCount} sinh viên.";

        if ($updatedCount > 0) {
            $message .= " Cập nhật {$updatedCount} sinh viên đã tồn tại.";
        }

        if ($filteredOutCount > 0) {
            $message .= " Bỏ qua {$filteredOutCount} dòng không thuộc bộ lọc.";
        }

        if ($skippedCount > 0) {
            $message .= " Bỏ qua {$skippedCount} dòng rỗng hoặc lỗi.";
        }

        SystemLogWriter::write(
            'student',
            'school_student_import',
            "Import kho sinh viên theo bộ lọc {$majorKeyword}. {$message}",
            null,
            [],
            [
                'major_keyword' => $majorKeyword,
                'only_active' => $onlyActive,
                'clear_existing' => $request->boolean('clear_existing'),
                'imported_count' => $importedCount,
                'updated_count' => $updatedCount,
                'filtered_out_count' => $filteredOutCount,
                'skipped_count' => $skippedCount,
                'error_rows' => array_slice($errorRows, 0, 20),
                'original_filename' => $file?->getClientOriginalName(),
            ]
        );

        return redirect()
            ->route('admin.students.index')
            ->with('success', $message)
            ->with('import_errors', array_slice($errorRows, 0, 20));
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->ensureImportPermission($request);

        $total = SchoolStudent::query()->count();

        SchoolStudent::query()->delete();

        SystemLogWriter::write(
            'student',
            'school_student_clear',
            "Xóa toàn bộ kho sinh viên: {$total} dòng.",
            null,
            [
                'total_before_delete' => $total,
            ],
            []
        );

        return redirect()
            ->route('admin.students.index')
            ->with('success', "Đã xóa {$total} sinh viên khỏi kho dữ liệu.");
    }

    public function destroy(Request $request, SchoolStudent $schoolStudent): RedirectResponse
    {
        $this->ensureImportPermission($request);

        $oldValues = $schoolStudent->toArray();

        $label = $schoolStudent->full_name ?: $schoolStudent->student_code;

        $schoolStudent->delete();

        SystemLogWriter::write(
            'student',
            'school_student_delete',
            "Xóa sinh viên {$label} khỏi kho dữ liệu.",
            null,
            $oldValues,
            []
        );

        return back()->with('success', "Đã xóa sinh viên {$label}.");
    }

    public function createAccount(Request $request, SchoolStudent $schoolStudent): RedirectResponse
    {
        $this->ensureImportPermission($request);

        if ($schoolStudent->user_id) {
            return back()->with('warning', 'Sinh viên này đã có tài khoản đăng nhập.');
        }

        try {
            $result = $this->createStudentAccount($schoolStudent);
        } catch (\Throwable $exception) {
            SystemLogWriter::write(
                'student',
                'student_account_create_failed',
                "Tạo tài khoản sinh viên {$schoolStudent->student_code} thất bại.",
                $schoolStudent,
                [],
                [
                    'student_code' => $schoolStudent->student_code,
                    'reason' => $exception->getMessage(),
                ]
            );

            return back()->with('error', 'Không thể tạo tài khoản: ' . $exception->getMessage());
        }

        SystemLogWriter::write(
            'student',
            'student_account_create',
            "Tạo tài khoản đăng nhập cho sinh viên {$schoolStudent->student_code}.",
            $schoolStudent,
            [],
            [
                'student_code' => $schoolStudent->student_code,
                'user_id' => $result['user']->id,
                'email' => $result['user']->email,
            ]
        );

        return back()->with('success', "Đã tạo tài khoản và gửi email cho {$schoolStudent->student_code}.");
    }

    public function bulkCreateAccounts(Request $request): RedirectResponse
    {
        $this->ensureImportPermission($request);

        $students = SchoolStudent::query()
            ->whereNull('user_id')
            ->orderBy('student_code')
            ->get();

        $createdCount = 0;
        $failedCount = 0;
        $errors = [];

        foreach ($students as $student) {
            try {
                $this->createStudentAccount($student);
                $createdCount++;
            } catch (\Throwable $exception) {
                $failedCount++;
                $errors[] = "{$student->student_code}: {$exception->getMessage()}";
            }
        }

        SystemLogWriter::write(
            'student',
            'student_account_bulk_create',
            "Tạo tài khoản hàng loạt cho sinh viên: {$createdCount} thành công, {$failedCount} lỗi.",
            null,
            [],
            [
                'created_count' => $createdCount,
                'failed_count' => $failedCount,
                'errors' => array_slice($errors, 0, 20),
            ]
        );

        $message = "Đã tạo {$createdCount} tài khoản sinh viên.";

        if ($failedCount > 0) {
            $message .= " Có {$failedCount} sinh viên lỗi, user tương ứng đã được rollback.";
        }

        return back()
            ->with($createdCount > 0 ? 'success' : 'warning', $message)
            ->with('account_errors', array_slice($errors, 0, 20));
    }

    private function createStudentAccount(SchoolStudent $schoolStudent): array
    {
        $result = DB::transaction(function () use ($schoolStudent) {
            $schoolStudent->refresh();

            if ($schoolStudent->user_id) {
                throw new \RuntimeException('Sinh viên đã có tài khoản.');
            }

            $studentCode = $this->cleanStudentCode($schoolStudent->student_code);

            if ($studentCode === '') {
                throw new \RuntimeException('Thiếu MSSV.');
            }

            if (User::query()->where('username', $studentCode)->exists()) {
                throw new \RuntimeException('MSSV đã tồn tại trong bảng users.username.');
            }

            $role = Role::query()
                ->where('name', 'student')
                ->first();

            if (!$role) {
                throw new \RuntimeException('Chưa có role student.');
            }

            $temporaryPassword = Str::random(12);
            $email = $this->generateStudentEmail($schoolStudent, $studentCode);

            $user = User::create([
                'name' => $schoolStudent->full_name ?: $studentCode,
                'email' => $email,
                'username' => $studentCode,
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'status' => 'active',
            ]);

            $user->roles()->sync([$role->id]);

            $schoolStudent->forceFill([
                'user_id' => $user->id,
            ])->save();

            return [
                'user' => $user,
                'temporary_password' => $temporaryPassword,
            ];
        });

        try {
            Mail::to($result['user']->email)->send(new StudentAccountCreatedMail(
                $schoolStudent,
                $result['user'],
                $result['temporary_password'],
                route('login')
            ));
        } catch (\Throwable $exception) {
            $this->rollbackStudentAccount($schoolStudent, $result['user']);

            throw $exception;
        }

        return [
            'user' => $result['user'],
        ];
    }

    private function ensureImportPermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('school_students.import'), 403);
    }

    private function rollbackStudentAccount(SchoolStudent $schoolStudent, User $user): void
    {
        DB::transaction(function () use ($schoolStudent, $user) {
            $schoolStudent->refresh();
            $user->refresh();

            if ((int) $schoolStudent->user_id === (int) $user->id) {
                $schoolStudent->forceFill([
                    'user_id' => null,
                ])->save();
            }

            $user->roles()->detach();
            $user->delete();
        });
    }

    private function generateStudentEmail(SchoolStudent $schoolStudent, string $studentCode): string
    {
        $baseName = $this->lastNameForEmail($schoolStudent);
        $baseEmail = "{$baseName}{$studentCode}@vnkgu.edu.vn";

        if (!User::query()->where('email', $baseEmail)->exists()) {
            return $baseEmail;
        }

        for ($index = 1; $index < 1000; $index++) {
            $email = "{$baseName}{$studentCode}{$index}@vnkgu.edu.vn";

            if (!User::query()->where('email', $email)->exists()) {
                return $email;
            }
        }

        throw new \RuntimeException('Không tạo được email không trùng.');
    }

    private function lastNameForEmail(SchoolStudent $schoolStudent): string
    {
        $name = trim((string) ($schoolStudent->first_name ?: ''));

        if ($name === '') {
            $fullName = trim((string) ($schoolStudent->full_name ?: ''));
            $parts = preg_split('/\s+/', $fullName) ?: [];
            $name = (string) end($parts);
        }

        if ($name === '') {
            $name = 'student';
        }

        $name = Str::ascii($name);
        $name = mb_strtolower($name);
        $name = preg_replace('/[^a-z0-9]+/', '', $name);

        return $name !== '' ? $name : 'student';
    }

    private function detectHeaderRow(Collection $rows): ?array
    {
        foreach ($rows->take(20) as $rowIndex => $row) {
            $headerMap = $this->buildHeaderMap($row->toArray());

            if (
                isset($headerMap['student_code'])
                && isset($headerMap['class_name'])
            ) {
                return [
                    'row_index' => (int) $rowIndex,
                    'header_map' => $headerMap,
                ];
            }
        }

        return null;
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $normalizedHeaders = [];

        foreach ($headerRow as $index => $value) {
            $normalizedHeaders[$index] = $this->normalizeHeader($value);
        }

        return [
            'sheet_number' => $this->findHeaderIndex($normalizedHeaders, [
                'stt',
                'so_thu_tu',
                'so_tt',
            ]),
            'student_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_sinh_vien',
                'ma_sv',
                'mssv',
                'masv',
                'student_code',
                'student_id',
            ]),
            'last_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ho_lot_sinh_vien',
                'ho_lot',
                'ho_dem',
                'ho',
                'last_name',
            ]),
            'first_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ten_sinh_vien',
                'ten',
                'first_name',
            ]),
            'full_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ho_ten',
                'ho_va_ten',
                'ten_day_du',
                'full_name',
            ]),
            'date_of_birth' => $this->findHeaderIndex($normalizedHeaders, [
                'ngay_sinh',
                'ngaysinh',
                'date_of_birth',
                'dob',
            ]),
            'gender' => $this->findHeaderIndex($normalizedHeaders, [
                'gioi_tinh',
                'gender',
            ]),
            'class_code' => $this->findHeaderIndex($normalizedHeaders, [
                'ma_lop',
                'lop',
                'class_code',
                'class',
            ]),
            'class_name' => $this->findHeaderIndex($normalizedHeaders, [
                'ghi_chu_ten_lop',
                'ten_lop',
                'ghi_chu_lop',
                'class_name',
            ]),
            'admission_year' => $this->findHeaderIndex($normalizedHeaders, [
                'nam_vao',
                'nam_nhap_hoc',
                'admission_year',
            ]),
            'cohort' => $this->findHeaderIndex($normalizedHeaders, [
                'khoa_hoc',
                'khoa',
                'cohort',
            ]),
            'student_status' => $this->findHeaderIndex($normalizedHeaders, [
                'tinh_trang',
                'trang_thai',
                'student_status',
                'status',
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
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $value = Str::ascii($value);
        $value = mb_strtolower($value);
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

    private function cleanStudentCode(mixed $value): string
    {
        $value = $this->cleanString($value);
        $value = preg_replace('/\s+/', '', $value);

        if (str_contains($value, '.')) {
            $parts = explode('.', $value);

            if (isset($parts[1]) && preg_match('/^0+$/', $parts[1])) {
                $value = $parts[0];
            }
        }

        return strtoupper($value);
    }

    private function cleanInteger(mixed $value): ?int
    {
        $value = $this->cleanString($value);

        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'm/d/Y'] as $format) {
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

    private function containsNormalized(string $haystack, string $needle): bool
    {
        $haystack = $this->normalizeSearchText($haystack);
        $needle = $this->normalizeSearchText($needle);

        if ($needle === '') {
            return true;
        }

        return str_contains($haystack, $needle);
    }

    private function normalizeSearchText(string $value): string
    {
        $value = Str::ascii($value);
        $value = mb_strtolower($value);
        $value = preg_replace('/\s+/', ' ', $value);

        return trim((string) $value);
    }

    private function readFirstSheetRows(string $filePath): Collection
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($filePath);
        $worksheet = $spreadsheet->getSheet(0);

        $rows = $worksheet->toArray(
            null,
            true,
            true,
            false
        );

        return collect($rows)
            ->map(fn($row) => collect($row))
            ->filter(function (Collection $row) {
                return $row
                    ->map(fn($value) => trim((string) $value))
                    ->filter()
                    ->isNotEmpty();
            })
            ->values();
    }
}
