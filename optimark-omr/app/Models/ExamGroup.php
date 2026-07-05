<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamGroup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'exam_id',
        'exam_code_id',
        'group_name',
        'exam_date',
        'exam_shift',
        'exam_room',
        'status',
        'results_published_at',
        'results_published_by',
        'result_notification_sent_at',
        'result_notification_count',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'results_published_at' => 'datetime',
        'result_notification_sent_at' => 'datetime',
        'result_notification_count' => 'integer',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examCode(): BelongsTo
    {
        return $this->belongsTo(ExamCode::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function resultsPublishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'results_published_by');
    }
}
