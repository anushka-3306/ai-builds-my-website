<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExtractedFact;
use App\Services\BusinessFactExtractionService;
use App\Services\SourceTextExtractor;
use App\Services\WebpageTextExtractor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BusinessSourceController extends Controller
{
    public function index(Request $request, int $businessId)
    {
        $business = $request->user()->businesses()->findOrFail($businessId);
        $sources = $business->sources()->latest()->get([
            'id', 'business_id', 'source_type', 'source_name', 'source_url',
            'mime_type', 'processing_status', 'error_message', 'created_at', 'updated_at',
        ]);

        return response()->json([
            'message' => 'Business sources retrieved successfully.',
            'sources' => $sources,
        ]);
    }

    public function storeUrl(Request $request, int $businessId, WebpageTextExtractor $extractor)
    {
        $business = $request->user()->businesses()->findOrFail($businessId);
        $validated = $request->validate(['url' => ['required', 'url', 'max:2048']]);
        $url = $validated['url'];

        $source = $business->sources()->create([
            'source_type' => 'url',
            'source_name' => parse_url($url, PHP_URL_HOST) ?: 'Website source',
            'source_url' => $url,
            'processing_status' => 'processing',
        ]);

        try {
            $text = $extractor->extract($url);
            $source->update([
                'extracted_text' => $text,
                'processing_status' => 'completed',
                'error_message' => null,
            ]);

            return response()->json([
                'message' => 'Website content extracted successfully.',
                'source' => $source->fresh(),
                'characters_extracted' => mb_strlen($text),
            ], 201);
        } catch (Throwable $exception) {
            Log::warning('Website source extraction failed.', [
                'business_id' => $business->id,
                'source_id' => $source->id,
                'error' => $exception->getMessage(),
            ]);

            $source->update([
                'processing_status' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Could not extract this webpage. Check the URL and try another public webpage.',
                'source' => $source->fresh(),
            ], 422);
        }
    }

    public function storeFile(Request $request, int $businessId)
    {
        $business = $request->user()->businesses()->findOrFail($businessId);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,txt,doc,docx', 'max:10240'],
        ]);

        $file = $validated['file'];
        $path = $file->store("business-sources/{$business->id}", 'local');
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

    public function extractText(
        Request $request,
        int $businessId,
        int $sourceId,
        SourceTextExtractor $extractor
    ) {
        $business = $request->user()->businesses()->findOrFail($businessId);
        $source = $business->sources()->findOrFail($sourceId);

        if ($source->source_type !== 'file' || $source->mime_type !== 'application/pdf') {
            return response()->json(['message' => 'This source is not a PDF file.'], 422);
        }

        try {
            $source->update(['processing_status' => 'processing', 'error_message' => null]);
            $filePath = Storage::disk('local')->path($source->file_path);
            $text = $extractor->extractPdfText($filePath);

            $source->update([
                'extracted_text' => $text,
                'processing_status' => 'completed',
                'error_message' => null,
            ]);

            return response()->json([
                'message' => 'PDF text extracted successfully.',
                'source' => $source->fresh(),
                'extracted_text' => $text,
            ]);
        } catch (Throwable $exception) {
            Log::warning('PDF text extraction failed.', [
                'business_id' => $business->id,
                'source_id' => $source->id,
                'error' => $exception->getMessage(),
            ]);
            $source->update([
                'processing_status' => 'failed',
                'error_message' => 'PDF text extraction failed.',
            ]);

            return response()->json(['message' => 'PDF text extraction failed.'], 422);
        }
    }

    public function extractFacts(
        Request $request,
        int $businessId,
        int $sourceId,
        BusinessFactExtractionService $extractor
    ) {
        $business = $request->user()->businesses()->findOrFail($businessId);
        $source = $business->sources()->findOrFail($sourceId);

        if (empty($source->extracted_text)) {
            return response()->json([
                'message' => 'Extract text from this source before extracting business facts.',
            ], 422);
        }

        if (ExtractedFact::where('business_source_id', $source->id)->exists()) {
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
            ]);
        } catch (Throwable $exception) {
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
