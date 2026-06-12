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
                'required',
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
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject_name' => trim((string) $this->subject_name),
            'subject_code' => strtoupper(trim((string) $this->subject_code)),
            'class_group' => $this->class_group !== null ? trim((string) $this->class_group) : null,
            'semester' => trim((string) $this->semester),
            'school_year' => preg_replace('/\s+/', ' ', trim((string) $this->school_year)),
            'exam_shift' => $this->exam_shift !== null ? trim((string) $this->exam_shift) : null,
            'room' => $this->room !== null ? trim((string) $this->room) : null,
            'status' => $this->status !== null ? trim((string) $this->status) : null,
        ]);
    }
}
