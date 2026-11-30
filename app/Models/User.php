<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */

    use HasApiTokens,HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_PHARMACY_OWNER = 'pharmacy_owner';

    public const ROLE_ADMIN = 'admin';

    /**
     * Every supported role.
     *
     * @var list<string>
     */
    public const ROLES = [
        self::ROLE_CUSTOMER,
        self::ROLE_PHARMACY_OWNER,
        self::ROLE_ADMIN,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'avatar',
        'name',
        'email',
        'password',
        'phone_number',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Pharmacies owned by this user (pharmacies.owner_id).
     *
     * @return HasMany<Pharmacy, $this>
     */
    public function pharmacies(): HasMany
    {
        return $this->hasMany(Pharmacy::class, 'owner_id');
    }

    /**
     * Registration requests this user submitted.
     *
     * @return HasMany<PharmacyRegistrationRequest, $this>
     */
    public function pharmacyRegistrationRequests(): HasMany
    {
        return $this->hasMany(PharmacyRegistrationRequest::class, 'user_id');
    }

    /**
     * Registration requests this user reviewed (admins).
     *
     * @return HasMany<PharmacyRegistrationRequest, $this>
     */
    public function reviewedPharmacyRegistrationRequests(): HasMany
    {
        return $this->hasMany(PharmacyRegistrationRequest::class, 'reviewed_by');
    }

    /**
     * Stock inquiries this user (a customer) submitted.
     *
     * @return HasMany<StockInquiry, $this>
     */
    public function stockInquiries(): HasMany
    {
        return $this->hasMany(StockInquiry::class, 'user_id');
    }

    /**
     * Stock inquiries this user answered (a pharmacy owner).
     *
     * @return HasMany<StockInquiry, $this>
     */
    public function respondedStockInquiries(): HasMany
    {
        return $this->hasMany(StockInquiry::class, 'responded_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Role helpers
    |--------------------------------------------------------------------------
    */

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(self::ROLE_CUSTOMER);
    }

    public function isPharmacyOwner(): bool
    {
        return $this->hasRole(self::ROLE_PHARMACY_OWNER);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    /**
     * Resource ownership check.
     *
     * A role alone is not enough: a pharmacy owner may only manage the
     * pharmacies they own (pharmacies.owner_id). Admins and customers have
     * no pharmacy-scoped access.
     */
    public function canAccessPharmacy(Pharmacy $pharmacy): bool
    {
        return match ($this->role) {
            self::ROLE_PHARMACY_OWNER => (int) $pharmacy->owner_id === (int) $this->id,
            default => false,
        };
    }
}