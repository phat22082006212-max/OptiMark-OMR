<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'exam_id',
        'exam_code_id',
        'image_path',
        'result_image_path',
        'total_correct',
        'total_wrong',
        'midterm_score',
        'score',
        'sheet_count',
        'note',
        'status'
    ];

    // Bài nộp này THUỘC VỀ 1 Sinh viên
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Bài nộp này THUỘC VỀ 1 Ca thi
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examCode(): BelongsTo
    {
        return $this->belongsTo(ExamCode::class);
    }
}
