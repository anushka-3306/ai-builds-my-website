<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    /**
     * Create a new business for the authenticated user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $business = $request->user()->businesses()->create([
            ...$validated,
            'status' => 'draft',
        ]);

        return response()->json([
            'message' => 'Business created successfully.',
            'business' => $business,
        ], 201);
    }

    /**
 * List all businesses belonging to the authenticated user.
 */

public function index(Request $request)
{
    $businesses = $request->user()
        ->businesses()
        ->withCount('sources')
        ->latest()
        ->get();

    return response()->json([
        'message' => 'Businesses retrieved successfully.',
        'businesses' => $businesses,
    ], 200);
}

/**
 * Show a specific business belonging to the authenticated user.
 */
public function show(Request $request, int $id)
{
    $business = $request->user()
        ->businesses()
        ->findOrFail($id);

    return response()->json([
        'message' => 'Business retrieved successfully.',
        'business' => $business,
    ], 200);
}
/**
 * Update a business belonging to the authenticated user.
 */
public function update(Request $request, int $id)
{
    $business = $request->user()
        ->businesses()
        ->findOrFail($id);

    $validated = $request->validate([
        'name' => ['sometimes', 'required', 'string', 'max:255'],
        'city' => ['sometimes', 'required', 'string', 'max:255'],
        'business_type' => ['sometimes', 'nullable', 'string', 'max:255'],
        'description' => ['sometimes', 'nullable', 'string'],
    ]);

    $business->update($validated);

    return response()->json([
        'message' => 'Business updated successfully.',
        'business' => $business->fresh(),
    ], 200);
}
/**
 * Delete a business belonging to the authenticated user.
 */
public function destroy(Request $request, int $id)
{
    $business = $request->user()
        ->businesses()
        ->findOrFail($id);

    $business->delete();

    return response()->json([
        'message' => 'Business deleted successfully.',
    ], 200);
}
}