<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreExamGroupRequest extends FormRequest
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
        return [
            'group_name' => ['required', 'string', 'max:150'],
            'exam_code_id' => ['nullable', 'integer', 'exists:exam_codes,id'],
            'exam_date' => ['nullable', 'date'],
            'exam_shift' => ['nullable', 'string', 'max:50'],
            'exam_room' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $exam = $this->route('exam');
                $examCodeId = $this->integer('exam_code_id');

                if ($examCodeId && !$exam?->examCodes()->whereKey($examCodeId)->exists()) {
                    $validator->errors()->add('exam_code_id', 'Mã đề không thuộc kỳ thi này.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'group_name' => trim((string) $this->group_name),
            'exam_shift' => $this->filled('exam_shift') ? trim((string) $this->exam_shift) : null,
            'exam_room' => $this->filled('exam_room') ? trim((string) $this->exam_room) : null,
            'status' => $this->filled('status') ? trim((string) $this->status) : 'active',
        ]);
    }
}
