<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PlanFeature extends Pivot
{
    /**
     * The table associated with the model.
     */
    protected $table = 'plan_feature';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = true;

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'limits' => 'array',
        ];
    }
}
