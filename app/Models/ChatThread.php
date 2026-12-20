<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatThread extends Model
{
    protected $fillable = ['user_id', 'session_key', 'email', 'topic', 'status', 'ticket_id', 'inquiry_id', 'escalate_reason', 'ip'];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function add(string $sender, string $body): ChatMessage
    {
        $message = $this->messages()->create(['sender' => $sender, 'body' => mb_substr($body, 0, 4000)]);
        $this->touch();

        return $message;
    }
}
