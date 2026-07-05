<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_code',
        'subject_name',
        'short_name',
        'credit_count',
        'department_code',
        'department_name',
        'unit_code',
        'unit_name',
        'raw_data',
        'imported_by',
        'imported_at',
    ];

    protected $casts = [
        'credit_count' => 'integer',
        'raw_data' => 'array',
        'imported_at' => 'datetime',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
