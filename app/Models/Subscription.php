<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Subscription extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['starts_at' => 'datetime', 'trial_ends_at' => 'datetime', 'ends_at' => 'datetime'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isUsable(): bool
    {
        $until = $this->status === 'trial' ? $this->trial_ends_at : $this->ends_at;

        return in_array($this->status, ['trial', 'active'], true) && ($until === null || $until->isFuture());
    }
}
