<?php

namespace App\Http\Controllers\Api\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\StorePharmacyRegistrationRequest;
use App\Http\Resources\PharmacyRegistrationRequestResource;
use App\Models\PharmacyRegistrationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer-facing side of the pharmacy registration workflow.
 *
 * Every query here is scoped to the authenticated user, so one customer can
 * never read another customer's application.
 */
class PharmacyRegistrationRequestController extends Controller
{
    /**
     * The private disk and directory holding licence documents.
     *
     * A pharmacy licence is a sensitive legal document, so it is deliberately
     * NOT stored on the 'public' disk used for avatars: that disk is served
     * straight from the web root and would be readable by anyone who guessed
     * the path. Admins read it through the download endpoint instead.
     */
    public const LICENSE_DISK = 'local';

    public const LICENSE_DIRECTORY = 'pharmacy-licenses';

    /**
     * Submit a new pharmacy registration request.
     */
    public function store(StorePharmacyRegistrationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // store() generates a hashed filename, so the client's own filename
        // never reaches the filesystem.
        $validated['license_document'] = $request
            ->file('license_document')
            ->store(self::LICENSE_DIRECTORY, self::LICENSE_DISK);

        $validated['user_id'] = $request->user()->id;

        // 'status' is not fillable, so it comes from the model's default
        // ('pending') and cannot be set from the request payload.
        $registrationRequest = PharmacyRegistrationRequest::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration request submitted successfully.',
            'data' => new PharmacyRegistrationRequestResource($registrationRequest),
        ], 201);
    }

    /**
     * List the authenticated customer's own requests, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $registrationRequests = PharmacyRegistrationRequest::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration requests retrieved successfully.',
            'data' => PharmacyRegistrationRequestResource::collection($registrationRequests),
        ]);
    }

    /**
     * Show one of the authenticated customer's own requests.
     *
     * Scoping the lookup by user_id means another customer's request returns
     * 404 rather than 403 — the response does not reveal that it exists.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $registrationRequest = PharmacyRegistrationRequest::query()
            ->where('user_id', $request->user()->id)
            ->with('pharmacy')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Pharmacy registration request retrieved successfully.',
            'data' => new PharmacyRegistrationRequestResource($registrationRequest),
        ]);
    }
}
