<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamStudent extends Model
{
    protected $fillable = [
        'exam_id',
        'exam_code_id',
        'student_code',
        'student_name',
        'date_of_birth',
        'class_group',
        'sheet_number',
        'sort_order',
        'imported_by',
        'imported_at',
        'extra_data',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'imported_at' => 'datetime',
        'extra_data' => 'array',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function examCode(): BelongsTo
    {
        return $this->belongsTo(ExamCode::class);
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
