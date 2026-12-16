<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A client (one Sarafi business). Each tenant has its own database.
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $keyType = 'string';

    /** Ids are slugs chosen in the control panel, never auto-incremented. */
    public function getIncrementing()
    {
        return false;
    }

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'status', 'locale'];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function imports(): HasMany
    {
        return $this->hasMany(TenantImport::class);
    }
}
