<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subject',
        'subject_code',
        'group',
        'credits',
        'semester',
        'exam_date',
        'exam_shift',
        'room'
    ];

    // Ca thi này THUỘC VỀ 1 Giảng viên
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 1 Ca thi có NHIỀU Đáp án
    public function answerKeys(): HasMany
    {
        return $this->hasMany(AnswerKey::class);
    }

    // 1 Ca thi có NHIỀU Bài nộp (Submissions)
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
    public function examCodes()
    {
        return $this->hasMany(ExamCode::class);
    }
}
