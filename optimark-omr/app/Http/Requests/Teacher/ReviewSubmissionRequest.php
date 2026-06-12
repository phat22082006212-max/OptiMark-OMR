<?php

namespace App\Http\Requests\Teacher;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'student_code' => ['required', 'string', 'max:50'],
            'detected_exam_code' => ['nullable', 'string', 'max:20'],
            'sheet_number' => ['nullable', 'string', 'max:20'],
            'exam_code_id' => ['required', 'integer', Rule::exists('exam_codes', 'id')],
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'string', 'in:A,B,C,D'],
            'review_note' => ['nullable', 'string', 'max:1000'],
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

            'detected_exam_code.max' => 'Mã đề không được vượt quá 20 ký tự.',
            'sheet_number.max' => 'Số thứ tự không được vượt quá 20 ký tự.',

            'exam_code_id.required' => 'Vui lòng chọn mã đề dùng để chấm.',
            'exam_code_id.exists' => 'Mã đề dùng để chấm không tồn tại.',

            'answers.required' => 'Không có dữ liệu đáp án.',
            'answers.array' => 'Dữ liệu đáp án không hợp lệ.',
            'answers.*.in' => 'Đáp án chỉ được là A, B, C hoặc D.',
            'review_note.max' => 'Ghi chú chỉnh sửa không được vượt quá 1000 ký tự.',
        ];
    }
}
