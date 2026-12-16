<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Transaction extends Model
{
    public const POSTED = 'posted';

    public const VOIDED = 'voided';

    protected $guarded = [];

    protected $casts = ['posted_at' => 'datetime', 'voided_at' => 'datetime', 'legacy_is_safe' => 'boolean'];

    public function lines(): HasMany
    {
        return $this->hasMany(TransactionLine::class)->orderBy('line_no');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
