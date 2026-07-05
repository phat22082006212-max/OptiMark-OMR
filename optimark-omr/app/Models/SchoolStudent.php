<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolStudent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sheet_number',
        'student_code',
        'student_code_key',
        'last_name',
        'first_name',
        'full_name',
        'date_of_birth',
        'gender',
        'class_code',
        'class_name',
        'admission_year',
        'cohort',
        'student_status',
        'user_id',
        'raw_data',
        'imported_by',
        'imported_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'raw_data' => 'array',
        'imported_at' => 'datetime',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
