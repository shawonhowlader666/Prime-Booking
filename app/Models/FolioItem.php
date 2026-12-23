<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FolioItem extends Model
{
    use HasFactory, BelongsToTenant;

    protected $fillable = [
        'hotel_id',
        'folio_id',
        'item_type',
        'description',
        'unit_price',
        'quantity',
        'total_amount',
        'posted_by_user_id',
        'posted_at',
        'service_date',
        'service_charge_amount',
        'tax_amount',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'quantity' => 'integer',
        'total_amount' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'posted_at' => 'datetime',
        'service_date' => DateOnly::class,
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_user_id');
    }
}
