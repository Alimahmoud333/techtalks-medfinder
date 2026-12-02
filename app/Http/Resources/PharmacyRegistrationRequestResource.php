<?php

namespace App\Http\Resources;

use App\Models\PharmacyRegistrationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes the public representation of a pharmacy registration request.
 *
 * The stored licence path is never exposed. The document lives on a private
 * disk and is reachable only through the admin download endpoint, so the
 * resource returns a URL for that endpoint to admins and nothing at all to
 * the applicant.
 *
 * @mixin PharmacyRegistrationRequest
 */
class PharmacyRegistrationRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = (bool) $request->user()?->isAdmin();

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'pharmacy_name' => $this->pharmacy_name,
            'address' => $this->address,
            'city' => $this->city,
            'area' => $this->area,
            'phone_number' => $this->phone_number,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at,
            'pharmacy_id' => $this->pharmacy_id,
            'created_at' => $this->created_at,

            'license_document_url' => $this->when(
                $isAdmin,
                fn () => url("/api/admin/pharmacy-registration-requests/{$this->id}/license")
            ),

            'applicant' => new UserResource($this->whenLoaded('user')),
            'pharmacy' => new PharmacyResource($this->whenLoaded('pharmacy')),
        ];
    }
}
