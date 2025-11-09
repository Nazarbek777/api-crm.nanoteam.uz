<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operator extends Model
{
    protected $fillable = [
        'user_id',
        'section_type',
    ];

    /**
     * Get the user that owns the operator
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get masters for this operator (JobBank)
     */
    public function masters(): HasMany
    {
        return $this->hasMany(Master::class);
    }

    /**
     * Get clients for this operator (UyTV)
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
