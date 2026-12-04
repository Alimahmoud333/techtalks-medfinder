<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyPolicy
{
    public function updateStock(User $user, Pharmacy $pharmacy): bool
    {
        return $user->canAccessPharmacy($pharmacy);
    }
}
