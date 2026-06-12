<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionReviewLog extends Model
{
    protected $fillable = [
        'submission_id',
        'reviewed_by',
        'before_answers',
        'after_answers',
        'changed_questions',
        'before_meta',
        'after_meta',
        'metadata_changes',
        'note',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'before_answers' => 'array',
        'after_answers' => 'array',
        'changed_questions' => 'array',
        'before_meta' => 'array',
        'after_meta' => 'array',
        'metadata_changes' => 'array',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
