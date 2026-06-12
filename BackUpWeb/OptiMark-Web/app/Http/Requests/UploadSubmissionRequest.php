<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exam_id' => ['required', 'exists:exams,id'],
            'exam_code_id' => ['required', 'exists:exam_codes,id'],
            'images' => ['required', 'array'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:51200'],
        ];
    }

    public function messages(): array
    {
        return [
            'exam_id.required' => 'Vui lòng chọn kỳ thi.',
            'exam_id.exists' => 'Kỳ thi không tồn tại.',
            'exam_code_id.required' => 'Vui lòng chọn mã đề.',
            'exam_code_id.exists' => 'Mã đề không tồn tại.',
            'images.required' => 'Vui lòng chọn ít nhất một ảnh bài làm.',
            'images.*.image' => 'Tệp tải lên phải là định dạng ảnh.',
            'images.*.mimes' => 'Ảnh phải có định dạng: jpeg, png, jpg.',
            'images.*.max' => 'Dung lượng ảnh không được vượt quá 50MB.',
        ];
    }
}
