<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exam = $this->route('exam');

        return $this->user()?->hasPermission('exam.update')
            && $exam
            && (int) $exam->teacher_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        $exam = $this->route('exam');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('exam_codes', 'code')
                    ->where('exam_id', $exam?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Vui lòng nhập mã đề.',
            'code.string' => 'Mã đề không hợp lệ.',
            'code.max' => 'Mã đề không được vượt quá 20 ký tự.',
            'code.regex' => 'Mã đề chỉ được chứa chữ, số, dấu gạch ngang hoặc gạch dưới.',
            'code.unique' => 'Mã đề này đã tồn tại trong kỳ thi.',
        ];
    }
}
