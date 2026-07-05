<?php

namespace Tests\Feature;

use App\Models\SchoolStudent;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportUpsertTest extends TestCase
{
    use RefreshDatabase;

    private function studentRecord(string $code, string $firstName): array
    {
        return [
            'student_code' => $code,
            'sheet_number' => 1,
            'student_code_key' => 'KEY',
            'last_name' => 'Nguyen',
            'first_name' => $firstName,
            'full_name' => 'Nguyen ' . $firstName,
            'date_of_birth' => '2004-01-01',
            'gender' => 'Nam',
            'class_code' => 'C1',
            'class_name' => 'Lop 1',
            'admission_year' => '2022',
            'cohort' => 'K22',
            'student_status' => 'Con hoc',
            'raw_data' => json_encode(['x' => 1], JSON_UNESCAPED_UNICODE),
            'imported_by' => null,
            'imported_at' => now(),
            'deleted_at' => null,
        ];
    }

    public function test_student_upsert_is_idempotent_and_restores_soft_deleted(): void
    {
        $cols = [
            'sheet_number', 'student_code_key', 'last_name', 'first_name', 'full_name',
            'date_of_birth', 'gender', 'class_code', 'class_name', 'admission_year',
            'cohort', 'student_status', 'raw_data', 'imported_by', 'imported_at', 'deleted_at',
        ];

        SchoolStudent::upsert([$this->studentRecord('SV001', 'A')], ['student_code'], $cols);
        $this->assertSame(1, SchoolStudent::where('student_code', 'SV001')->count());

        // Import lại cùng mã: cập nhật, không tạo bản trùng.
        SchoolStudent::upsert([$this->studentRecord('SV001', 'B')], ['student_code'], $cols);
        $this->assertSame(1, SchoolStudent::withTrashed()->where('student_code', 'SV001')->count());
        $this->assertSame('B', SchoolStudent::where('student_code', 'SV001')->value('first_name'));

        // Xóa mềm rồi import lại: phải phục hồi (deleted_at = null).
        SchoolStudent::where('student_code', 'SV001')->delete();
        $this->assertSame(1, SchoolStudent::onlyTrashed()->where('student_code', 'SV001')->count());

        SchoolStudent::upsert([$this->studentRecord('SV001', 'C')], ['student_code'], $cols);
        $this->assertSame(1, SchoolStudent::where('student_code', 'SV001')->count());
        $this->assertSame('C', SchoolStudent::where('student_code', 'SV001')->value('first_name'));

        // raw_data lưu dưới dạng JSON string, đọc lại phải decode thành mảng.
        $this->assertIsArray(SchoolStudent::where('student_code', 'SV001')->first()->raw_data);
    }

    public function test_subject_upsert_is_idempotent(): void
    {
        $cols = [
            'subject_name', 'short_name', 'credit_count', 'department_code', 'department_name',
            'unit_code', 'unit_name', 'raw_data', 'imported_by', 'imported_at', 'deleted_at',
        ];

        $rec = fn (string $name) => [
            'subject_code' => 'HP001',
            'subject_name' => $name,
            'short_name' => null,
            'credit_count' => 3,
            'department_code' => 'BM01',
            'department_name' => 'CNPM',
            'unit_code' => 'KH03',
            'unit_name' => 'CNTT',
            'raw_data' => json_encode(['x' => 1], JSON_UNESCAPED_UNICODE),
            'imported_by' => null,
            'imported_at' => now(),
            'deleted_at' => null,
        ];

        Subject::upsert([$rec('Ten 1')], ['subject_code'], $cols);
        Subject::upsert([$rec('Ten 2')], ['subject_code'], $cols);

        $this->assertSame(1, Subject::withTrashed()->where('subject_code', 'HP001')->count());
        $this->assertSame('Ten 2', Subject::where('subject_code', 'HP001')->value('subject_name'));
    }
}
