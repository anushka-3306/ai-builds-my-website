<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\ExtractedFact;
use Illuminate\Http\Request;

class FactReviewController extends Controller
{
    public function index(Request $request, int $businessId)
    {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $facts = $business->extractedFacts()
            ->with('source:id,source_name,source_type,source_url')
            ->orderBy('fact_key')
            ->get();

        return response()->json([
            'business' => [
                'id' => $business->id,
                'name' => $business->name,
            ],
            'summary' => [
                'total' => $facts->count(),
                'pending' => $facts->where(
                    'verification_status',
                    ExtractedFact::STATUS_PENDING
                )->count(),
                'verified' => $facts->where(
                    'verification_status',
                    ExtractedFact::STATUS_VERIFIED
                )->count(),
                'rejected' => $facts->where(
                    'verification_status',
                    ExtractedFact::STATUS_REJECTED
                )->count(),
            ],
            'facts' => $facts,
        ]);
    }

    public function update(
    Request $request,
    int $businessId,
    int $factId
) {
    $business = $request->user()
        ->businesses()
        ->findOrFail($businessId);

    $validated = $request->validate([
        'verification_status' => [
            'required',
            'in:verified,rejected',
        ],
    ]);

    $fact = $business->extractedFacts()
        ->findOrFail($factId);

    if (
        $validated['verification_status'] === ExtractedFact::STATUS_VERIFIED &&
        $fact->classification !== ExtractedFact::CLASSIFICATION_SOURCE_SUPPORTED
    ) {
        return response()->json([
            'message' => 'Only source-supported facts can be verified. Illustrative or uncertain facts must be confirmed with the business owner first.',
        ], 422);
    }

    $fact->update([
        'verification_status' => $validated['verification_status'],
    ]);
    \App\Models\AuditLog::create([
    'user_id' => $request->user()->id,
    'business_id' => $business->id,
    'action' => 'fact_' . $validated['verification_status'],
    'entity_type' => 'extracted_fact',
    'entity_id' => $fact->id,
    'description' => 'Business fact review status changed.',
    'metadata' => [
        'fact_key' => $fact->fact_key,
        'classification' => $fact->classification,
        'verification_status' => $validated['verification_status'],
        'source_id' => $fact->business_source_id,
    ],
    'ip_address' => $request->ip(),
]);

    return response()->json([
        'message' => 'Fact review status updated successfully.',
        'fact' => $fact->fresh(),
    ]);
}

}