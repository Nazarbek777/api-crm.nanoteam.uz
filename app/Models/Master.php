<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Master extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'status',
        'operator_id',
        'last_conversation_date',
        'specialization',
        'address',
        'telegram_username',
        'experience_years',
        'region',
        'district',
    ];

    protected $casts = [
        'last_conversation_date' => 'datetime',
    ];

    /**
     * Get the operator that owns the master
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * Get conversations for this master
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Get reminders for this master
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * Get notifications for this master
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function smsLogs(): MorphMany
    {
        return $this->morphMany(SmsLog::class, 'recipient');
    }
}
