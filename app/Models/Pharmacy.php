<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacy extends Model
{
    use HasFactory;

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'owner_id',
        'name',
        'address',
        'city',
        'area',
        'phone_number',
        'status',
    ];

    /**
     * Return approved pharmacies only.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * The user who owns this pharmacy.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Registration requests associated with this pharmacy.
     */
    public function registrationRequests(): HasMany
    {
        return $this->hasMany(
            PharmacyRegistrationRequest::class,
            'pharmacy_id'
        );
    }

    /**
     * Medicines stocked by this pharmacy.
     */
    public function medicines(): BelongsToMany
    {
        return $this->belongsToMany(
            Medicine::class,
            'pharmacy_medicines'
        )
            ->using(PharmacyMedicine::class)
            ->withPivot([
                'id',
                'stock_quantity',
                'last_updated_at',
            ])
            ->withTimestamps();
    }

    /**
     * Inventory records belonging to this pharmacy.
     */
    public function pharmacyMedicines(): HasMany
    {
        return $this->hasMany(
            PharmacyMedicine::class,
            'pharmacy_id'
        );
    }

    /**
     * Stock inquiries sent to this pharmacy.
     */
    public function stockInquiries(): HasMany
    {
        return $this->hasMany(
            StockInquiry::class,
            'pharmacy_id'
        );
    }
}