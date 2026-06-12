<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnswerKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // SỬA size:50 thành size:40 ở dòng này
            'answers' => ['required', 'array', 'size:40'],
            'answers.*' => ['required', 'string', 'in:A,B,C,D'],
        ];
    }

    public function messages(): array
    {
        return [
            'exam_code.required' => 'Vui lòng nhập mã đề.',
            'answers.required' => 'Vui lòng chọn đầy đủ đáp án.',
            'answers.size' => 'Vui lòng chọn đủ 40 câu hỏi.',
            'answers.*.required' => 'Có câu hỏi chưa được chọn đáp án.',
            'answers.*.in' => 'Đáp án không hợp lệ.',
        ];
    }
}
