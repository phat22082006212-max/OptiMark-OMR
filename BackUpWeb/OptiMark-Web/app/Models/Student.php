<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_code',
        'last_name',
        'first_name',
        'class_name'
    ];

    // 1 Sinh viên có NHIỀU Bài nộp
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
