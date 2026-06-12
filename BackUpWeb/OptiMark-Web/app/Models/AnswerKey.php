<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnswerKey extends Model
{
    use HasFactory;

    // Đổi 'exam_code' thành 'exam_code_id'
    protected $fillable = [
        'exam_id',
        'exam_code_id',
        'question_number',
        'correct_option'
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    // Thêm quan hệ với bảng exam_codes
    public function examCode(): BelongsTo
    {
        return $this->belongsTo(ExamCode::class);
    }
}
