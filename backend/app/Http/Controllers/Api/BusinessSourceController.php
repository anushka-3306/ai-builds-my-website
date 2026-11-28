<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;
use App\Services\SourceTextExtractor;
use Illuminate\Support\Facades\Storage;
use Throwable;
use App\Models\ExtractedFact;
use App\Services\BusinessFactExtractionService;
use Illuminate\Support\Facades\Log;

class BusinessSourceController extends Controller
{

/**
 * List sources belonging to a business owned by the authenticated user.
 */
public function index(Request $request, int $businessId)
{
    $business = $request->user()
        ->businesses()
        ->findOrFail($businessId);

    $sources = $business->sources()
        ->latest()
        ->get([
            'id',
            'business_id',
            'source_type',
            'source_name',
            'source_url',
            'mime_type',
            'processing_status',
            'error_message',
            'created_at',
            'updated_at',
        ]);

    return response()->json([
        'message' => 'Business sources retrieved successfully.',
        'sources' => $sources,
    ], 200);
}

    /**
     * Add a website URL as a business source.
     */
    public function storeUrl(Request $request, int $businessId)
    {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        $source = $business->sources()->create([
            'source_type' => 'url',
            'source_name' => parse_url($validated['url'], PHP_URL_HOST),
            'source_url' => $validated['url'],
            'processing_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Website source added successfully.',
            'source' => $source,
        ], 201);
    }
    /**
 * Upload a business document as a source.
 */
public function storeFile(Request $request, int $businessId)
{
    $business = $request->user()
        ->businesses()
        ->findOrFail($businessId);

    $validated = $request->validate([
        'file' => [
            'required',
            'file',
            'mimes:pdf,txt,doc,docx',
            'max:10240',
        ],
    ]);

    $file = $validated['file'];

    $path = $file->store(
        "business-sources/{$business->id}",
        'local'
    );

    $source = $business->sources()->create([
        'source_type' => 'file',
        'source_name' => $file->getClientOriginalName(),
        'file_path' => $path,
        'mime_type' => $file->getMimeType(),
        'processing_status' => 'pending',
    ]);

    return response()->json([
        'message' => 'Document uploaded successfully.',
        'source' => $source,
    ], 201);
}
/**
 * Extract and store text from an uploaded PDF.
 */
public function extractText(
    Request $request,
    int $businessId,
    int $sourceId,
    SourceTextExtractor $extractor
) {
    $business = $request->user()
        ->businesses()
        ->findOrFail($businessId);

    $source = $business->sources()->findOrFail($sourceId);

    if ($source->source_type !== 'file' ||
        $source->mime_type !== 'application/pdf') {
        return response()->json([
            'message' => 'This source is not a PDF file.',
        ], 422);
    }

    try {
        $source->update([
            'processing_status' => 'processing',
            'error_message' => null,
        ]);

        $filePath = Storage::disk('local')
            ->path($source->file_path);

        $extractedText = $extractor->extractPdfText($filePath);

        $source->update([
            'extracted_text' => $extractedText,
            'processing_status' => 'completed',
        ]);

        return response()->json([
            'message' => 'PDF text extracted successfully.',
            'source' => $source->fresh(),
            'extracted_text' => $extractedText,
        ], 200);

    } catch (Throwable $exception) {
        $source->update([
            'processing_status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);

        return response()->json([
            'message' => 'PDF text extraction failed.',
        ], 422);
    }
}

/**
 * Extract structured business facts from an already processed source.
 */
public function extractFacts(
    Request $request,
    int $businessId,
    int $sourceId,
    BusinessFactExtractionService $extractor
) {
    $business = $request->user()
        ->businesses()
        ->findOrFail($businessId);

    $source = $business->sources()->findOrFail($sourceId);

    if (empty($source->extracted_text)) {
        return response()->json([
            'message' => 'Extract text from this source before extracting business facts.',
        ], 422);
    }

    $existingFacts = ExtractedFact::where(
        'business_source_id',
        $source->id
    )->exists();

    if ($existingFacts) {
        return response()->json([
            'message' => 'Facts have already been extracted from this source. Review the existing facts instead of extracting again.',
        ], 409);
    }

    try {
        $result = $extractor->extract($business, $source);

        return response()->json([
            'message' => 'Business facts extracted successfully.',
            'facts_saved' => $result['facts_saved'],
            'facts' => $result['facts'],
            'missing_information' => $result['missing_information'],
        ], 200);

    } catch (\Throwable $exception) {
        Log::warning('Business fact extraction failed.', [
            'business_id' => $business->id,
            'source_id' => $source->id,
            'error' => $exception->getMessage(),
        ]);

        return response()->json([
            'message' => 'AI fact extraction failed. Please check your Gemini API configuration or quota and try again.',
        ], 422);
    }
}

}