<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'model',
        'sender_type',
        'message_type',
        'message',
        'image_path',
        'model_provider',
        'model_name',
        'token_usage',
    ];

    protected function casts(): array
    {
        return ['token_usage' => 'integer'];
    }

    /**
     * @return BelongsTo<ChatConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }
}
