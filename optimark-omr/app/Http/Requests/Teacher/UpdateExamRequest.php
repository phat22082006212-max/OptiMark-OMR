<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exam = $this->route('exam');

        if (!$exam) {
            return false;
        }

        return $this->user()?->hasPermission('exam.update')
            && (int) $exam->teacher_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'subject_name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'subject_code' => [
                'required',
                'string',
                'min:2',
                'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
            ],

            'class_group' => [
                'nullable',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | Field cũ đang dùng trên form
            |--------------------------------------------------------------------------
            */
            'credits' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'semester' => [
                'required',
                'string',
                'max:50',
            ],

            'school_year' => [
                'required',
                'string',
                'max:50',
                'regex:/^[0-9]{4}\s*-\s*[0-9]{4}$/',
            ],

            'exam_date' => [
                'nullable',
                'date',
            ],

            'exam_shift' => [
                'nullable',
                'string',
                'max:50',
            ],

            'room' => [
                'nullable',
                'string',
                'max:100',
            ],

            'question_count' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            'score_scale' => [
                'required',
                'numeric',
                'min:1',
                'max:100',
            ],

            'status' => [
                'nullable',
                'string',
                'in:draft,ready,grading,reviewing,completed,published,archived',
            ],

            /*
            |--------------------------------------------------------------------------
            | Field mới dùng cho phiếu ghi điểm / export
            |--------------------------------------------------------------------------
            */
            'academic_year' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9]{4}\s*-\s*[0-9]{4}$/',
            ],

            'credit_count' => [
                'nullable',
                'integer',
                'min:1',
                'max:10',
            ],

            'exam_room' => [
                'nullable',
                'string',
                'max:100',
            ],

            'process_percent' => [
                'nullable',
                'integer',
                'min:0',
                'max:100',
            ],

            'lecturer_name' => [
                'nullable',
                'string',
                'max:150',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'subject_name.required' => 'Vui lòng nhập tên học phần.',
            'subject_name.min' => 'Tên học phần phải có ít nhất 2 ký tự.',
            'subject_name.max' => 'Tên học phần không được vượt quá 255 ký tự.',

            'subject_code.required' => 'Vui lòng nhập mã học phần.',
            'subject_code.min' => 'Mã học phần phải có ít nhất 2 ký tự.',
            'subject_code.max' => 'Mã học phần không được vượt quá 50 ký tự.',
            'subject_code.regex' => 'Mã học phần chỉ được chứa chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.',

            'class_group.max' => 'Nhóm/lớp không được vượt quá 100 ký tự.',

            'credits.required' => 'Vui lòng nhập số tín chỉ.',
            'credits.integer' => 'Số tín chỉ phải là số nguyên.',
            'credits.min' => 'Số tín chỉ tối thiểu là 1.',
            'credits.max' => 'Số tín chỉ tối đa là 10.',

            'semester.required' => 'Vui lòng nhập học kỳ.',
            'semester.max' => 'Học kỳ không được vượt quá 50 ký tự.',

            'school_year.required' => 'Vui lòng nhập năm học.',
            'school_year.regex' => 'Năm học phải có dạng 2025 - 2026.',

            'exam_date.required' => 'Vui lòng chọn ngày thi.',
            'exam_date.date' => 'Ngày thi không hợp lệ.',

            'exam_shift.max' => 'Ca thi không được vượt quá 50 ký tự.',
            'room.max' => 'Phòng thi không được vượt quá 100 ký tự.',

            'question_count.required' => 'Vui lòng nhập số câu hỏi.',
            'question_count.integer' => 'Số câu hỏi phải là số nguyên.',
            'question_count.min' => 'Số câu hỏi tối thiểu là 1.',
            'question_count.max' => 'Mẫu OMR hiện hỗ trợ tối đa 100 câu.',

            'score_scale.required' => 'Vui lòng nhập thang điểm.',
            'score_scale.numeric' => 'Thang điểm phải là số.',
            'score_scale.min' => 'Thang điểm tối thiểu là 1.',
            'score_scale.max' => 'Thang điểm tối đa là 100.',

            'status.in' => 'Trạng thái kỳ thi không hợp lệ.',

            'academic_year.regex' => 'Năm học trên phiếu ghi điểm phải có dạng 2025 - 2026.',

            'credit_count.integer' => 'Số tín chỉ trên phiếu ghi điểm phải là số nguyên.',
            'credit_count.min' => 'Số tín chỉ trên phiếu ghi điểm tối thiểu là 1.',
            'credit_count.max' => 'Số tín chỉ trên phiếu ghi điểm tối đa là 10.',

            'exam_room.max' => 'Phòng thi trên phiếu ghi điểm không được vượt quá 100 ký tự.',

            'process_percent.integer' => '%KT phải là số nguyên.',
            'process_percent.min' => '%KT tối thiểu là 0.',
            'process_percent.max' => '%KT tối đa là 100.',

            'lecturer_name.max' => 'Tên CBGD không được vượt quá 150 ký tự.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $subjectName = trim((string) $this->subject_name);
        $subjectCode = strtoupper(trim((string) $this->subject_code));

        $classGroup = $this->class_group !== null
            ? trim((string) $this->class_group)
            : null;

        $semester = trim((string) $this->semester);

        $schoolYear = preg_replace('/\s+/', ' ', trim((string) $this->school_year));
        $academicYearFromSchoolYear = preg_replace('/\s*-\s*/', '-', $schoolYear);

        $examShift = $this->exam_shift !== null
            ? trim((string) $this->exam_shift)
            : null;

        $room = $this->room !== null
            ? trim((string) $this->room)
            : null;

        $status = $this->status !== null
            ? trim((string) $this->status)
            : null;

        $academicYear = $this->filled('academic_year')
            ? preg_replace('/\s*-\s*/', '-', trim((string) $this->academic_year))
            : $academicYearFromSchoolYear;

        $creditCount = $this->filled('credit_count')
            ? $this->credit_count
            : $this->credits;

        $examRoom = $this->filled('exam_room')
            ? trim((string) $this->exam_room)
            : $room;

        $processPercent = $this->filled('process_percent')
            ? $this->process_percent
            : null;

        $lecturerName = $this->filled('lecturer_name')
            ? trim((string) $this->lecturer_name)
            : null;

        $this->merge([
            'subject_name' => $subjectName,
            'subject_code' => $subjectCode,
            'class_group' => $classGroup,
            'semester' => $semester,
            'school_year' => $schoolYear,
            'exam_shift' => $examShift,
            'room' => $room,
            'status' => $status,

            /*
            |--------------------------------------------------------------------------
            | Đồng bộ field mới cho xuất phiếu ghi điểm
            |--------------------------------------------------------------------------
            | Form hiện tại vẫn dùng:
            | - credits
            | - school_year
            | - room
            |
            | Export phiếu ghi điểm ưu tiên:
            | - credit_count
            | - academic_year
            | - exam_room
            */
            'academic_year' => $academicYear,
            'credit_count' => $creditCount,
            'exam_room' => $examRoom,
            'process_percent' => $processPercent,
            'lecturer_name' => $lecturerName,
        ]);
    }
}
