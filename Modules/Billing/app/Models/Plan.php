<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Tenant\Models\Tenant;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'stripe_price_id',
        'paypal_plan_id',
        'price',
        'features',
        'is_active',
        'sort_order',
        'tier',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'tier' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function featureRecords(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'plan_feature')
            ->using(PlanFeature::class)
            ->withPivot('limits')
            ->withTimestamps();
    }

    public function hasFeature(string $featureSlug): bool
    {
        return $this->featureRecords()
            ->where('slug', $featureSlug)
            ->where('is_active', true)
            ->exists();
    }

    public function getFeatureLimit(string $featureSlug, string $limitKey): mixed
    {
        $feature = $this->featureRecords()
            ->where('slug', $featureSlug)
            ->first();

        if (! $feature) {
            return null;
        }

        $limits = $feature->pivot->limits;

        // Handle JSON string case (fallback if pivot casts don't work)
        if (is_string($limits)) {
            $limits = json_decode($limits, true) ?? [];
        }

        if (! is_array($limits)) {
            return null;
        }

        return $limits[$limitKey] ?? null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    protected static function newFactory()
    {
        return \Modules\Billing\Database\Factories\PlanFactory::new();
    }
}
