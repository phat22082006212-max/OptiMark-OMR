<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'submission_batch_id',
        'exam_id',
        'exam_code_id',
        'exam_group_id',
        'teacher_id',
        'student_code',
        'student_code_key',
        'student_name',
        'sheet_number',
        'detected_exam_code',
        'original_filename',
        'original_image_path',
        'aligned_image_path',
        'annotated_image_path',
        'total_questions',
        'correct_count',
        'wrong_count',
        'blank_count',
        'multiple_count',
        'score',
        'status',
        'answers',
        'result_details',
        'warnings',
        'graded_by',
        'graded_at',
        'final_answers',
        'manual_overrides',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'result_details' => 'array',
        'warnings' => 'array',
        'score' => 'decimal:2',
        'graded_at' => 'datetime',
        'final_answers' => 'array',
        'manual_overrides' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SubmissionBatch::class, 'submission_batch_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examCode(): BelongsTo
    {
        return $this->belongsTo(ExamCode::class);
    }

    public function examGroup(): BelongsTo
    {
        return $this->belongsTo(ExamGroup::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(SubmissionArtifact::class);
    }

    public function originalArtifact()
    {
        return $this->artifacts()->where('artifact_type', 'original')->first();
    }

    public function annotatedArtifact()
    {
        return $this->artifacts()->where('artifact_type', 'annotated')->first();
    }
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviewLogs(): HasMany
    {
        return $this->hasMany(SubmissionReviewLog::class);
    }
}
