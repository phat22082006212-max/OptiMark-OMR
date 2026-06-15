<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateExamGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $exam = $this->route('exam');
        $examGroup = $this->route('examGroup');

        return $this->user()?->hasPermission('exam.update')
            && $exam
            && $examGroup
            && (int) $exam->teacher_id === (int) $this->user()->id
            && (int) $examGroup->exam_id === (int) $exam->id;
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
                $examGroup = $this->route('examGroup');
                $examCodeId = $this->integer('exam_code_id');

                if ($examCodeId && !$exam?->examCodes()->whereKey($examCodeId)->exists()) {
                    $validator->errors()->add('exam_code_id', 'Mã đề không thuộc kỳ thi này.');
                }

                if (
                    $examGroup
                    && $examGroup->submissions()->exists()
                    && (int) ($examGroup->exam_code_id ?? 0) !== $examCodeId
                ) {
                    $validator->errors()->add('exam_code_id', 'Nhóm đã có bài chấm nên không thể đổi mã đề.');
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
