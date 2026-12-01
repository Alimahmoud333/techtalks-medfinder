<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'category',
        'manufacturer',
        'dosage',
    ];

    /**
     * Pharmacies that stock this medicine, with the inventory data.
     *
     * @return BelongsToMany<Pharmacy, $this>
     */
    public function pharmacies(): BelongsToMany
    {
        return $this->belongsToMany(Pharmacy::class, 'pharmacy_medicines')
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
