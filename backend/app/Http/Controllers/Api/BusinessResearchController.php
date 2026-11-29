<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\BusinessResearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BusinessResearchController extends Controller
{
    public function store(
        Request $request,
        int $businessId,
        BusinessResearchService $researchService
    ): JsonResponse {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        try {
            $result = $researchService->research($business);

            return response()->json($result);
        } catch (Throwable $exception) {
            Log::error('Business web research failed.', [
                'business_id' => $business->id,
                'user_id' => $request->user()->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Business research could not be completed. Please try again.',
            ], 422);
        }
    }
}
