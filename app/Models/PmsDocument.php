<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A hotel paper (licence, NID ...). The file is on the private disk and only a super admin can open it. */
class PmsDocument extends Model
{
    public const DISK     = 'local';
    public const PENDING  = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'pms_hotel_id', 'type', 'number', 'expires_on', 'path', 'original_name', 'mime', 'size',
        'status', 'review_note', 'uploaded_by', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = ['expires_on' => 'date', 'reviewed_at' => 'datetime', 'size' => 'integer'];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(PmsHotel::class, 'pms_hotel_id')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function getLabelAttribute(): string
    {
        return config("pms.documents.{$this->type}.label", $this->type);
    }
}
