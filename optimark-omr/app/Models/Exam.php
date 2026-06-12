<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'teacher_id',
        'subject_name',
        'subject_code',
        'class_group',
        'credits',
        'semester',
        'school_year',
        'exam_date',
        'exam_shift',
        'room',
        'question_count',
        'score_scale',
        'status',
        'is_published',
        'published_at',

        'academic_year',
        'credit_count',
        'exam_room',
        'process_percent',
        'lecturer_name',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'published_at' => 'datetime',
        'is_published' => 'boolean',
        'score_scale' => 'decimal:2',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function examCodes(): HasMany
    {
        return $this->hasMany(ExamCode::class);
    }

    public function answerKeys(): HasMany
    {
        return $this->hasMany(AnswerKey::class);
    }

    public function examStudents(): HasMany
    {
        return $this->hasMany(ExamStudent::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function submissionBatches(): HasMany
    {
        return $this->hasMany(SubmissionBatch::class);
    }
}
