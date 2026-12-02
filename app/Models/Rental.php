<?php

namespace App\Models;

use App\Enums\CollateralType;
use App\Enums\RentalStatus;
use Database\Factories\RentalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    /** @use HasFactory<RentalFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'customer_id',
        'user_id',
        'status',
        'start_at',
        'due_at',
        'returned_at',
        'duration_days',
        'subtotal',
        'discount',
        'late_fee',
        'damage_fee',
        'grand_total',
        'waived_amount',
        'waiver_reason',
        'deposit_amount',
        'collateral_type',
        'collateral_note',
        'consent_at',
        'collateral_returned_at',
        'notes',
        'cancelled_at',
        'cancel_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RentalStatus::class,
            'collateral_type' => CollateralType::class,
            'start_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'consent_at' => 'datetime',
            'collateral_returned_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'duration_days' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'late_fee' => 'integer',
            'damage_fee' => 'integer',
            'grand_total' => 'integer',
            'waived_amount' => 'integer',
            'deposit_amount' => 'integer',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', RentalStatus::Active->value);
    }

    public function isOverdue(): bool
    {
        return $this->status === RentalStatus::Active && $this->due_at->isPast();
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<RentalItem, $this>
     */
    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    /**
     * @return HasMany<RentalPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(RentalPhoto::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
