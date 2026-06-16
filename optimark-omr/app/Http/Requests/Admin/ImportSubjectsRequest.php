<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportSubjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    public function rules(): array
    {
        return [
            'subject_file' => [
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
        ];
    }

    public function messages(): array
    {
        return [
            'subject_file.required' => 'Vui lòng chọn file danh sách học phần.',
            'subject_file.file' => 'File tải lên không hợp lệ.',
            'subject_file.max' => 'File không được vượt quá 20MB.',
        ];
    }
}
