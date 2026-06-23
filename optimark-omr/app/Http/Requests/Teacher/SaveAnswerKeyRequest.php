<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class SaveAnswerKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $examCode = $this->route('examCode');

        if (!$this->user() || !$examCode || !$examCode->exam) {
            return false;
        }

        return $this->user()->hasPermission('answer_key.manage')
            && (int) $examCode->exam->teacher_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        $examCode = $this->route('examCode');
        $questionCount = (int) ($examCode?->exam?->question_count ?? 0);

        return [
            'answers' => [
                'required',
                'array',
                "size:{$questionCount}",
            ],

            'answers.*' => [
                'required',
                'string',
                'in:A,B,C,D',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required' => 'Vui lòng nhập đầy đủ đáp án.',
            'answers.array' => 'Dữ liệu đáp án không hợp lệ.',
            'answers.size' => 'Vui lòng chọn đủ số câu hỏi của kỳ thi.',
            'answers.*.required' => 'Có câu hỏi chưa được chọn đáp án.',
            'answers.*.in' => 'Đáp án chỉ được là A, B, C hoặc D.',
        ];
    }
}
