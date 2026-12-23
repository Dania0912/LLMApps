<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'model',
        'ai_persona_id',
        'system_prompt',
        'temperature',
        'top_p',
        'num_ctx',
        'max_tokens',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function aiPersona()
    {
        return $this->belongsTo(AiPersona::class);
    }
}
