<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true
            && ($this->user()?->hasPermission('school_students.import') ?? false);
    }

    public function rules(): array
    {
        return [
            'student_file' => [
                'required',
                'file',
                'max:20480',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!$value) {
                        return;
                    }

                    $allowedExtensions = ['xlsx', 'xls', 'csv'];
                    $extension = strtolower((string) $value->getClientOriginalExtension());

                    if (!in_array($extension, $allowedExtensions, true)) {
                        $fail('File phải có định dạng XLSX, XLS hoặc CSV.');
                    }
                },
            ],
            'major_keyword' => ['nullable', 'string', 'max:120'],
            'only_active' => ['nullable', 'boolean'],
            'clear_existing' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_file.required' => 'Vui lòng chọn file danh sách sinh viên.',
            'student_file.file' => 'File tải lên không hợp lệ.',
            'student_file.max' => 'File không được vượt quá 20MB.',
            'major_keyword.max' => 'Từ khóa lọc ngành không được vượt quá 120 ký tự.',
        ];
    }
}
