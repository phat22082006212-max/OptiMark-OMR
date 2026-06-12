<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamCode extends Model
{
    use HasFactory;

    protected $fillable = ['exam_id', 'code'];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function answerKeys()
    {
        return $this->hasMany(AnswerKey::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }
}
