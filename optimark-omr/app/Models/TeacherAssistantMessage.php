<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssistantMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'model',
        'input_tokens',
        'output_tokens',
        'total_tokens',
        'cost_usd',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'cost_usd' => 'decimal:6',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(TeacherAssistantConversation::class, 'conversation_id');
    }
}
