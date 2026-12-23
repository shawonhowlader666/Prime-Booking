<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Auth\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** An employee of Prime Booking. With a user_id they can also sign in to the admin panel. */
class StaffMember extends Model
{
    use SoftDeletes;

    public const EMPLOYMENT_TYPES = ['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'];
    public const STATUSES = ['active' => 'Working', 'resigned' => 'Resigned', 'terminated' => 'Terminated'];
    public const PAY_METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];
    public const WEEKDAYS = [6 => 'Saturday', 7 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'];
    public const SALARY_FIELDS = ['basic_salary', 'house_allowance', 'medical_allowance', 'transport_allowance', 'salary_method', 'salary_account'];

    protected $guarded = ['id'];

    protected $casts = [
        'permission_grants'   => 'array',
        'permission_denies'   => 'array',
        'weekly_off'          => 'array',
        'joined_on'           => 'date',
        'probation_ends_on'   => 'date',
        'left_on'             => 'date',
        'date_of_birth'       => 'date',
        'nid_number'          => 'encrypted',
        'salary_account'      => 'encrypted',
        'basic_salary'        => 'decimal:2',
        'house_allowance'     => 'decimal:2',
        'medical_allowance'   => 'decimal:2',
        'transport_allowance' => 'decimal:2',
    ];

    protected $hidden = ['nid_number', 'salary_account'];

    /** @var list<string>|null */
    private ?array $permissionCache = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(StaffRole::class, 'staff_role_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(StaffDepartment::class, 'department_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(StaffLeaveRequest::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(StaffPayslip::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(StaffAdvance::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function scopeWorking(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function isWorking(): bool
    {
        return $this->status === 'active' && ! $this->trashed();
    }

    /** Can this person open the admin panel right now? */
    public function hasLogin(): bool
    {
        return $this->user !== null && ! $this->user->trashed() && $this->user->isAdmin();
    }

    /** Role ticks plus personal extras, minus personal removals. @return list<string> */
    public function permissions(): array
    {
        return $this->permissionCache ??= $this->isWorking()
            ? AdminAccess::clean(array_diff(
                array_merge($this->role?->permissionList() ?? [], $this->permission_grants ?? []),
                $this->permission_denies ?? []
            ))
            : [];
    }

    public function monthlyAllowances(): float
    {
        return round((float) $this->house_allowance + (float) $this->medical_allowance + (float) $this->transport_allowance, 2);
    }

    public function monthlySalary(): float
    {
        return round((float) $this->basic_salary + $this->monthlyAllowances(), 2);
    }

    /** Employee codes are never reused, also not those of removed people. */
    public static function nextCode(): string
    {
        $last = self::withTrashed()->where('employee_code', 'like', 'PB-%')->pluck('employee_code')
            ->map(fn ($code) => (int) preg_replace('/\D/', '', $code))->max() ?? 0;

        return sprintf('PB-%04d', $last + 1);
    }
}
