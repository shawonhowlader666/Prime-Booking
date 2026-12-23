<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A paper of a staff member, kept on the private disk. */
class StaffDocument extends Model
{
    public const TYPES = [
        'nid' => 'NID / passport', 'photo' => 'Photo', 'cv' => 'CV', 'contract' => 'Appointment letter / contract',
        'certificate' => 'Certificate', 'clearance' => 'Clearance / release', 'other' => 'Other',
    ];

    protected $guarded = ['id'];

    protected $casts = ['expires_on' => 'date'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
