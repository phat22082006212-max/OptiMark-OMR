<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class ImportExamStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'exam_code_id' => ['required', 'integer', 'exists:exam_codes,id'],
            'student_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'replace_old' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'exam_code_id.required' => 'Vui lòng chọn mã đề cần import danh sách.',
            'exam_code_id.exists' => 'Mã đề được chọn không tồn tại.',

            'student_file.required' => 'Vui lòng chọn file danh sách sinh viên.',
            'student_file.file' => 'File danh sách sinh viên không hợp lệ.',
            'student_file.mimes' => 'File danh sách chỉ hỗ trợ xlsx, xls hoặc csv.',
            'student_file.max' => 'File danh sách không được vượt quá 10MB.',
        ];
    }
}
