<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Conversation extends Model
{
    protected $fillable = [
        'user_id',
        'master_id',
        'client_id',
        'note',
        'conversation_date',
        'conversation_type',
        'result',
        'topic',
        'next_action',
    ];

    protected $casts = [
        'conversation_date' => 'datetime',
    ];

    /**
     * Get the user that created the conversation
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the master (if JobBank conversation)
     */
    public function master(): BelongsTo
    {
        return $this->belongsTo(Master::class);
    }

    /**
     * Get the client (if UyTV conversation)
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
