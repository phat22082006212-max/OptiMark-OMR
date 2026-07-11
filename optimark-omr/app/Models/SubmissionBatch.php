<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubmissionBatch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'exam_id',
        'exam_code_id',
        'exam_group_id',
        'teacher_id',
        'title',
        'note',
        'total_files',
        'processed_files',
        'success_files',
        'warning_files',
        'error_files',
        'status',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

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

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function queueItems(): HasMany
    {
        return $this->hasMany(GradingQueueItem::class);
    }
}
