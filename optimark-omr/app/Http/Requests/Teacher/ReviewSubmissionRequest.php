<?php

namespace App\Http\Requests\Teacher;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Submission|null $submission */
        $submission = $this->route('submission');

        if (!$this->user() || !$submission) {
            return false;
        }

        $submission->loadMissing('exam');

        return $this->user()->hasPermission('submission.review')
            && (int) $submission->exam->teacher_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'student_code' => [
                'required',
                'string',
                'max:50',
            ],

            'detected_exam_code' => [
                'nullable',
                'string',
                'max:20',
            ],

            'sheet_number' => [
                'nullable',
                'string',
                'max:20',
            ],

            'exam_code_id' => [
                'required',
                'integer',
                Rule::exists('exam_codes', 'id'),
            ],

            'answers' => [
                'required',
                'array',
            ],

            'answers.*' => [
                'nullable',
                'string',
                'in:A,B,C,D',
            ],

            'note' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'review_note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Submission|null $submission */
            $submission = $this->route('submission');

            if (!$submission) {
                return;
            }

            $submission->loadMissing('exam.examCodes');

            $questionCount = (int) $submission->total_questions;
            $answers = $this->input('answers', []);

            for ($i = 1; $i <= $questionCount; $i++) {
                if (!array_key_exists((string) $i, $answers) && !array_key_exists($i, $answers)) {
                    $validator->errors()->add(
                        "answers.$i",
                        "Thiếu dữ liệu câu {$i}."
                    );
                }
            }

            $examCodeId = (int) $this->input('exam_code_id');

            $belongsToSameExam = $submission->exam
                ->examCodes()
                ->whereKey($examCodeId)
                ->exists();

            if (!$belongsToSameExam) {
                $validator->errors()->add(
                    'exam_code_id',
                    'Mã đề được chọn không thuộc kỳ thi của bài chấm này.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'student_code.required' => 'Vui lòng nhập mã số sinh viên.',
            'student_code.max' => 'Mã số sinh viên không được vượt quá 50 ký tự.',

            'detected_exam_code.max' => 'Mã đề AI đọc không được vượt quá 20 ký tự.',
            'sheet_number.max' => 'Số thứ tự không được vượt quá 20 ký tự.',

            'exam_code_id.required' => 'Vui lòng chọn mã đề dùng để chấm.',
            'exam_code_id.exists' => 'Mã đề dùng để chấm không tồn tại.',

            'answers.required' => 'Không có dữ liệu đáp án.',
            'answers.array' => 'Dữ liệu đáp án không hợp lệ.',
            'answers.*.in' => 'Đáp án chỉ được là A, B, C hoặc D.',

            'note.max' => 'Ghi chú chỉnh sửa không được vượt quá 1000 ký tự.',
            'review_note.max' => 'Ghi chú chỉnh sửa không được vượt quá 1000 ký tự.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $answers = $this->input('answers', []);

        if (is_array($answers)) {
            $normalizedAnswers = [];

            foreach ($answers as $key => $value) {
                $answer = strtoupper(trim((string) $value));

                $normalizedAnswers[$key] = in_array($answer, ['A', 'B', 'C', 'D'], true)
                    ? $answer
                    : null;
            }

            $answers = $normalizedAnswers;
        }

        $this->merge([
            'student_code' => strtoupper(trim((string) $this->student_code)),

            'detected_exam_code' => $this->detected_exam_code !== null
                ? strtoupper(trim((string) $this->detected_exam_code))
                : null,

            'sheet_number' => $this->sheet_number !== null
                ? trim((string) $this->sheet_number)
                : null,

            'exam_code_id' => $this->exam_code_id !== null
                ? (int) $this->exam_code_id
                : null,

            'answers' => $answers,

            'note' => $this->note !== null
                ? trim((string) $this->note)
                : null,

            'review_note' => $this->review_note !== null
                ? trim((string) $this->review_note)
                : null,
        ]);
    }
}
