<?php

namespace App\Scopes;

use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Limit every query to the current hotel. With no hotel on an enforced request, match nothing.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app(TenantContext::class);
        $hotelId = $tenant->id();

        if ($hotelId !== null) {
            $builder->where($model->qualifyColumn('hotel_id'), $hotelId);
        } elseif ($tenant->isEnforced()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
