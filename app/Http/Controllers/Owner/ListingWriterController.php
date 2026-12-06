<?php

namespace App\Http\Controllers\Owner;

use App\Contracts\ListingWriter;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Category;
use App\Services\Ai\AiBudget;
use App\Services\Ai\ListingWriterException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "Improve with AI" in the listing wizard: drafts a description and search text
 * from the owner's notes. Nothing is saved here; the owner edits and submits.
 */
class ListingWriterController extends Controller
{
    public function __invoke(Request $request, ListingWriter $writer, AiBudget $budget): JsonResponse
    {
        if (! $writer->isAvailable()) {
            return response()->json(['message' => 'The writing assistant is not available.'], 404);
        }

        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['nullable', 'string', 'max:100'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'min:20', 'max:3000'],
        ], [
            'notes.min' => 'Write at least a line or two about your place first, then the assistant can polish it.',
            'notes.max' => 'Your notes are too long for the assistant. Please shorten them to under 3,000 characters.',
        ]);

        $key = 'ai-listing-writer:' . $request->user()->id;
        $perDay = (int) config('services.anthropic.listing_writer.per_user_daily', 10);
        if (RateLimiter::tooManyAttempts($key, $perDay)) {
            return response()->json([
                'message' => "You've used the writing assistant {$perDay} times today. You can still edit the text yourself, or try again tomorrow.",
            ], 429);
        }

        if (! $budget->hasRoom()) {
            return response()->json([
                'message' => 'The writing assistant has reached its limit for today. Please write it yourself or try again tomorrow.',
            ], 429);
        }

        RateLimiter::hit($key, 86400);

        $category = Category::findOrFail($data['category_id']);

        try {
            $draft = $writer->write([
                'category' => $category->name,
                'category_slug' => $category->slug,
                'title' => $data['title'] ?? null,
                'area' => isset($data['area_id']) ? Area::whereKey($data['area_id'])->value('name') : null,
                'price' => isset($data['price']) ? (string) $data['price'] : null,
                'notes' => $data['notes'],
            ]);
        } catch (ListingWriterException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json(['draft' => $draft]);
    }
}
