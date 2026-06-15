<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamGroup extends Model
{
    protected $fillable = [
        'exam_id',
        'exam_code_id',
        'group_name',
        'class_code',
        'class_name',
        'exam_date',
        'exam_shift',
        'exam_room',
        'student_count',
        'note',
        'status',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'student_count' => 'integer',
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
}
