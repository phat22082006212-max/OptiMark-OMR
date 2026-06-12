<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'subject_code' => ['required', 'string', 'max:50'],
            'group' => ['required', 'string', 'max:50'],
            'credits' => ['required', 'integer', 'min:1'],
            'semester' => ['required', 'string', 'max:50'],
            'exam_date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required' => 'Vui lòng nhập tên môn học.',
            'subject_code.required' => 'Vui lòng nhập mã học phần.',
            'group.required' => 'Vui lòng nhập nhóm/lớp.',
            'credits.required' => 'Vui lòng nhập số tín chỉ.',
            'semester.required' => 'Vui lòng chọn học kỳ.',
            'exam_date.required' => 'Vui lòng chọn ngày thi.',
        ];
    }
}
