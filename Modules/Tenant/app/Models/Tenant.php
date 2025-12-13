<?php

namespace Modules\Tenant\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, HasFactory;

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'slug', 'data', 'plan_id', 'trial_ends_at', 'is_active'];
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'trial_ends_at' => 'datetime',
            'data' => 'array',
            'is_active' => 'boolean',
        ]);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(\Modules\Billing\Models\Plan::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(TenantSubscription::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    protected static function newFactory()
    {
        return \Modules\Tenant\Database\Factories\TenantFactory::new();
    }
}
