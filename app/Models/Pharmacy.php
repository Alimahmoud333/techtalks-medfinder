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

    /**
     * @var list<string>
     */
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
     * Only approved pharmacies are visible in public discovery.
     *
     * @param  Builder<Pharmacy>  $query
     * @return Builder<Pharmacy>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Staff members (users.pharmacy_id).
     *
     * @return HasMany<User, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class, 'pharmacy_id');
    }

    /**
     * @return HasMany<PharmacyRegistrationRequest, $this>
     */
    public function registrationRequests(): HasMany
    {
        return $this->hasMany(PharmacyRegistrationRequest::class);
    }

    /**
     * Medicines stocked by this pharmacy, with the inventory data.
     *
     * @return BelongsToMany<Medicine, $this>
     */
    public function medicines(): BelongsToMany
    {
        return $this->belongsToMany(Medicine::class, 'pharmacy_medicines')
            ->using(PharmacyMedicine::class)
            ->withPivot(['id', 'stock_quantity', 'last_updated_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<PharmacyMedicine, $this>
     */
    public function pharmacyMedicines(): HasMany
    {
        return $this->hasMany(PharmacyMedicine::class);
    }

    /**
     * @return HasMany<StockInquiry, $this>
     */
    public function stockInquiries(): HasMany
    {
        return $this->hasMany(StockInquiry::class);
    }
}
