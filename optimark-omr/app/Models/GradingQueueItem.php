<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradingQueueItem extends Model
{
    protected $fillable = [
        'submission_batch_id',
        'position',
        'image_path',
        'original_filename',
        'mime_type',
        'status',
        'attempts',
        'error_message',
        'submission_id',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SubmissionBatch::class, 'submission_batch_id');
    }
}
