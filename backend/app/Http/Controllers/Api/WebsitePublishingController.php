<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\PublishedWebsite;
use App\Models\WebsiteGeneration;
use App\Services\WebsiteHtmlRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsitePublishingController extends Controller
{
    /**
     * Publish an approved, rendered generation for the authenticated owner.
     */
public function publish(
    Request $request,
    int $businessId,
    int $generationId,
    WebsiteHtmlRenderer $renderer
) {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $generation = $business->websiteGenerations()
            ->with('sections')
            ->findOrFail($generationId);

        // Never render or publish a generation that has not passed
// factual validation at both generation and section level.
if ($generation->status !== 'completed') {
    throw ValidationException::withMessages([
        'generation' => 'Only completed websites can be published.',
    ]);
}

if ($generation->sections->isEmpty()) {
    throw ValidationException::withMessages([
        'generation' => 'This website has no sections to publish.',
    ]);
}

$unapprovedSection = $generation->sections->first(function ($section) {
    $validationStatus = data_get($section->validation_data, 'status');

    return !in_array(
        $validationStatus,
        ['supported', 'owner_confirmed'],
        true
    ) || !in_array(
        $section->status,
        ['generated', 'rendered'],
        true
    );
});

if ($unapprovedSection) {
    throw ValidationException::withMessages([
        'generation' => 'Every website section must pass factual validation before publishing.',
    ]);
}

// Convert approved generated sections into rendered sections.
$generation = $renderer->renderAndSave($generation);

// Run the final publishing checks.
$this->ensurePublishable($generation);

        $publishedWebsite = DB::transaction(function () use ($business, $generation) {
            $website = PublishedWebsite::where('business_id', $business->id)
                ->lockForUpdate()
                ->first();

            $slug = $website?->slug ?: $this->makeUniqueSlug($business->name);

            if (!$website) {
                $website = new PublishedWebsite();
                $website->business_id = $business->id;
                $website->slug = $slug;
            }

            $website->website_generation_id = $generation->id;
            $website->domain = null;
           $website->public_url = rtrim(config('app.url'), '/') . '/sites/' . $slug;
            $website->status = 'published';
            $website->published_at = now();
            $website->unpublished_at = null;
            $website->save();

            return $website->fresh(['websiteGeneration']);
        });

        return response()->json([
            'message' => 'Website published successfully.',
            'published_website' => $publishedWebsite,
            'public_url' => $publishedWebsite->public_url,
        ], 201);
    }

    /**
     * Return the current publication state for the authenticated owner.
     */
    public function status(Request $request, int $businessId)
    {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $website = PublishedWebsite::where('business_id', $business->id)
            ->where('status', 'published')
            ->first();

        return response()->json([
            'published_website' => $website,
        ]);
    }

    /**
     * Unpublish the current public website without deleting its history.
     */
    public function unpublish(Request $request, int $businessId)
    {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $website = PublishedWebsite::where('business_id', $business->id)
            ->firstOrFail();

        $website->update([
            'status' => 'unpublished',
            'unpublished_at' => now(),
        ]);

        return response()->json([
            'message' => 'Website unpublished successfully.',
            'published_website' => $website->fresh(),
        ]);
    }

    private function ensurePublishable(WebsiteGeneration $generation): void
    {
        if (
            $generation->status !== 'completed' ||
            !is_string($generation->generated_html) ||
            trim($generation->generated_html) === ''
        ) {
            throw ValidationException::withMessages([
                'generation' => 'Only completed websites with a rendered preview can be published.',
            ]);
        }

        if ($generation->sections->isEmpty()) {
            throw ValidationException::withMessages([
                'generation' => 'This website has no sections to publish.',
            ]);
        }

        $invalidSection = $generation->sections->first(function ($section) {
            $validationStatus = data_get($section->validation_data, 'status');

            return $section->status !== 'rendered'
                || !in_array($validationStatus, ['supported', 'owner_confirmed'], true);
        });

        if ($invalidSection) {
            throw ValidationException::withMessages([
                'generation' => 'Every visible website section must be rendered and approved before publishing.',
            ]);
        }
    }

    private function makeUniqueSlug(string $businessName): string
    {
        $base = Str::slug($businessName);

        if ($base === '') {
            $base = 'business-website';
        }

        $slug = $base;
        $suffix = 2;

        while (PublishedWebsite::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
