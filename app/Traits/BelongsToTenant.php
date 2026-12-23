<?php

namespace App\Traits;

use App\Models\Hotel;
use App\Scopes\TenantScope;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (empty($model->hotel_id)) {
                $model->hotel_id = app(TenantContext::class)->id();
            }
        });
    }

    /**
     * Get the hotel/tenant that owns the record.
     */
    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }
}
