<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class ScanAnswerKeyRequest extends FormRequest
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
        return [
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:20480',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Vui lòng chọn ảnh phiếu đáp án.',
            'image.image' => 'Tệp tải lên phải là ảnh.',
            'image.mimes' => 'Ảnh phải có định dạng JPG, JPEG hoặc PNG.',
            'image.max' => 'Ảnh không được vượt quá 20MB.',
        ];
    }
}
