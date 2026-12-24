<?php

namespace App\Models;

use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One vendor in the admin list. The account that signs in is user(); a row without one has no login yet. */
class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'owner_name',
        'email',
        'phone',
        'saas_plan',
        'commission_rate',
        'status',
        'notes',
    ];

    protected $casts = [
        'commission_rate' => 'float',
        'menus_off'       => 'array',
    ];

    /** Every vendor account has a row here, however it was made (sign-up, user page, bulk action). */
    public static function linkTo(User $user): void
    {
        if (! $user->email) {
            return;
        }
        $tenant = self::withTrashed()->where('user_id', $user->id)->first()
            ?? self::withTrashed()->whereNull('user_id')->where('email', $user->email)->first()
            ?? new self(['name' => $user->name, 'owner_name' => $user->name, 'phone' => $user->phone, 'commission_rate' => AccountingService::defaultCommissionRate()]);

        if (! self::withTrashed()->where('email', $user->email)->whereKeyNot($tenant->id ?? 0)->exists()) {
            $tenant->email = $user->email;
        }
        if (! $tenant->email) {
            return;
        }
        $tenant->forceFill(['user_id' => $user->id, 'deleted_at' => null])->save();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** Vendors of today: not deleted, and the account (if any) still is a vendor. */
    public function scopeListed($query)
    {
        return $query->where(fn ($q) => $q->whereNull('user_id')->orWhereHas('user', fn ($u) => $u->withoutTrashed()->where('role', 'vendor')));
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'vendor_id', 'user_id');
    }

    public function rooms()
    {
        return $this->hasManyThrough(Room::class, Property::class, 'vendor_id', 'property_id', 'user_id', 'id');
    }

    /** [label, badge class] of what the vendor can really do now. */
    public function state(): array
    {
        return match (true) {
            $this->trashed() || $this->user?->trashed() => ['Deleted', 'cancelled'],
            $this->user === null                        => ['No login yet', 'pending'],
            $this->user->isBanned()                     => ['Banned', 'cancelled'],
            $this->user->isSuspended()                  => ['Suspended until ' . $this->user->suspended_until->format('d M Y'), 'cancelled'],
            default                                     => ['Working', 'confirmed'],
        };
    }
}
