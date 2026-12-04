<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Inventory record: the stock of one medicine in one pharmacy.
 *
 * The table has its own id, so this is an explicit pivot model that is also
 * usable on its own (PharmacyMedicine::create(), ::where(), ...).
 */
class PharmacyMedicine extends Pivot
{
    use HasFactory;

    protected $table = 'pharmacy_medicines';

    public $incrementing = true;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pharmacy_id',
        'medicine_id',
        'stock_quantity',
        'last_updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_quantity' => 'integer',
            'last_updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep last_updated_at in step with the stock, unless it is set explicitly.
        static::saving(function (PharmacyMedicine $inventory): void {
            if ($inventory->isDirty('stock_quantity') && ! $inventory->isDirty('last_updated_at')) {
                $inventory->last_updated_at = now();
            }
        });
    }

    /**
     * @return BelongsTo<Pharmacy, $this>
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
