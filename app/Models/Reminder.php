<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $fillable = [
        'user_id',
        'master_id',
        'client_id',
        'reminder_date',
        'note',
        'is_completed',
    ];

    protected $casts = [
        'reminder_date' => 'datetime',
        'is_completed' => 'boolean',
    ];

    /**
     * Get the user that owns the reminder
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the master (if JobBank reminder)
     */
    public function master(): BelongsTo
    {
        return $this->belongsTo(Master::class);
    }

    /**
     * Get the client (if UyTV reminder)
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
