<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Client extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'house_type',
        'payment_method',
        'status',
        'operator_id',
        'last_conversation_date',
    ];

    protected $casts = [
        'last_conversation_date' => 'datetime',
    ];

    /**
     * Get the operator that owns the client
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * Get conversations for this client
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Get reminders for this client
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function smsLogs(): MorphMany
    {
        return $this->morphMany(SmsLog::class, 'recipient');
    }
}
