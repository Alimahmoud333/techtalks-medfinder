<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Pharmacy\PharmacyRegistrationRequestController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\RejectPharmacyRegistrationRequest;
use App\Http\Resources\PharmacyRegistrationRequestResource;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use App\Models\PharmacyRegistrationRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-facing side of the pharmacy registration workflow.
 *
 * Every route reaching this controller is already behind
 * ['auth:sanctum', 'role:admin'].
 */
class PharmacyRegistrationReviewController extends Controller
{
    /**
     * List registration requests for review.
     *
     * Defaults to the pending queue, which is what an admin actually needs;
     * ?status=approved|rejected|all widens it.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', PharmacyRegistrationRequest::STATUS_PENDING);

        $registrationRequests = PharmacyRegistrationRequest::query()
            ->when(
                $status !== 'all',
                fn ($query) => $query->where('status', $status)
            )
            ->with('user')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration requests retrieved successfully.',
            'data' => PharmacyRegistrationRequestResource::collection($registrationRequests),
        ]);
    }

    /**
     * Approve a pending request.
     *
     * Four writes must all succeed or all fail: create the pharmacy, link it
     * to the request, stamp the review fields, and promote the applicant.
     * A partial failure would leave either a pharmacy whose owner is still a
     * customer, or a promoted user with no pharmacy — so this runs in one
     * transaction, and the row is locked and re-checked inside it so two
     * admins approving at the same moment cannot create two pharmacies.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $registrationRequest = PharmacyRegistrationRequest::findOrFail($id);

        $result = DB::transaction(function () use ($registrationRequest, $request) {
            $locked = PharmacyRegistrationRequest::query()
                ->lockForUpdate()
                ->find($registrationRequest->id);

            if ($locked->status !== PharmacyRegistrationRequest::STATUS_PENDING) {
                return null;
            }

            $pharmacy = Pharmacy::create([
                'owner_id' => $locked->user_id,
                'name' => $locked->pharmacy_name,
                'address' => $locked->address,
                'city' => $locked->city,
                'area' => $locked->area,
                'phone_number' => $locked->phone_number,
                'status' => Pharmacy::STATUS_APPROVED,
            ]);

            // Review fields are not mass assignable, so they are set
            // explicitly here and can never arrive from request input.
            $locked->forceFill([
                'status' => PharmacyRegistrationRequest::STATUS_APPROVED,
                'pharmacy_id' => $pharmacy->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            User::whereKey($locked->user_id)->update([
                'role' => User::ROLE_PHARMACY_OWNER,
            ]);

            return [$locked, $pharmacy];
        });

        if ($result === null) {
            return $this->alreadyReviewed($registrationRequest->fresh());
        }

        [$approved, $pharmacy] = $result;

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration request approved successfully.',
            'data' => [
                'request' => new PharmacyRegistrationRequestResource($approved),
                'pharmacy' => new PharmacyResource($pharmacy),
            ],
        ]);
    }

    /**
     * Reject a pending request, with a mandatory reason.
     *
     * No pharmacy is created and the applicant's role is left untouched.
     */
    public function reject(
        RejectPharmacyRegistrationRequest $request,
        int $id
    ): JsonResponse {
        $registrationRequest = PharmacyRegistrationRequest::findOrFail($id);

        $rejected = DB::transaction(function () use ($registrationRequest, $request) {
            $locked = PharmacyRegistrationRequest::query()
                ->lockForUpdate()
                ->find($registrationRequest->id);

            if ($locked->status !== PharmacyRegistrationRequest::STATUS_PENDING) {
                return null;
            }

            $locked->forceFill([
                'status' => PharmacyRegistrationRequest::STATUS_REJECTED,
                'rejection_reason' => $request->validated('rejection_reason'),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            return $locked;
        });

        if ($rejected === null) {
            return $this->alreadyReviewed($registrationRequest->fresh());
        }

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration request rejected.',
            'data' => new PharmacyRegistrationRequestResource($rejected),
        ]);
    }

    /**
     * Download the licence document of a request.
     *
     * The document is stored on a private disk, so this endpoint is the only
     * way to read it and it is admin-only.
     */
    public function license(int $id): StreamedResponse
    {
        $registrationRequest = PharmacyRegistrationRequest::findOrFail($id);

        $disk = Storage::disk(PharmacyRegistrationRequestController::LICENSE_DISK);

        abort_unless(
            $disk->exists($registrationRequest->license_document),
            404,
            'Licence document not found.'
        );

        return $disk->download($registrationRequest->license_document);
    }

    /**
     * 409 for an attempt to review a request that was already decided.
     */
    private function alreadyReviewed(PharmacyRegistrationRequest $registrationRequest): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => "This registration request has already been {$registrationRequest->status}.",
        ], 409);
    }
}
