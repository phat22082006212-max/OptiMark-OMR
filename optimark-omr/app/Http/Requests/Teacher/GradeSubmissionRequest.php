<?php

namespace App\Http\Requests\Teacher;

use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;

class GradeSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('submission.upload') ?? false)
            && ($this->user()?->hasPermission('submission.grade') ?? false);
    }

    public function rules(): array
    {
        $maxUploadMb = max(1, (int) SystemSetting::getValue('omr_max_upload_mb', 10));
        $maxUploadKb = $maxUploadMb * 1024;

        return [
            'exam_code_id' => [
                'nullable',
                'required_without:exam_group_id',
                'integer',
                'exists:exam_codes,id',
            ],

            'exam_group_id' => [
                'nullable',
                'integer',
                'exists:exam_groups,id',
            ],

            'images' => [
                'nullable',
                'array',
                'max:50',
            ],

            'images.*' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:' . $maxUploadKb,
            ],

            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:' . $maxUploadKb,
            ],

            'batch_title' => [
                'nullable',
                'string',
                'max:180',
            ],

            'note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasSingleImage = $this->hasFile('image');
            $hasMultipleImages = $this->hasFile('images');

            if (!$hasSingleImage && !$hasMultipleImages) {
                $validator->errors()->add(
                    'images',
                    'Vui lòng chọn ít nhất một ảnh phiếu trả lời.'
                );
            }
        });
    }

    public function messages(): array
    {
        $maxUploadMb = max(1, (int) SystemSetting::getValue('omr_max_upload_mb', 10));

        return [
            'exam_code_id.required' => 'Vui lòng chọn mã đề.',
            'exam_code_id.integer' => 'Mã đề không hợp lệ.',
            'exam_code_id.exists' => 'Mã đề không tồn tại.',

            'exam_group_id.integer' => 'Nhóm thi không hợp lệ.',
            'exam_group_id.exists' => 'Nhóm thi không tồn tại.',

            'images.array' => 'Danh sách ảnh tải lên không hợp lệ.',
            'images.max' => 'Mỗi lần chỉ nên tải tối đa 50 ảnh để hệ thống xử lý ổn định.',

            'images.*.required' => 'Ảnh phiếu trả lời không hợp lệ.',
            'images.*.file' => 'Tệp tải lên không hợp lệ.',
            'images.*.image' => 'Tệp tải lên phải là hình ảnh.',
            'images.*.mimes' => 'Ảnh phiếu trả lời phải có định dạng JPG, JPEG hoặc PNG.',
            'images.*.max' => 'Mỗi ảnh phiếu trả lời không được vượt quá ' . $maxUploadMb . 'MB.',

            'image.file' => 'Tệp tải lên không hợp lệ.',
            'image.image' => 'Tệp tải lên phải là hình ảnh.',
            'image.mimes' => 'Ảnh phiếu trả lời phải có định dạng JPG, JPEG hoặc PNG.',
            'image.max' => 'Ảnh phiếu trả lời không được vượt quá ' . $maxUploadMb . 'MB.',

            'batch_title.string' => 'Tên đợt chấm không hợp lệ.',
            'batch_title.max' => 'Tên đợt chấm không được vượt quá 180 ký tự.',

            'note.string' => 'Ghi chú không hợp lệ.',
            'note.max' => 'Ghi chú không được vượt quá 1000 ký tự.',
        ];
    }
}
