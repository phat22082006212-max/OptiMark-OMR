<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use SoftDeletes;

    /**
     * Khi xóa mềm kỳ thi -> xóa mềm luôn dữ liệu con để chúng ẩn khỏi các danh sách.
     * Khi khôi phục -> khôi phục lại đúng các con đã bị xóa theo kỳ thi.
     * Khi xóa vĩnh viễn -> để ràng buộc khóa ngoại (cascadeOnDelete) tự xóa cứng con.
     */
    protected static function booted(): void
    {
        static::deleting(function (Exam $exam) {
            if ($exam->isForceDeleting()) {
                return;
            }

            $exam->examCodes()->delete();
            $exam->answerKeys()->delete();
            $exam->examGroups()->delete();
            $exam->submissions()->delete();
            $exam->submissionBatches()->delete();
        });

        static::restoring(function (Exam $exam) {
            $exam->examCodes()->onlyTrashed()->restore();
            $exam->answerKeys()->onlyTrashed()->restore();
            $exam->examGroups()->onlyTrashed()->restore();
            $exam->submissions()->onlyTrashed()->restore();
            $exam->submissionBatches()->onlyTrashed()->restore();
        });
    }

    protected $fillable = [
        'teacher_id',
        'subject_name',
        'subject_code',
        'credits',
        'semester',
        'school_year',
        'question_count',
        'score_scale',
        'status',
        'is_published',
        'published_at',

        'academic_year',
        'credit_count',
        'process_percent',
        'lecturer_name',
    ];

    protected $casts = [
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

    public function examGroups(): HasMany
    {
        return $this->hasMany(ExamGroup::class);
    }

    public function answerKeys(): HasMany
    {
        return $this->hasMany(AnswerKey::class);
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
