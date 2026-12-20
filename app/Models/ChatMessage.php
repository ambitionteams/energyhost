<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['chat_thread_id', 'sender', 'body', 'rating'];

    protected $casts = ['rating' => 'integer'];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'chat_thread_id');
    }

    /** What the widget gets: never internal fields. */
    public function toWidget(): array
    {
        return ['id' => $this->id, 'sender' => $this->sender, 'body' => $this->body];
    }
}
